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
 * The number of parallel run processes the test sites were initialised for.
 *
 * It is recorded in a file in the phpunit directory of the main phpunit_dataroot, as everything else in the dataroot is
 * wiped when it is reset. The file is removed when the main test site is dropped, like all the other data of the test site.
 * It needs $CFG->phpunit_dataroot, so config.php must have been loaded.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class config {
    /**
     * Get the path of the file recording the number of processes.
     *
     * @return string
     */
    public static function get_path(): string {
        global $CFG;

        if (!isset($CFG->phpunit_dataroot)) {
            \phpunit_bootstrap_error(
                PHPUNIT_EXITCODE_CONFIGERROR,
                'Missing $CFG->phpunit_dataroot in config.php, can not run tests!',
            );
        }

        return rtrim($CFG->phpunit_dataroot, '/\\') . '/phpunit/paratest.json';
    }

    /**
     * Get the number of parallel processes the test sites were initialised for.
     *
     * @return int The number of processes, or 0 when the test site was not initialised for parallel runs.
     */
    public static function get_processes(): int {
        $path = self::get_path();
        if (!is_readable($path)) {
            return 0;
        }

        $config = json_decode(file_get_contents($path), true);
        return max(0, (int) ($config['parallel'] ?? 0));
    }

    /**
     * Record the number of parallel processes the test sites were initialised for.
     *
     * @param int $processes The number of processes, 0 to remove the record.
     */
    public static function set_processes(int $processes): void {
        $path = self::get_path();
        if ($processes > 0) {
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 02777, true);
            }
            file_put_contents($path, json_encode(['parallel' => $processes]));
        } else if (file_exists($path)) {
            unlink($path);
        }
    }
}
