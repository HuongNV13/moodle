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
 * Initialises the test sites of a parallel PHPUnit run.
 *
 * Every process of a parallel run has its own test site, see {@see process}. The main test site is needed too, as ParaTest
 * uses it to load the tests.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class initialiser {
    /**
     * Get the directory of the tool_phpunit command line scripts.
     *
     * @return string
     */
    private static function get_cli_directory(): string {
        return dirname(__DIR__, 5) . '/admin/tool/phpunit/cli';
    }

    /**
     * Get the command line to run a script of the tool_phpunit command line scripts, with the PHP running this script.
     *
     * @param string $script The name of the script without extension, for example util.
     * @param string[] $args The arguments.
     * @return string
     */
    public static function get_command(
        string $script,
        array $args = [],
    ): string {
        return runner::build_command(self::get_cli_directory() . "/{$script}.php", $args);
    }

    /**
     * Initialise the test site of a process, installing or reinstalling it as required.
     *
     * @param int $process The parallel run process number starting from 1, or 0 for the main test site.
     * @return int The exit code, 0 when the test site is ready.
     */
    public static function init_site(int $process): int {
        if ($process) {
            echo "\nInitialising the test site of parallel process {$process}...\n";
            putenv('PARATEST=1');
            putenv("TEST_TOKEN={$process}");
        } else {
            putenv('PARATEST');
            putenv('TEST_TOKEN');
        }

        $output = null;
        exec(self::get_command('util', ['--diag']), $output, $code);
        if ($code == PHPUNIT_EXITCODE_INSTALL) {
            passthru(self::get_command('util', ['--install']), $code);
        } else if ($code == PHPUNIT_EXITCODE_REINSTALL) {
            passthru(self::get_command('util', ['--drop']), $code);
            passthru(self::get_command('util', ['--install']), $code);
        } else if ($code != 0) {
            echo implode("\n", $output) . "\n";
        }

        return $code;
    }

    /**
     * Initialise the main test site and the test site of each process of a parallel run.
     *
     * The test sites of the processes do not depend on each other, so they are initialised at the same time, with one
     * child process each.
     *
     * @param int $parallel The number of processes.
     * @return int The exit code, 0 when all the test sites are ready.
     */
    public static function init_all(int $parallel): int {
        // The main test site has to be done first, as reinstalling it removes the data directories of the processes.
        $code = self::init_site(0);
        if ($code) {
            return $code;
        }

        // Record the number of processes before initialising them, so that util.php --drop knows which test sites to drop
        // even if one of them fails. It is done now because reinstalling the main test site removes the record.
        config::set_processes($parallel);

        $cli = self::get_cli_directory();
        $children = [];
        for ($process = 1; $process <= $parallel; $process++) {
            $command = self::get_command('init', ["--process={$process}"]);
            $children[$process] = Process::fromShellCommandline($command, $cli);
        }
        echo "\nInitialising the test sites of {$parallel} parallel processes at the same time...\n";

        $failed = self::run_children($children, 'Initialising');
        if ($failed) {
            return $failed;
        }

        // The configuration is shared, so build it without the settings of any process.
        putenv('PARATEST');
        putenv('TEST_TOKEN');

        return 0;
    }

    /**
     * Drop the test sites of the processes of a parallel run, at the same time.
     *
     * The main test site must be dropped after them, as dropping it removes the data directories of the processes and the
     * record of their number, and it does not drop the tables of the processes as they have a different prefix.
     *
     * @param int $processes The number of the last process to drop.
     * @param int $first The number of the first process to drop, to keep the ones before it.
     * @return int The exit code, 0 when all the test sites were dropped.
     */
    public static function drop_workers(
        int $processes,
        int $first = 1,
    ): int {
        $cli = self::get_cli_directory();
        $command = self::get_command('util', ['--drop']);
        $children = [];
        for ($process = $first; $process <= $processes; $process++) {
            $environment = ['PARATEST' => '1', 'TEST_TOKEN' => (string) $process];
            $children[$process] = Process::fromShellCommandline($command, $cli, $environment);
        }
        echo "\nDropping the test sites of parallel processes {$first} to {$processes} at the same time...\n";

        return self::run_children($children, 'Dropping');
    }

    /**
     * Run the child processes of the test sites of a parallel run at the same time, and show their output in order.
     *
     * @param Process[] $children The child processes, indexed by the number of the parallel run process.
     * @param string $action What they do, for the messages.
     * @return int The exit code, 0 when all of them succeeded.
     */
    private static function run_children(
        array $children,
        string $action,
    ): int {
        foreach ($children as $child) {
            $child->setTimeout(null);
            $child->start();
        }

        $failed = 0;
        foreach ($children as $process => $child) {
            $child->wait();
            echo "\n=== Test site of parallel process {$process} ===\n";
            echo $child->getOutput() . $child->getErrorOutput();
            if (!$child->isSuccessful()) {
                echo "{$action} the test site of parallel process {$process} failed.\n";
                $failed = $child->getExitCode() ?: 1;
            }
        }

        return $failed;
    }
}
