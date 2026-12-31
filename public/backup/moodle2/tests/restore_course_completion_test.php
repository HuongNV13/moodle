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

namespace core_backup;

use backup;
use backup_controller;
use restore_controller;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/backup/util/includes/backup_includes.php');
require_once($CFG->dirroot . '/backup/util/includes/restore_includes.php');
require_once($CFG->libdir . '/completionlib.php');

/**
 * Tests for restoring course completion data.
 *
 * @package    core_backup
 * @category   test
 * @copyright  2026 Moodle Pty Ltd
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\restore_course_completion_structure_step::class)]
final class restore_course_completion_test extends \advanced_testcase {
    /**
     * Restoring course completions must not leave a stale copy of the record in the cache.
     */
    public function test_restore_course_completions_invalidates_cache(): void {
        global $CFG, $DB, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();
        $CFG->backup_file_logger_level = backup::LOG_NONE;
        set_config('backup_general_users', 1, 'backup');

        $generator = $this->getDataGenerator();
        $source = $generator->create_course(['enablecompletion' => 1]);
        $target = $generator->create_course(['enablecompletion' => 1]);
        $user = $generator->create_user();
        $generator->enrol_user($user->id, $source->id);
        $generator->enrol_user($user->id, $target->id);

        // The source course has a completed course for the user.
        (new \completion_completion(['userid' => $user->id, 'course' => $source->id]))->mark_complete(7000);

        // The target course has no record, and that is cached.
        $targetparams = ['userid' => $user->id, 'course' => $target->id];
        $this->assertFalse(\completion_completion::fetch($targetparams));

        // Back up the source course.
        $bc = new backup_controller(backup::TYPE_1COURSE, $source->id, backup::FORMAT_MOODLE,
            backup::INTERACTIVE_NO, backup::MODE_GENERAL, $USER->id);
        $bc->execute_plan();
        $file = $bc->get_results()['backup_destination'];
        $filepath = $CFG->dataroot . '/temp/backup/test-restore-course-completion';
        $file->extract_to_pathname(get_file_packer('application/vnd.moodle.backup'), $filepath);
        $bc->destroy();

        // Restore it into the target course.
        $rc = new restore_controller('test-restore-course-completion', $target->id, backup::INTERACTIVE_NO,
            backup::MODE_GENERAL, $USER->id, backup::TARGET_EXISTING_ADDING);
        $this->assertTrue($rc->execute_precheck());
        $rc->execute_plan();
        $rc->destroy();

        $this->assertEquals(1, $DB->count_records('course_completions', $targetparams));
        $completion = new \completion_completion($targetparams);
        $this->assertNotEmpty($completion->id);
        $this->assertEquals(7000, $completion->timecompleted);
    }
}
