<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

declare(strict_types=1);

namespace core\test\phpunit\parallel;

use Symfony\Component\Process\Process;

/**
 * Runs PHPUnit tests, in parallel with ParaTest or in a single process.
 *
 * Tests that can not run in parallel (for example because they share an external service, like an LDAP server) are
 * marked with the 'noparallel' group. In a parallel run they are excluded from the parallel processes and then run all
 * together in a single process, after them.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class runner {
    /** @var string The group of the tests that can not run in parallel. */
    public const NOPARALLEL_GROUP = 'noparallel';

    /**
     * Create the runner.
     *
     * @param string $dirroot The directory of the Moodle code, where vendor is.
     */
    public function __construct(
        /** @var string The directory of the Moodle code, where vendor is. */
        private readonly string $dirroot,
    ) {
    }

    /**
     * Build the command line to run an executable with some arguments.
     *
     * @param string $executable The PHP script to run.
     * @param string[] $args The arguments.
     * @return string
     */
    public static function build_command(
        string $executable,
        array $args,
    ): string {
        // Use the PHP binary running this script, not the first 'php' in the PATH, which can be another version.
        return implode(' ', array_map('escapeshellarg', array_merge([PHP_BINARY, $executable], $args)));
    }

    /**
     * Change the file of the --log-junit option, adding '-noparallel' to its name (log.junit -> log-noparallel.junit).
     *
     * @param string[] $args The arguments.
     * @return string[] The arguments with the new file.
     */
    public static function get_noparallel_junit_args(array $args): array {
        $rename = function (string $path): string {
            $info = pathinfo($path);
            $dir = ($info['dirname'] ?? '.') === '.' ? '' : rtrim($info['dirname'], '/') . '/';
            $extension = isset($info['extension']) ? '.' . $info['extension'] : '';
            return $dir . $info['filename'] . '-noparallel' . $extension;
        };

        foreach ($args as $i => $arg) {
            if ($arg === '--log-junit' && isset($args[$i + 1])) {
                $args[$i + 1] = $rename($args[$i + 1]);
            } else if (str_starts_with($arg, '--log-junit=')) {
                $args[$i] = '--log-junit=' . $rename(substr($arg, strlen('--log-junit=')));
            }
        }
        return $args;
    }

    /**
     * Get the file of the --log-junit option.
     *
     * @param string[] $args The arguments.
     * @return string|null The file, or null when the option is not used.
     */
    public static function get_junit_path(array $args): ?string {
        foreach ($args as $i => $arg) {
            if ($arg === '--log-junit' && isset($args[$i + 1])) {
                return $args[$i + 1];
            }
            if (str_starts_with($arg, '--log-junit=')) {
                return substr($arg, strlen('--log-junit='));
            }
        }
        return null;
    }

    /**
     * Add the results of the tests that can not run in parallel to the JUnit log of the parallel run.
     *
     * CI expects a single file, so the class test suites of the second file are copied to the first one, and the
     * totals are updated. The second file is removed.
     *
     * @param string $path The JUnit log of the parallel run, which receives the results.
     * @param string $noparalleljunit The JUnit log of the tests that can not run in parallel.
     */
    public static function merge_junit(
        string $path,
        string $noparalleljunit,
    ): void {
        if (!file_exists($noparalleljunit)) {
            return;
        }

        $extra = new \DOMDocument();
        if (!file_exists($path)) {
            // Nothing ran in parallel, so the other log is the only result.
            rename($noparalleljunit, $path);
            return;
        }

        $main = new \DOMDocument();
        $main->preserveWhiteSpace = false;
        $extra->preserveWhiteSpace = false;
        if (!@$main->load($path) || !@$extra->load($noparalleljunit)) {
            // Keep both files rather than losing results.
            return;
        }

        // The class test suites are the ones with a file, the suites above them are only containers.
        $classsuites = (new \DOMXPath($extra))->query('//testsuite[@file and not(ancestor::testsuite[@file])]');
        $mainxpath = new \DOMXPath($main);
        $container = $mainxpath->query('/testsuites/testsuite')->item(0) ?? $main->documentElement;

        $totals = ['tests' => 0, 'assertions' => 0, 'errors' => 0, 'failures' => 0, 'skipped' => 0, 'time' => 0.0];
        foreach ($classsuites as $suite) {
            foreach ($totals as $name => $value) {
                $totals[$name] += (float) $suite->getAttribute($name);
            }
            $container->appendChild($main->importNode($suite, true));
        }

        // Update the totals of the container, and of the root if it has them.
        $suites = [$container];
        if ($main->documentElement !== $container && $main->documentElement->hasAttribute('tests')) {
            $suites[] = $main->documentElement;
        }
        foreach ($suites as $suite) {
            foreach ($totals as $name => $value) {
                if ($suite->hasAttribute($name)) {
                    $total = (float) $suite->getAttribute($name) + $value;
                    $suite->setAttribute($name, $name === 'time' ? sprintf('%.6F', $total) : (string) (int) $total);
                }
            }
        }

        $main->formatOutput = true;
        $main->save($path);
        unlink($noparalleljunit);
    }

    /**
     * Split the --group options from the arguments.
     *
     * @param string[] $args The arguments.
     * @return array The arguments without the --group options, and the groups they listed.
     */
    public static function extract_groups(array $args): array {
        $remaining = [];
        $groups = [];
        for ($i = 0; $i < count($args); $i++) {
            if ($args[$i] === '--group' && isset($args[$i + 1])) {
                $groups = array_merge($groups, explode(',', $args[++$i]));
            } else if (str_starts_with($args[$i], '--group=')) {
                $groups = array_merge($groups, explode(',', substr($args[$i], strlen('--group='))));
            } else {
                $remaining[] = $args[$i];
            }
        }
        return [$remaining, $groups];
    }

    /**
     * Remove the --filter options from the arguments.
     *
     * @param string[] $args The arguments.
     * @return string[]
     */
    public static function remove_filter(array $args): array {
        $remaining = [];
        for ($i = 0; $i < count($args); $i++) {
            if ($args[$i] === '--filter' && isset($args[$i + 1])) {
                $i++; // Skip the value.
            } else if (!str_starts_with($args[$i], '--filter=')) {
                $remaining[] = $args[$i];
            }
        }
        return $remaining;
    }

    /**
     * Get the filter option selecting only some tests of a list, to use with --filter.
     *
     * @param string[] $ids The tests as listed by PHPUnit with --list-tests-xml, class::method#data set if there is one.
     * @return string The regular expression.
     */
    public static function get_filter(array $ids): string {
        $quoted = array_map(
            function (string $id): string {
                // The list shows a data set as method#name, but the filter matches 'method with data set "name"'
                // (or 'method with data set #0' when it has no name).
                if (preg_match('/^(.+?)#(.+)$/s', $id, $matches)) {
                    $dataset = ctype_digit($matches[2]) ? "#{$matches[2]}" : "\"{$matches[2]}\"";
                    $id = "{$matches[1]} with data set {$dataset}";
                }
                return preg_quote($id, '/');
            },
            $ids,
        );
        return '/^(?:' . implode('|', $quoted) . ')$/';
    }

    /**
     * Get the path of an executable of the vendor directory, stopping if it is not installed.
     *
     * @param string $name The name of the executable, phpunit or paratest.
     * @return string
     */
    private function get_executable(string $name): string {
        $executable = $this->dirroot . '/vendor/bin/' . $name;
        if (!file_exists($executable)) {
            \phpunit_bootstrap_error(PHPUNIT_EXITCODE_PHPUNITMISSING);
        }
        return $executable;
    }

    /**
     * Run the tests in a single process, like vendor/bin/phpunit.
     *
     * @param string[] $args The arguments for PHPUnit.
     * @return int The exit code.
     */
    public function run_single(array $args): int {
        chdir($this->dirroot);
        passthru(self::build_command($this->get_executable('phpunit'), $args), $code);
        return $code;
    }

    /**
     * Start listing the tests PHPUnit would run with some arguments, without running them, in the background.
     *
     * @param string[] $args The arguments for PHPUnit.
     * @return array The listing to give to {@see self::read_listing()}, with the process and the file it writes to.
     */
    private function start_listing(array $args): array {
        $file = tempnam(sys_get_temp_dir(), 'phpunit-list');
        // The log options are not needed to list the tests, and they must not be written.
        $args = self::get_args_without_logs($args);
        $process = Process::fromShellCommandline(
            self::build_command($this->get_executable('phpunit'), array_merge($args, ['--list-tests-xml', $file])),
            $this->dirroot,
        );
        $process->setTimeout(null);
        $process->start();

        return ['process' => $process, 'file' => $file];
    }

    /**
     * Wait for a listing of tests to finish and get the tests.
     *
     * @param array $listing The listing started by {@see self::start_listing()}.
     * @return string[]|null The tests as listed by PHPUnit, or null if they could not be listed.
     */
    private function read_listing(array $listing): ?array {
        $tests = null;
        $xml = $listing['process']->wait() === 0 ? @simplexml_load_file($listing['file']) : false;
        if ($xml !== false) {
            $tests = [];
            foreach ($xml->xpath('//*[local-name()="testMethod"]/@id') as $id) {
                $tests[] = (string) $id;
            }
        }
        @unlink($listing['file']);

        return $tests;
    }

    /**
     * Get the arguments of PHPUnit without the options writing logs or reports.
     *
     * @param string[] $args The arguments.
     * @return string[]
     */
    private static function get_args_without_logs(array $args): array {
        $remaining = [];
        for ($i = 0; $i < count($args); $i++) {
            if (preg_match('/^--(log-[a-z0-9-]+|coverage-[a-z0-9-]+)$/', $args[$i]) && isset($args[$i + 1])) {
                $i++; // Skip the value.
            } else if (!preg_match('/^--(log-[a-z0-9-]+|coverage-[a-z0-9-]+)=/', $args[$i])) {
                $remaining[] = $args[$i];
            }
        }
        return $remaining;
    }

    /**
     * Start listing the tests needed to run only the tests of the group that can not run in parallel that the user selected.
     *
     * Several --group options select the tests in any of the groups, so adding the group of the tests that can not run in
     * parallel to them would run all the tests of the groups of the user too. Only the tests in both are wanted, so they are
     * listed, in the background while the tests run in parallel, and selected with a filter.
     *
     * @param string[] $args The arguments for PHPUnit.
     * @return array|null The listings, or null when the arguments have no --group option and nothing has to be listed.
     */
    private function start_noparallel_listing(array $args): ?array {
        [$withoutgroups, $groups] = self::extract_groups($args);
        if (!$groups || in_array(self::NOPARALLEL_GROUP, $groups, true)) {
            // Nothing to intersect, the group of the tests that can not run in parallel is selected as it is.
            return null;
        }

        return [
            'selected' => $this->start_listing($args),
            'noparallel' => $this->start_listing(array_merge($withoutgroups, ['--group', self::NOPARALLEL_GROUP])),
        ];
    }

    /**
     * Get the arguments to run only the tests of the group that can not run in parallel, that the arguments select.
     *
     * @param string[] $args The arguments for PHPUnit.
     * @param array|null $listing The listings started by {@see self::start_noparallel_listing()}.
     * @return string[]|null The arguments for PHPUnit, or null when there is no test to run.
     */
    private function get_noparallel_args(
        array $args,
        ?array $listing,
    ): ?array {
        [$withoutgroups] = self::extract_groups($args);
        $noparallelargs = array_merge($withoutgroups, ['--group', self::NOPARALLEL_GROUP]);
        if ($listing === null) {
            return $noparallelargs;
        }

        $selected = $this->read_listing($listing['selected']);
        $noparallel = $this->read_listing($listing['noparallel']);
        if ($selected === null || $noparallel === null) {
            // Better to run too much than nothing.
            return $noparallelargs;
        }

        $both = array_values(array_intersect($noparallel, $selected));
        if (!$both) {
            return null;
        }

        // The filter of the user is already part of the selection, and PHPUnit accepts only one.
        return array_merge(self::remove_filter($noparallelargs), ['--filter', self::get_filter($both)]);
    }

    /**
     * Get the arguments to run the tests that can run in parallel.
     *
     * PHPUnit gives the --group options precedence over --exclude-group, so when the group of the tests that can not run in
     * parallel is selected, it is taken out of them, as it is run in a single process afterwards.
     *
     * @param string[] $args The arguments for PHPUnit.
     * @return string[]|null The arguments for ParaTest, or null when only the group that can not run in parallel is selected.
     */
    private function get_parallel_args(array $args): ?array {
        [$withoutgroups, $groups] = self::extract_groups($args);
        if (!in_array(self::NOPARALLEL_GROUP, $groups, true)) {
            return $args;
        }

        $groups = array_values(array_diff($groups, [self::NOPARALLEL_GROUP]));
        return $groups ? array_merge($withoutgroups, ['--group', implode(',', $groups)]) : null;
    }

    /**
     * Run the tests in parallel with ParaTest.
     *
     * @param int $processes The number of processes to run.
     * @param string[] $args The arguments for PHPUnit.
     * @return int The exit code, the highest of the parallel run and the run of the tests that can not run in parallel.
     */
    public function run_parallel(
        int $processes,
        array $args,
    ): int {
        $paratest = $this->get_executable('paratest');
        $phpunit = $this->get_executable('phpunit');
        chdir($this->dirroot);

        // The tests to run in a single process afterwards are listed while the others run.
        $listing = $this->start_noparallel_listing($args);

        // A log left by a previous run must not be mistaken for the result of this one, ParaTest does not write one
        // when it has no tests to run.
        $junit = self::get_junit_path($args);
        if ($junit !== null) {
            @unlink($junit);
            @unlink(self::get_noparallel_junit_args(['--log-junit', $junit])[1]);
        }

        // First, everything that can run in parallel.
        $parallelargs = $this->get_parallel_args($args);
        $parallelcode = 0;
        if ($parallelargs === null) {
            echo "No tests that can run in parallel were selected.\n";
        } else {
            passthru(
                self::build_command(
                    $paratest,
                    array_merge(['--processes=' . $processes, '--exclude-group', self::NOPARALLEL_GROUP], $parallelargs),
                ),
                $parallelcode,
            );
        }

        // Then, the tests that can not, in a single process. It is not a failure if there are none to run.
        echo "\nRunning the tests that can not run in parallel (group " . self::NOPARALLEL_GROUP . ") in a single process...\n";
        $singlecode = 0;
        $noparallelargs = $this->get_noparallel_args($args, $listing);
        if ($noparallelargs === null) {
            echo "No tests of this group were selected.\n";
        } else {
            passthru(
                self::build_command($phpunit, self::get_noparallel_junit_args($noparallelargs)),
                $singlecode,
            );
        }

        if ($junit !== null) {
            $noparalleljunit = self::get_noparallel_junit_args(['--log-junit', $junit])[1];
            self::merge_junit($junit, $noparalleljunit);
        }

        return max($parallelcode, $singlecode);
    }
}
