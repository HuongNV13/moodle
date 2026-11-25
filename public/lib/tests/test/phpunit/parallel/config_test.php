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
 * Tests for the parallel run configuration.
 *
 * @package    core
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(config::class)]
final class config_test extends \advanced_testcase {
    public function test_processes(): void {
        global $CFG;
        $this->resetAfterTest();

        // Do not touch the configuration of the real test site.
        $CFG->phpunit_dataroot = make_request_directory();
        $this->assertSame($CFG->phpunit_dataroot . '/phpunit/paratest.json', config::get_path());

        $this->assertSame(0, config::get_processes());

        config::set_processes(4);
        $this->assertSame(4, config::get_processes());

        config::set_processes(0);
        $this->assertSame(0, config::get_processes());
        $this->assertFileDoesNotExist(config::get_path());
    }
}
