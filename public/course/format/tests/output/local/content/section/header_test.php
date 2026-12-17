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

namespace core_courseformat\output\local\content\section;

/**
 * Tests for the section header class in the course format output.
 *
 * @package    core_courseformat
 * @category   test
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(header::class)]
final class header_test extends \advanced_testcase {
    /**
     * Test the drag handle is only exported for sections that can be moved.
     */
    public function test_draghandle(): void {
        global $PAGE, $USER;

        $this->resetAfterTest();
        $this->setAdminUser();

        $course = $this->getDataGenerator()->create_course(['numsections' => 2, 'format' => 'topics']);
        $subsection = $this->getDataGenerator()->create_module('subsection', ['course' => $course->id, 'section' => 1]);
        $USER->editing = 1;
        $PAGE->set_url('/course/view.php', ['id' => $course->id]);
        $PAGE->set_course($course);
        $renderer = $PAGE->get_renderer('format_topics');

        $format = course_get_format($course);
        $modinfo = $format->get_modinfo();
        $delegated = $modinfo->get_cm($subsection->cmid)->get_delegated_section_info();

        // Section zero cannot be moved.
        $data = (new header($format, $modinfo->get_section_info(0)))->export_for_template($renderer);
        $this->assertObjectNotHasProperty('draghandle', $data);

        // A regular section is moved as a section.
        $section = $modinfo->get_section_info(1);
        $data = (new header($format, $section))->export_for_template($renderer);
        $this->assertEquals('moveSection', $data->draghandle->action);
        $this->assertEquals($section->id, $data->draghandle->id);

        // A subsection is moved as the activity that owns it.
        $data = (new header($format, $delegated))->export_for_template($renderer);
        $this->assertEquals('moveCm', $data->draghandle->action);
        $this->assertEquals($subsection->cmid, $data->draghandle->id);

        // The handle is only displayed in edit mode.
        $USER->editing = 0;
        $data = (new header($format, $section))->export_for_template($renderer);
        $this->assertObjectNotHasProperty('draghandle', $data);

        // Users that cannot edit get no handle.
        $student = $this->getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        $USER->editing = 1;
        $data = (new header($format, $section))->export_for_template($renderer);
        $this->assertObjectNotHasProperty('draghandle', $data);
    }
}
