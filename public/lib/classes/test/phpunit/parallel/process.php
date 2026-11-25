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
 * The process of a parallel PHPUnit run that the current script is running in.
 *
 * Parallel runs are driven by ParaTest, which sets PARATEST=1 and TEST_TOKEN=n (1..N) in the environment of each worker.
 * Every process uses its own data directory and database prefix, so that the processes do not interfere with each other.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class process {
    /** @var string[] The settings that can be overridden for each process in $CFG->phpunit_parallel_run. */
    private const ALLOWED_OVERRIDES = [
        'phpunit_dataroot',
        'phpunit_prefix',
        'phpunit_dbtype',
        'phpunit_dblibrary',
        'phpunit_dbhost',
        'phpunit_dbname',
        'phpunit_dbuser',
        'phpunit_dbpass',
        'phpunit_dboptions',
    ];

    /**
     * Get the number of the parallel run process this script is running in.
     *
     * Both PARATEST and TEST_TOKEN must be present, so that an unrelated TEST_TOKEN in the environment does not switch
     * on parallel mode.
     *
     * @return int The process number starting from 1, or 0 when this is not a parallel run.
     */
    public static function get_current(): int {
        if (!getenv('PARATEST')) {
            return 0;
        }

        $token = getenv('TEST_TOKEN');
        if ($token === false || $token === '') {
            return 0;
        }

        if (!ctype_digit($token) || (int) $token < 1) {
            \phpunit_bootstrap_error(
                PHPUNIT_EXITCODE_CONFIGERROR,
                "Invalid TEST_TOKEN '{$token}', it must be a positive integer, can not run tests!",
            );
        }

        return (int) $token;
    }

    /**
     * Get the database prefix of a process, the main prefix with the process number before the trailing underscore.
     *
     * The main test site drops all the tables starting with its prefix, so the prefix of a process must not start with it.
     * It must not be longer than the maximum length of a prefix either. Stops with a configuration error when that is not
     * possible, use $CFG->phpunit_parallel_run to set the prefixes then.
     *
     * @param string $prefix The prefix of the main test site.
     * @param int $process The process number starting from 1.
     * @return string
     */
    public static function get_prefix(
        string $prefix,
        int $process,
    ): string {
        $base = rtrim($prefix, '_');
        $processprefix = "{$base}{$process}_";
        if (str_starts_with($processprefix, $prefix)) {
            // The main prefix has no trailing underscore (phpu would give phpu1_, which it would drop too), so put the
            // process number first instead (w1_phpu_).
            $processprefix = "w{$process}_{$base}_";
        }

        // This runs during the bootstrap, before the class loader of Moodle is ready.
        if (!class_exists(\xmldb_table::class, false)) {
            require_once(dirname(__DIR__, 4) . '/xmldb/xmldb_object.php');
            require_once(dirname(__DIR__, 4) . '/xmldb/xmldb_table.php');
        }

        if (str_starts_with($processprefix, $prefix)) {
            \phpunit_bootstrap_error(
                PHPUNIT_EXITCODE_CONFIGERROR,
                "The prefix of parallel process {$process} ({$processprefix}) starts with \$CFG->phpunit_prefix ({$prefix}), " .
                    'so it would be dropped with the main test site. Use a $CFG->phpunit_prefix ending with an underscore ' .
                    'or set the prefixes in $CFG->phpunit_parallel_run, can not run tests!',
            );
        }

        if (strlen($processprefix) > \xmldb_table::PREFIX_MAX_LENGTH) {
            \phpunit_bootstrap_error(
                PHPUNIT_EXITCODE_CONFIGERROR,
                "The prefix of parallel process {$process} ({$processprefix}) is longer than " .
                    \xmldb_table::PREFIX_MAX_LENGTH . ' characters. Use a shorter $CFG->phpunit_prefix ' .
                    'or set the prefixes in $CFG->phpunit_parallel_run, can not run tests!',
            );
        }

        return $processprefix;
    }

    /**
     * Fix the phpunit_* settings for the parallel run process this script is running in.
     *
     * - phpunit_dataroot = phpunit_dataroot/phpunit/phpunitrun{process}
     * - phpunit_prefix = phpunit_prefix with the process number before the trailing underscore (phpu_ becomes phpu1_)
     *
     * The values can be overridden per process via $CFG->phpunit_parallel_run, indexed from 0, for example:
     * $CFG->phpunit_parallel_run = [
     *     ['phpunit_dataroot' => '/path/one', 'phpunit_prefix' => 'one_', 'phpunit_dbname' => 'phpunit1'],
     *     ['phpunit_dataroot' => '/path/two', 'phpunit_prefix' => 'two_', 'phpunit_dbname' => 'phpunit2'],
     * ];
     *
     * Nothing is changed when this is not a parallel run.
     */
    public static function update_cfg(): void {
        global $CFG;

        $process = self::get_current();
        if (!$process) {
            return;
        }
        $CFG->phpunit_parallel_process = $process;

        $overrides = $CFG->phpunit_parallel_run[$process - 1] ?? [];
        if (!is_array($overrides)) {
            $overrides = [];
        }

        // The dataroot is inside the phpunit directory of the main one, because everything else in the main dataroot is
        // wiped when it is reset. This way the processes only need write access to the main dataroot.
        if (isset($CFG->phpunit_dataroot) && !isset($overrides['phpunit_dataroot'])) {
            $CFG->phpunit_dataroot = rtrim($CFG->phpunit_dataroot, '/\\') . '/phpunit/phpunitrun' . $process;
        }

        // The process number goes before the trailing underscore (phpu_ becomes phpu1_), because the main site drops all
        // the tables starting with its prefix, so the prefix of a process must not start with the main prefix.
        // Only the number is added to keep the prefix short, as table names have a maximum length.
        if (isset($CFG->phpunit_prefix) && !isset($overrides['phpunit_prefix'])) {
            $CFG->phpunit_prefix = self::get_prefix($CFG->phpunit_prefix, $process);
        }

        foreach (self::ALLOWED_OVERRIDES as $name) {
            if (isset($overrides[$name])) {
                $CFG->{$name} = $overrides[$name];
            }
        }
    }
}
