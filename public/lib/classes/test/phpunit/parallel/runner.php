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
        return 'php ' . implode(' ', array_map('escapeshellarg', array_merge([$executable], $args)));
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
     * Check that the test site of every process is ready, so that the tests do not fail one by one with confusing errors.
     *
     * Note that ParaTest itself loads the tests using the main test site, which must be initialised too.
     *
     * @param int $processes The number of processes to run.
     * @param int $initialised The number of processes the test sites were initialised for.
     * @return int The exit code, 0 when all the test sites are ready.
     */
    private function check_sites(
        int $processes,
        int $initialised,
    ): int {
        $util = 'php ' . escapeshellarg(dirname(__DIR__, 5) . '/admin/tool/phpunit/cli/util.php') . ' --diag';
        for ($process = 1; $process <= $processes; $process++) {
            putenv('PARATEST=1');
            putenv("TEST_TOKEN={$process}");
            $output = [];
            exec($util, $output, $code);
            if ($code != 0) {
                echo "The test site of parallel process {$process} is not ready:\n" . implode("\n", $output) . "\n";
                echo "Please initialise it with:\n php admin/tool/phpunit/cli/init.php --parallel={$initialised}\n";
                return $code;
            }
        }
        putenv('PARATEST');
        putenv('TEST_TOKEN');

        return 0;
    }

    /**
     * Run the tests in parallel with ParaTest.
     *
     * @param int $processes The number of processes to run.
     * @param int $initialised The number of processes the test sites were initialised for.
     * @param string[] $args The arguments for PHPUnit.
     * @return int The exit code, the highest of the parallel run and the run of the tests that can not run in parallel.
     */
    public function run_parallel(
        int $processes,
        int $initialised,
        array $args,
    ): int {
        $paratest = $this->get_executable('paratest');
        $phpunit = $this->get_executable('phpunit');
        chdir($this->dirroot);

        $code = $this->check_sites($processes, $initialised);
        if ($code) {
            return $code;
        }

        // First, everything that can run in parallel.
        passthru(
            self::build_command(
                $paratest,
                array_merge(['--processes=' . $processes, '--exclude-group', self::NOPARALLEL_GROUP], $args),
            ),
            $parallelcode,
        );

        // A log left by a previous run must not be mistaken for the result of this one.
        $junit = self::get_junit_path($args);
        if ($junit !== null) {
            @unlink(self::get_noparallel_junit_args(['--log-junit', $junit])[1]);
        }

        // Then, the tests that can not, in a single process. It is not a failure if there are none to run.
        echo "\nRunning the tests that can not run in parallel (group " . self::NOPARALLEL_GROUP . ") in a single process...\n";
        passthru(
            self::build_command(
                $phpunit,
                array_merge(['--group', self::NOPARALLEL_GROUP], self::get_noparallel_junit_args($args)),
            ),
            $singlecode,
        );

        if ($junit !== null) {
            $noparalleljunit = self::get_noparallel_junit_args(['--log-junit', $junit])[1];
            self::merge_junit($junit, $noparalleljunit);
        }

        return max($parallelcode, $singlecode);
    }
}
