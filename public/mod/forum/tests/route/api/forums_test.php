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

namespace mod_forum\route\api;

use core\context\module as context_module;
use core\context\user as context_user;
use core\tests\router\route_testcase;
use mod_forum\local\vaults\discussion_list;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Http\Message\ResponseInterface;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/mod/forum/lib.php');

/**
 * Tests for the mod_forum forums REST API route.
 *
 * The discussion list must keep the Phase 1 business rules of the forum discussion list. The notices come from a helper
 * that discussion_list_notices_test tests, and this class checks that they reach the response. The rules are tested by:
 *
 * - Who sees the list: test_without_capability(), test_hidden_forum(), test_not_enrolled(), test_site_home_visitor(),
 *   test_course_forum_not_logged_in() and test_site_home_not_logged_in_without_capability().
 * - Pinned first, then favourites: test_pinned_then_favourites_first().
 * - Hidden timed discussions: test_hidden_timed_discussions() and test_hidden_timed_discussions_in_a_group().
 * - Groups: test_group_access(), test_current_group() and the other group tests, and
 *   test_forum_block_follows_resolved_group().
 * - Q and A: test_get_discussions_forum_and_notices(), test_qanda_reply_count_before_posting() and
 *   test_qanda_participants_link().
 * - Each person posts one discussion: test_get_discussions_forum_and_notices() and test_eachuser_create_after_posting().
 * - News: test_get_discussions_forum_and_notices() and test_summaries_for_each_type().
 * - Read tracking: test_get_discussions_user_state(), test_unread_counts() and
 *   test_unread_counts_skip_read_and_old_posts().
 * - Private replies: test_private_replies().
 * - Cut-off date and throttling: discussion_list_notices_test::test_get_notices(), test_cutoff_date() and
 *   test_throttling().
 * - Locked discussions: test_locked_discussions().
 * - Row actions: test_row_capabilities().
 * - Forum types: test_summaries_for_each_type().
 * - Paging: test_get_discussions_sorted_pages() and test_get_discussions_page_out_of_range().
 *
 * @package    mod_forum
 * @category   test
 * @copyright  2026 Danrave Keh
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[CoversClass(forums::class)]
final class forums_test extends route_testcase {
    /**
     * Create a course with a forum and a student enrolled in it, and log the student in.
     *
     * @param array $forumrecord Extra settings for the forum.
     * @return array The course, the forum and the student.
     */
    private function create_forum_with_student(array $forumrecord = []): array {
        $course = self::getDataGenerator()->create_course();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => $course->id] + $forumrecord);
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $this->setUser($student);
        return [$course, $forum, $student];
    }

    /**
     * Send a GET request to the discussions of a forum.
     *
     * @param int $forumid
     * @param array $query Query parameters.
     * @return ResponseInterface
     */
    private function get_discussions(int $forumid, array $query = []): ResponseInterface {
        $this->add_class_routes_to_route_loader(forums::class, \core\router\route_loader_interface::ROUTE_GROUP_API);
        $path = "/forums/{$forumid}/discussions";
        if ($query) {
            $path .= '?' . http_build_query($query);
        }
        return $this->process_api_request('GET', $path);
    }

    /**
     * An enrolled student of a forum without discussions gets an empty list, with the given values.
     */
    public function test_get_discussions(): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();

        $response = $this->get_discussions($forum->id, [
            'sortOrder' => 'group',
            'sortDirection' => 'asc',
            'page' => 2,
            'perPage' => 10,
        ]);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        // The forum block and the notices are tested in test_get_discussions_forum_and_notices.
        unset($result->forum, $result->notices);
        $this->assertEquals((object) [
            'summaries' => [],
            'state' => (object) ['hasdiscussions' => false],
            'totalCount' => 0,
            'page' => 2,
            'perPage' => 10,
            'sortOrder' => 'group',
            'sortDirection' => 'asc',
        ], $result);
    }

    /**
     * The defaults are used when only the forum id is given.
     */
    public function test_get_discussions_defaults(): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();

        $response = $this->get_discussions($forum->id);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        unset($result->forum, $result->notices);
        $this->assertEquals((object) [
            'summaries' => [],
            'state' => (object) ['hasdiscussions' => false],
            'totalCount' => 0,
            'page' => 0,
            'perPage' => forums::DEFAULT_PERPAGE,
            'sortOrder' => 'lastpost',
            'sortDirection' => 'desc',
        ], $result);
    }

    /**
     * The response has the forum block and the notices the user should see, for each forum type and role.
     *
     * @param array $forumoptions Extra options for the forum generator
     * @param string $role The role the user has in the course
     * @param int $groupmode The expected group mode of the forum
     * @param bool $create Whether the user can start a discussion
     * @param bool $grade Whether the user can grade
     * @param string[] $kinds The kinds of the expected notices
     */
    #[DataProvider('get_discussions_forum_and_notices_provider')]
    public function test_get_discussions_forum_and_notices(
        array $forumoptions,
        string $role,
        int $groupmode,
        bool $create,
        bool $grade,
        array $kinds,
    ): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => $course->id] + $forumoptions);
        $this->setUser(self::getDataGenerator()->create_and_enrol($course, $role));

        $response = $this->get_discussions($forum->id);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        $this->assertSame(['state', 'userstate', 'capabilities', 'urls'], array_keys((array) $result->forum));
        $this->assertSame($groupmode, $result->forum->state->groupmode);
        $this->assertEquals((object) [
            'create' => $create,
            'selfenrol' => false,
            'subscribe' => true,
            'grade' => $grade,
        ], $result->forum->capabilities);
        $this->assertSame(['create'], array_keys((array) $result->forum->urls));
        $this->assertSame($kinds, array_column($result->notices, 'kind'));
    }

    /**
     * Data provider for test_get_discussions_forum_and_notices.
     *
     * Each type has a role that gets a notice and can't start a discussion, or gets none, so that both outcomes are tested.
     *
     * @return array
     */
    public static function get_discussions_forum_and_notices_provider(): array {
        return [
            'General forum, student' => [[], 'student', NOGROUPS, true, false, []],
            'General forum, teacher' => [[], 'editingteacher', NOGROUPS, true, true, []],
            'Each person posts one discussion, student' => [['type' => 'eachuser'], 'student', NOGROUPS, true, false, ['eachuser']],
            'Each person posts one discussion, teacher' => [
                ['type' => 'eachuser'], 'editingteacher', NOGROUPS, true, true, ['eachuser'],
            ],
            'Q and A forum, student' => [['type' => 'qanda'], 'student', NOGROUPS, false, false, ['qanda']],
            'Q and A forum, teacher' => [['type' => 'qanda'], 'editingteacher', NOGROUPS, true, true, []],
            'News forum, student' => [['type' => 'news'], 'student', NOGROUPS, false, false, []],
            'News forum, teacher' => [['type' => 'news'], 'editingteacher', NOGROUPS, true, true, []],
            'Separate groups, student without a group' => [
                ['groupmode' => SEPARATEGROUPS], 'student', SEPARATEGROUPS, false, false, ['group'],
            ],
            'Separate groups, teacher' => [['groupmode' => SEPARATEGROUPS], 'editingteacher', SEPARATEGROUPS, true, true, []],
        ];
    }

    /**
     * The tracked and subscribed flags follow the forum tracking type and the user's subscription.
     *
     * @param int $trackingtype The forum tracking type
     * @param bool $subscribe Whether the user is subscribed to the forum
     * @param int $tracked The expected tracked flag
     * @param int $subscribed The expected subscribed flag
     */
    #[DataProvider('get_discussions_user_state_provider')]
    public function test_get_discussions_user_state(int $trackingtype, bool $subscribe, int $tracked, int $subscribed): void {
        global $DB;
        $this->resetAfterTest();
        // The subscriptions cache is static, and ids repeat between data sets.
        \mod_forum\subscriptions::reset_forum_cache();
        set_config('forum_trackreadposts', 1);
        $course = self::getDataGenerator()->create_course();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => $course->id, 'trackingtype' => $trackingtype]);
        $student = self::getDataGenerator()->create_and_enrol($course, 'student');
        $DB->set_field('user', 'trackforums', 1, ['id' => $student->id]);
        $this->setUser(\core_user::get_user($student->id));
        if ($subscribe) {
            \mod_forum\subscriptions::subscribe_user($student->id, $forum);
        }

        $response = $this->get_discussions($forum->id);

        $this->assert_valid_response($response);
        $this->assertEquals(
            (object) ['tracked' => $tracked, 'subscribed' => $subscribed],
            $this->decode_response($response)->forum->userstate,
        );
    }

    /**
     * Data provider for test_get_discussions_user_state.
     *
     * @return array
     */
    public static function get_discussions_user_state_provider(): array {
        return [
            'Tracking optional, subscribed' => [FORUM_TRACKING_OPTIONAL, true, 1, 1],
            'Tracking optional, not subscribed' => [FORUM_TRACKING_OPTIONAL, false, 1, 0],
            'Tracking off, subscribed' => [FORUM_TRACKING_OFF, true, 0, 1],
            'Tracking off, not subscribed' => [FORUM_TRACKING_OFF, false, 0, 0],
        ];
    }

    /**
     * The discussions are sorted with the given sort order and direction, and split into pages.
     */
    public function test_get_discussions_sorted_pages(): void {
        $this->resetAfterTest();
        [$course, $forum, $student] = $this->create_forum_with_student();
        $generator = self::getDataGenerator()->get_plugin_generator('mod_forum');
        $record = ['course' => $course->id, 'forum' => $forum->id, 'userid' => $student->id];
        $bravo = $generator->create_discussion($record + ['name' => 'Bravo']);
        $charlie = $generator->create_discussion($record + ['name' => 'Charlie']);
        $alpha = $generator->create_discussion($record + ['name' => 'Alpha']);
        $query = ['sortOrder' => 'discussion', 'sortDirection' => 'asc', 'perPage' => 2];

        $response = $this->get_discussions($forum->id, $query + ['page' => 0]);
        $this->assert_valid_response($response);
        $firstpage = $this->decode_response($response);
        $this->assertSame([$alpha->id, $bravo->id], array_column($firstpage->summaries, 'id'));
        $this->assertTrue($firstpage->state->hasdiscussions);
        $this->assertSame(3, $firstpage->totalCount);
        $this->assertSame('discussion', $firstpage->sortOrder);
        $this->assertSame('asc', $firstpage->sortDirection);

        $secondpage = $this->decode_response($this->get_discussions($forum->id, $query + ['page' => 1]));
        $this->assertSame([$charlie->id], array_column($secondpage->summaries, 'id'));
        $this->assertSame(3, $secondpage->totalCount);
        $this->assertSame(1, $secondpage->page);
        $this->assertSame(2, $secondpage->perPage);

        $descending = $this->decode_response($this->get_discussions($forum->id, ['sortDirection' => 'desc'] + $query));
        $this->assertSame([$charlie->id, $bravo->id], array_column($descending->summaries, 'id'));
    }

    /**
     * The discussion creation time is returned.
     */
    public function test_get_discussions_summaries_created_and_sort(): void {
        global $DB;

        $this->resetAfterTest();
        [$course, $forum, $student] = $this->create_forum_with_student();
        $discussion = self::getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id,
            'forum' => $forum->id,
            'userid' => $student->id,
        ]);
        $firstpost = $DB->get_record('forum_posts', ['discussion' => $discussion->id, 'parent' => 0]);

        set_user_preference('forum_discussionlistsortorder', discussion_list::SORTORDER_REPLIES_ASC);

        $response = $this->get_discussions($forum->id, ['sortOrder' => 'created', 'sortDirection' => 'desc']);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        $this->assertSame((int) $firstpost->created, $result->summaries[0]->discussion->times->created);
        $this->assertEquals((object) ['hasdiscussions' => true], $result->state);
        $this->assertSame('created', $result->sortOrder);
        $this->assertSame('desc', $result->sortDirection);
    }

    /**
     * A page past the last one returns no discussions, but still returns the total count.
     */
    public function test_get_discussions_page_out_of_range(): void {
        $this->resetAfterTest();
        [$course, $forum, $student] = $this->create_forum_with_student();
        $generator = self::getDataGenerator()->get_plugin_generator('mod_forum');
        $record = ['course' => $course->id, 'forum' => $forum->id, 'userid' => $student->id];
        $generator->create_discussion($record);
        $generator->create_discussion($record);
        $generator->create_discussion($record);

        foreach ([2, PHP_INT_MAX] as $page) {
            $response = $this->get_discussions($forum->id, ['page' => $page, 'perPage' => 2]);

            $this->assert_valid_response($response);
            $result = $this->decode_response($response);
            $this->assertSame([], $result->summaries);
            $this->assertFalse($result->state->hasdiscussions);
            $this->assertSame(3, $result->totalCount);
            $this->assertSame($page, $result->page);
        }
    }

    /**
     * An unknown forum id is not found.
     */
    public function test_unknown_forum(): void {
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->assert_not_found_response($this->get_discussions(-1));
    }

    /**
     * A user who is not enrolled in the course cannot get the list.
     */
    public function test_not_enrolled(): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();
        $this->setUser(self::getDataGenerator()->create_user());

        $this->assert_access_denied_response($this->get_discussions($forum->id));
    }

    /**
     * A user who is not enrolled, but can enrol in the course, gets selfenrol as true. Guest access lets them in.
     */
    public function test_get_discussions_selfenrol(): void {
        $this->resetAfterTest();
        $course = self::getDataGenerator()->create_course();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => $course->id]);

        enrol_get_plugin('guest')->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED]);
        enrol_get_plugin('self')->add_instance($course, ['status' => ENROL_INSTANCE_ENABLED, 'customint6' => 1]);
        $this->setUser(self::getDataGenerator()->create_user());

        $response = $this->get_discussions($forum->id);

        $this->assert_valid_response($response);
        $this->assertTrue($this->decode_response($response)->forum->capabilities->selfenrol);
    }

    /**
     * A student cannot get the list of a hidden forum, but a teacher can.
     */
    public function test_hidden_forum(): void {
        $this->resetAfterTest();
        [$course, $forum, $student] = $this->create_forum_with_student(['visible' => 0]);
        $teacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher');

        $this->setUser($teacher);
        $this->assert_valid_response($this->get_discussions($forum->id));

        $this->setUser($student);
        $this->assert_access_denied_response($this->get_discussions($forum->id));
    }

    /**
     * Who can get the list of a site home forum without logging in, as in view.php.
     *
     * @param string $user 'none' for a visitor who is not logged in, or 'guest' for the guest user.
     * @param bool $forcelogin Whether "Force users to log in" is on.
     * @param bool $visible Whether the forum is visible.
     * @param bool $allowed Whether the visitor can get the list.
     */
    #[DataProvider('site_home_visitor_provider')]
    public function test_site_home_visitor(string $user, bool $forcelogin, bool $visible, bool $allowed): void {
        $this->resetAfterTest();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => SITEID, 'visible' => (int) $visible]);
        $discussion = self::getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion([
            'course' => SITEID,
            'forum' => $forum->id,
            'userid' => get_admin()->id,
        ]);
        set_config('forcelogin', (int) $forcelogin);
        if ($user === 'guest') {
            $this->setGuestUser();
        } else {
            $this->setUser(0);
        }

        $response = $this->get_discussions($forum->id);

        if ($allowed) {
            $this->assert_valid_response($response);
            $result = $this->decode_response($response);
            $this->assertSame(1, $result->totalCount);
            $this->assertSame([$discussion->id], array_column($result->summaries, 'id'));
        } else {
            $this->assert_access_denied_response($response);
        }
    }

    /**
     * Provides the site home visitor cases.
     *
     * @return array
     */
    public static function site_home_visitor_provider(): array {
        return [
            'Not logged in, visible forum' => ['none', false, true, true],
            'Guest, visible forum' => ['guest', false, true, true],
            'Not logged in, force login on' => ['none', true, true, false],
            'Not logged in, hidden forum' => ['none', false, false, false],
            'Guest, hidden forum' => ['guest', false, false, false],
        ];
    }

    /**
     * A visitor who is not logged in cannot get the list of a forum in a course.
     */
    public function test_course_forum_not_logged_in(): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();
        set_config('forcelogin', 0);
        $this->setUser(0);

        $this->assert_access_denied_response($this->get_discussions($forum->id));
    }

    /**
     * A visitor who is not logged in needs the capability to view discussions.
     */
    public function test_site_home_not_logged_in_without_capability(): void {
        global $CFG;

        $this->resetAfterTest();
        $forum = self::getDataGenerator()->create_module('forum', ['course' => SITEID]);
        assign_capability(
            'mod/forum:viewdiscussion',
            CAP_PROHIBIT,
            $CFG->notloggedinroleid,
            context_module::instance($forum->cmid),
        );
        set_config('forcelogin', 0);
        $this->setUser(0);

        $this->assert_access_denied_response($this->get_discussions($forum->id));
    }

    /**
     * A user without the capability to view discussions is rejected.
     */
    public function test_without_capability(): void {
        global $DB;

        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('mod/forum:viewdiscussion', CAP_PROHIBIT, $studentrole, context_module::instance($forum->cmid));

        $this->assert_access_denied_response($this->get_discussions($forum->id));
    }

    /**
     * Invalid values are rejected.
     *
     * @param array $query The query parameters.
     */
    #[DataProvider('invalid_values_provider')]
    public function test_invalid_values(array $query): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();

        $this->assert_invalid_parameter_response($this->get_discussions($forum->id, $query));
    }

    /**
     * Provides invalid sort orders, sort directions, pages, page sizes and groups.
     *
     * @return array
     */
    public static function invalid_values_provider(): array {
        return [
            'Unknown sort order' => [['sortOrder' => 'unknown']],
            'Sort order in upper case' => [['sortOrder' => 'GROUP']],
            'Numeric sort order' => [['sortOrder' => 1]],
            'Unknown sort direction' => [['sortDirection' => 'up']],
            'Negative page' => [['page' => -1]],
            'Negative page size' => [['perPage' => -1]],
            'Page size 0' => [['perPage' => 0]],
            'Page size above the maximum' => [['perPage' => forums::MAX_PERPAGE + 1]],
            'Negative group' => [['groupId' => -1]],
        ];
    }

    /**
     * The page size limits, including a site setting larger than the default maximum.
     */
    public function test_perpage_limits(): void {
        $this->resetAfterTest();
        [, $forum] = $this->create_forum_with_student();

        set_config('forum_manydiscussions', 20);
        $response = $this->get_discussions($forum->id, ['perPage' => 1]);
        $this->assertEquals(1, $this->decode_response($response)->perPage);
        $response = $this->get_discussions($forum->id, ['perPage' => forums::MAX_PERPAGE]);
        $this->assertEquals(forums::MAX_PERPAGE, $this->decode_response($response)->perPage);

        // A site that shows more discussions per page can also request them.
        set_config('forum_manydiscussions', 150);
        $response = $this->get_discussions($forum->id, ['perPage' => 150]);
        $this->assertEquals(150, $this->decode_response($response)->perPage);
        $this->assert_invalid_parameter_response($this->get_discussions($forum->id, ['perPage' => 151]));
    }

    /**
     * Create a forum in group mode with groups A and B, a discussion in each group and one for all participants,
     * and a student who is a member of group A only.
     *
     * @param int $groupmode The group mode of the forum.
     * @return array The forum, the student, the groups and the discussions, by name.
     */
    private function create_forum_with_groups(int $groupmode): array {
        $generator = self::getDataGenerator();
        [$course, $forum, $student] = $this->create_forum_with_student(['groupmode' => $groupmode]);
        $groupa = $generator->create_group(['courseid' => $course->id, 'name' => 'Group A']);
        $groupb = $generator->create_group(['courseid' => $course->id, 'name' => 'Group B']);
        $generator->create_group_member(['groupid' => $groupa->id, 'userid' => $student->id]);

        $forumgenerator = $generator->get_plugin_generator('mod_forum');
        $record = ['course' => $course->id, 'forum' => $forum->id, 'userid' => get_admin()->id];
        $discussions = [
            'all' => $forumgenerator->create_discussion($record),
            'a' => $forumgenerator->create_discussion($record + ['groupid' => $groupa->id]),
            'b' => $forumgenerator->create_discussion($record + ['groupid' => $groupb->id]),
        ];

        return [$forum, $student, ['a' => $groupa, 'b' => $groupb], $discussions];
    }

    /**
     * Get the ids of the discussions in a response, sorted.
     *
     * @param \stdClass $result The decoded response.
     * @return int[]
     */
    private function get_discussion_ids(\stdClass $result): array {
        $ids = array_column($result->summaries, 'id');
        sort($ids);
        return $ids;
    }

    /**
     * A group the user can access filters the discussions, and the discussions for all participants are kept.
     *
     * @param int $groupmode The group mode of the forum.
     * @param bool $accessallgroups Whether the user can access all groups.
     * @param string $group The requested group, 'a' or 'b'.
     * @param bool $allowed Whether the user can get the discussions of the group.
     */
    #[DataProvider('group_access_provider')]
    public function test_group_access(int $groupmode, bool $accessallgroups, string $group, bool $allowed): void {
        global $DB;

        $this->resetAfterTest();
        [$forum, , $groups, $discussions] = $this->create_forum_with_groups($groupmode);
        if ($accessallgroups) {
            $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
            assign_capability('moodle/site:accessallgroups', CAP_ALLOW, $studentrole, context_module::instance($forum->cmid));
        }

        $response = $this->get_discussions($forum->id, ['groupId' => $groups[$group]->id]);

        if (!$allowed) {
            $this->assert_access_denied_response($response);
            return;
        }
        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        $expected = [$discussions['all']->id, $discussions[$group]->id];
        sort($expected);
        $this->assertSame($expected, $this->get_discussion_ids($result));
        $this->assertSame(2, $result->totalCount);
        $this->assertSame((int) $groups[$group]->id, $result->groups->current);
    }

    /**
     * Provides the group modes, capabilities and requested groups.
     *
     * @return array
     */
    public static function group_access_provider(): array {
        return [
            'Separate groups, own group' => [SEPARATEGROUPS, false, 'a', true],
            'Separate groups, other group' => [SEPARATEGROUPS, false, 'b', false],
            'Separate groups, other group, access all groups' => [SEPARATEGROUPS, true, 'b', true],
            'Visible groups, own group' => [VISIBLEGROUPS, false, 'a', true],
            'Visible groups, other group' => [VISIBLEGROUPS, false, 'b', true],
        ];
    }

    /**
     * A group of another course is rejected, even for a user who can access all groups.
     */
    public function test_group_of_another_course(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $forum = self::getDataGenerator()->create_module('forum', [
            'course' => self::getDataGenerator()->create_course()->id,
            'groupmode' => VISIBLEGROUPS,
        ]);
        $othercourse = self::getDataGenerator()->create_course();
        $othergroup = self::getDataGenerator()->create_group(['courseid' => $othercourse->id]);

        $this->assert_access_denied_response($this->get_discussions($forum->id, ['groupId' => $othergroup->id]));
    }

    /**
     * A group outside the grouping of the forum is rejected.
     */
    public function test_group_outside_grouping(): void {
        $this->resetAfterTest();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $groupa = $generator->create_group(['courseid' => $course->id]);
        $groupb = $generator->create_group(['courseid' => $course->id]);
        $grouping = $generator->create_grouping(['courseid' => $course->id]);
        $generator->create_grouping_group(['groupingid' => $grouping->id, 'groupid' => $groupa->id]);
        $forum = $generator->create_module('forum', [
            'course' => $course->id,
            'groupmode' => VISIBLEGROUPS,
            'groupingid' => $grouping->id,
        ]);
        $student = $generator->create_and_enrol($course, 'student');
        $this->setUser($student);

        $this->assert_valid_response($this->get_discussions($forum->id, ['groupId' => $groupa->id]));
        $this->assert_access_denied_response($this->get_discussions($forum->id, ['groupId' => $groupb->id]));
    }

    /**
     * Without a group, the current group of the user in the activity is used, and group 0 requests all participants.
     *
     * @param int $groupmode The group mode of the forum.
     * @param bool $accessallgroups Whether the user can access all groups.
     * @param array $query The query parameters.
     * @param string|null $current The expected current group, 'a', or null for all participants.
     * @param string[] $discussions The expected discussions.
     * @param string[] $options The expected group options, 'all' for all participants.
     */
    #[DataProvider('current_group_provider')]
    public function test_current_group(
        int $groupmode,
        bool $accessallgroups,
        array $query,
        ?string $current,
        array $discussions,
        array $options,
    ): void {
        global $DB;

        $this->resetAfterTest();
        [$forum, , $groups, $forumdiscussions] = $this->create_forum_with_groups($groupmode);
        if ($accessallgroups) {
            $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
            assign_capability('moodle/site:accessallgroups', CAP_ALLOW, $studentrole, context_module::instance($forum->cmid));
        }
        $groupnames = ['all' => get_string('allparticipants'), 'a' => 'Group A', 'b' => 'Group B'];

        $response = $this->get_discussions($forum->id, $query);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        $expectedids = array_map(fn(string $name): int => (int) $forumdiscussions[$name]->id, $discussions);
        sort($expectedids);
        $this->assertSame($expectedids, $this->get_discussion_ids($result));
        $this->assertSame($current === null ? 0 : (int) $groups[$current]->id, $result->groups->current);
        $this->assertEquals(
            array_map(fn(string $name): object => (object) [
                'id' => $name === 'all' ? 0 : (int) $groups[$name]->id,
                'name' => $groupnames[$name],
            ], $options),
            $result->groups->options,
        );
    }

    /**
     * Provides the group modes and the requests without a group or for all participants.
     *
     * @return array
     */
    public static function current_group_provider(): array {
        return [
            // The current group of a group member starts as their first group, in both group modes.
            'Separate groups, no group' => [SEPARATEGROUPS, false, [], 'a', ['all', 'a'], ['a']],
            'Visible groups, no group' => [VISIBLEGROUPS, false, [], 'a', ['all', 'a'], ['all', 'a', 'b']],
            // Group 0 selects all participants instead of the current group, when the user can see them.
            'Visible groups, group 0' => [
                VISIBLEGROUPS, false, ['groupId' => 0], null, ['all', 'a', 'b'], ['all', 'a', 'b'],
            ],
            // The current group of a user who can access all groups starts as all participants.
            'Separate groups, access all groups, no group' => [
                SEPARATEGROUPS, true, [], null, ['all', 'a', 'b'], ['all', 'a', 'b'],
            ],
            'Separate groups, access all groups, group 0' => [
                SEPARATEGROUPS, true, ['groupId' => 0], null, ['all', 'a', 'b'], ['all', 'a', 'b'],
            ],
        ];
    }

    /**
     * A student in separate groups who is not in any group only gets the discussions for all participants.
     */
    public function test_separate_groups_without_group(): void {
        $this->resetAfterTest();
        [$forum, $student, $groups, $discussions] = $this->create_forum_with_groups(SEPARATEGROUPS);
        groups_remove_member($groups['a'], $student);

        // All participants is their only option, so they can also request it.
        foreach ([[], ['groupId' => 0]] as $query) {
            $response = $this->get_discussions($forum->id, $query);

            $this->assert_valid_response($response);
            $result = $this->decode_response($response);
            $this->assertSame([(int) $discussions['all']->id], $this->get_discussion_ids($result));
            $this->assertSame(0, $result->groups->current);
            $this->assertEquals(
                [(object) ['id' => 0, 'name' => get_string('allparticipants')]],
                $result->groups->options,
            );
        }
    }

    /**
     * A group member in separate groups cannot request all participants, which is not one of their options.
     */
    public function test_separate_groups_all_participants_denied(): void {
        $this->resetAfterTest();
        [$forum] = $this->create_forum_with_groups(SEPARATEGROUPS);

        $this->assert_access_denied_response($this->get_discussions($forum->id, ['groupId' => 0]));
    }

    /**
     * Group 0 requests all participants even when the current group of the user in the activity is a group, and
     * does not change the current group.
     */
    public function test_all_participants_with_current_group(): void {
        global $DB;

        $this->resetAfterTest();
        [$forum, , $groups, $discussions] = $this->create_forum_with_groups(SEPARATEGROUPS);
        $studentrole = $DB->get_field('role', 'id', ['shortname' => 'student']);
        assign_capability('moodle/site:accessallgroups', CAP_ALLOW, $studentrole, context_module::instance($forum->cmid));

        // Select group A as the current group, like view.php does with the "group" URL parameter.
        $cm = get_fast_modinfo($forum->course)->get_cm($forum->cmid);
        $_GET['group'] = $groups['a']->id;
        groups_get_activity_group($cm, true);
        unset($_GET['group']);

        $result = $this->decode_response($this->get_discussions($forum->id));
        $this->assertSame((int) $groups['a']->id, $result->groups->current);

        $result = $this->decode_response($this->get_discussions($forum->id, ['groupId' => 0]));
        $this->assertSame(0, $result->groups->current);
        $expectedids = array_map(fn(object $discussion): int => (int) $discussion->id, array_values($discussions));
        sort($expectedids);
        $this->assertSame($expectedids, $this->get_discussion_ids($result));

        // The current group of the user is not changed by the request.
        $this->assertEquals($groups['a']->id, groups_get_activity_group($cm));
    }

    /**
     * The group names in the options are encoded like the group names of the discussions.
     */
    public function test_group_option_name_encoding(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $forum = $generator->create_module('forum', ['course' => $course->id, 'groupmode' => VISIBLEGROUPS]);
        $group = $generator->create_group(['courseid' => $course->id, 'name' => 'Research & Design']);
        $generator->get_plugin_generator('mod_forum')->create_discussion([
            'course' => $course->id,
            'forum' => $forum->id,
            'userid' => get_admin()->id,
            'groupid' => $group->id,
        ]);

        $result = $this->decode_response($this->get_discussions($forum->id, ['groupId' => $group->id]));

        $options = array_column($result->groups->options, 'name', 'id');
        $this->assertSame('Research &#38; Design', $options[$group->id]);
        $this->assertSame($result->summaries[0]->discussion->group->name, $options[$group->id]);
    }

    /**
     * A forum without group mode returns no groups, and ignores the requested group.
     */
    public function test_no_group_mode(): void {
        $this->resetAfterTest();
        [$forum, , $groups] = $this->create_forum_with_groups(NOGROUPS);

        $response = $this->get_discussions($forum->id, ['groupId' => $groups['b']->id]);

        $this->assert_valid_response($response);
        $result = $this->decode_response($response);
        $this->assertFalse(property_exists($result, 'groups'));
        $this->assertSame(3, $result->totalCount);
        $this->assertCount(3, $result->summaries);
    }

    /**
     * The route requires the discussion read scope.
     */
    public function test_route_scopes(): void {
        $this->resetAfterTest();
        $this->assert_route_required_scopes(
            [['mod_forum:discussion:read']],
            [forums::class, 'get_discussions'],
        );
    }

    /**
     * Get the discussion list of a forum as the current user, and check that the request succeeds.
     *
     * @param int $forumid
     * @param array $query Query parameters.
     * @return \stdClass The decoded response.
     */
    private function get_list(int $forumid, array $query = []): \stdClass {
        $response = $this->get_discussions($forumid, $query);
        $this->assert_valid_response($response);
        return $this->decode_response($response);
    }

    /**
     * Create a course with a forum, two students and an editing teacher.
     *
     * The welcome email is turned off. Otherwise a user enrolled after the first teacher, who is the course contact,
     * gets an email that sets up the page theme, and the route then cannot set the course of the page.
     *
     * @param array $forumoptions Extra settings for the forum.
     * @return array The course, the forum, the two students and the teacher.
     */
    private function create_course_with_users(array $forumoptions = []): array {
        global $DB;

        $generator = self::getDataGenerator();
        $course = $generator->create_course();
        $DB->set_field('enrol', 'customint1', ENROL_DO_NOT_SEND_EMAIL, ['courseid' => $course->id, 'enrol' => 'manual']);
        $forum = $generator->create_module('forum', ['course' => $course->id] + $forumoptions);
        return [
            $course,
            $forum,
            $generator->create_and_enrol($course, 'student'),
            $generator->create_and_enrol($course, 'student'),
            $generator->create_and_enrol($course, 'editingteacher'),
        ];
    }

    /**
     * Create a discussion in a forum.
     *
     * @param \stdClass $forum
     * @param \stdClass $user The user who starts the discussion.
     * @param array $record Extra settings for the discussion.
     * @return \stdClass The discussion.
     */
    private function create_discussion(\stdClass $forum, \stdClass $user, array $record = []): \stdClass {
        return self::getDataGenerator()->get_plugin_generator('mod_forum')->create_discussion(
            ['course' => $forum->course, 'forum' => $forum->id, 'userid' => $user->id] + $record,
        );
    }

    /**
     * Reply to the first post of a discussion.
     *
     * @param \stdClass $discussion
     * @param \stdClass $user The user who replies.
     * @param array $record Extra settings for the post.
     * @return \stdClass The reply.
     */
    private function create_reply(\stdClass $discussion, \stdClass $user, array $record = []): \stdClass {
        return self::getDataGenerator()->get_plugin_generator('mod_forum')->create_post(
            ['discussion' => $discussion->id, 'parent' => $discussion->firstpost, 'userid' => $user->id] + $record,
        );
    }

    /**
     * Set a capability of a role in the context of a forum.
     *
     * @param string $capability
     * @param int $permission
     * @param string $role The short name of the role.
     * @param \stdClass $forum
     */
    private function set_capability(string $capability, int $permission, string $role, \stdClass $forum): void {
        global $DB;

        $roleid = $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
        assign_capability($capability, $permission, $roleid, context_module::instance($forum->cmid), true);
    }

    /**
     * Set the "Forum tracking" preference of a user, and log them in.
     *
     * @param \stdClass $user
     * @param int $trackforums 1 to track forums, 0 not to.
     */
    private function set_track_forums(\stdClass $user, int $trackforums): void {
        global $DB;

        $DB->set_field('user', 'trackforums', $trackforums, ['id' => $user->id]);
        $this->setUser(\core_user::get_user($user->id));
    }

    /**
     * Get the discussion names of a response, in the order of the response.
     *
     * @param \stdClass $result The decoded response.
     * @return string[]
     */
    private static function get_names(\stdClass $result): array {
        return array_map(fn(\stdClass $summary): string => $summary->discussion->name, $result->summaries);
    }

    /**
     * Get the summary of a discussion from a response.
     *
     * @param \stdClass $result The decoded response.
     * @param int $discussionid
     * @return \stdClass
     */
    private static function get_summary(\stdClass $result, int $discussionid): \stdClass {
        foreach ($result->summaries as $summary) {
            if ($summary->id === $discussionid) {
                return $summary;
            }
        }
        self::fail("Discussion {$discussionid} is not in the list.");
    }

    /**
     * Pinned discussions come first, then the favourites of the user, then the others in the requested direction.
     *
     * Every sort order puts the pinned discussions and the favourites first in the same way, so only the direction
     * changes between the cases.
     *
     * @param string $sortdirection
     * @param string[] $expected The expected discussion names, in order.
     */
    #[DataProvider('pinned_then_favourites_provider')]
    public function test_pinned_then_favourites_first(string $sortdirection, array $expected): void {
        $this->resetAfterTest();
        [, $forum, $student1, $student2, $teacher] = $this->create_course_with_users();
        $now = time();
        $discussions = [];
        foreach (['Alpha', 'Bravo', 'Charlie', 'Delta', 'Echo'] as $index => $name) {
            $discussions[$name] = $this->create_discussion($forum, $teacher, [
                'name' => $name,
                'timemodified' => $now - (5 - $index) * HOURSECS,
                'pinned' => $name === 'Bravo' ? FORUM_DISCUSSION_PINNED : FORUM_DISCUSSION_UNPINNED,
            ]);
        }
        // Charlie is a favourite of the first student, and Delta of the second student only.
        $forumcontext = context_module::instance($forum->cmid);
        foreach ([[$student1, 'Charlie'], [$student2, 'Delta']] as [$user, $name]) {
            \core_favourites\service_factory::get_service_for_user_context(context_user::instance($user->id))
                ->create_favourite('mod_forum', 'discussions', $discussions[$name]->id, $forumcontext);
        }
        $this->setUser($student1);

        $result = $this->get_list($forum->id, ['sortOrder' => 'lastpost', 'sortDirection' => $sortdirection]);

        $this->assertSame($expected, self::get_names($result));
        $pinned = array_column(array_column($result->summaries, 'discussion'), 'pinned', 'name');
        $this->assertSame(['Bravo' => true], array_filter($pinned));
    }

    /**
     * Provides the sort directions and the expected order of the discussions.
     *
     * @return array
     */
    public static function pinned_then_favourites_provider(): array {
        return [
            'Newest first' => ['desc', ['Bravo', 'Charlie', 'Echo', 'Delta', 'Alpha']],
            // The pinned discussion and the favourite do not follow the direction.
            'Oldest first' => ['asc', ['Bravo', 'Charlie', 'Alpha', 'Delta', 'Echo']],
        ];
    }

    /**
     * Timed discussions outside their display period are only listed for their author and for users who can view
     * hidden timed posts, and only those users get the timed flags.
     *
     * @param string $viewer The user who gets the list: student1 or teacher.
     * @param array $expected The expected discussions by name, with null or the istimed and visible flags.
     */
    #[DataProvider('hidden_timed_discussions_provider')]
    public function test_hidden_timed_discussions(string $viewer, array $expected): void {
        $this->resetAfterTest();
        set_config('forum_enabletimedposts', 1);
        [, $forum, $student1, , $teacher] = $this->create_course_with_users();
        $now = time();
        $periods = [
            'untimed' => [],
            'current' => ['timestart' => $now - DAYSECS, 'timeend' => $now + DAYSECS],
            'future' => ['timestart' => $now + DAYSECS],
            'expired' => ['timestart' => $now - 2 * DAYSECS, 'timeend' => $now - DAYSECS],
        ];
        foreach ($periods as $name => $period) {
            $this->create_discussion($forum, $teacher, ['name' => $name] + $period);
        }
        $this->create_discussion($forum, $student1, ['name' => 'own future'] + $periods['future']);
        $this->setUser(['student1' => $student1, 'teacher' => $teacher][$viewer]);

        $result = $this->get_list($forum->id);

        $timed = [];
        foreach ($result->summaries as $summary) {
            $flags = $summary->discussion->timed;
            $timed[$summary->discussion->name] = $flags->istimed === null ? null : [$flags->istimed, $flags->visible];
        }
        ksort($timed);
        ksort($expected);
        $this->assertSame($expected, $timed);
        $this->assertSame(count($expected), $result->totalCount);
    }

    /**
     * Provides the users who get the list, and the discussions and timed flags they get.
     *
     * @return array
     */
    public static function hidden_timed_discussions_provider(): array {
        return [
            'Student, who started one' => ['student1', [
                'untimed' => null,
                'current' => null,
                'own future' => [true, false],
            ]],
            'Teacher, who can view hidden timed posts' => ['teacher', [
                'untimed' => [false, true],
                'current' => [true, true],
                'future' => [true, false],
                'expired' => [true, false],
                'own future' => [true, false],
            ]],
        ];
    }

    /**
     * In a group, the list and the total count also leave out the hidden timed discussions.
     *
     * The list and the count of a group come from other queries than those of the whole forum.
     *
     * @param string $viewer The user who gets the list: student1 or teacher.
     * @param string[] $expected The names of the expected discussions, sorted.
     */
    #[DataProvider('hidden_timed_discussions_in_a_group_provider')]
    public function test_hidden_timed_discussions_in_a_group(string $viewer, array $expected): void {
        $this->resetAfterTest();
        set_config('forum_enabletimedposts', 1);
        [$course, $forum, $student1, , $teacher] = $this->create_course_with_users(['groupmode' => SEPARATEGROUPS]);
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $student1->id]);
        $future = ['groupid' => $group->id, 'timestart' => time() + DAYSECS];
        $this->create_discussion($forum, $teacher, ['name' => 'untimed', 'groupid' => $group->id]);
        $this->create_discussion($forum, $teacher, ['name' => 'future'] + $future);
        $this->create_discussion($forum, $student1, ['name' => 'own future'] + $future);
        $this->setUser(['student1' => $student1, 'teacher' => $teacher][$viewer]);

        $result = $this->get_list($forum->id, ['groupId' => $group->id]);

        $names = self::get_names($result);
        sort($names);
        $this->assertSame($expected, $names);
        $this->assertSame(count($expected), $result->totalCount);
    }

    /**
     * Provides the users who get the list of a group, and the discussions they get.
     *
     * @return array
     */
    public static function hidden_timed_discussions_in_a_group_provider(): array {
        return [
            'Student, who started one' => ['student1', ['own future', 'untimed']],
            'Teacher, who can view hidden timed posts' => ['teacher', ['future', 'own future', 'untimed']],
        ];
    }

    /**
     * Whether the user can start a discussion, and the group notice, follow the group of the list: the current group
     * of the user when no group is requested, or else the requested group.
     */
    public function test_forum_block_follows_resolved_group(): void {
        $this->resetAfterTest();
        [$course, $forum, $student1] = $this->create_course_with_users(['groupmode' => VISIBLEGROUPS]);
        $generator = self::getDataGenerator();
        $own = $generator->create_group(['courseid' => $course->id]);
        $other = $generator->create_group(['courseid' => $course->id]);
        $generator->create_group_member(['groupid' => $own->id, 'userid' => $student1->id]);
        $this->setUser($student1);

        $result = $this->get_list($forum->id);
        $this->assertTrue($result->forum->capabilities->create);
        $this->assertSame([], $result->notices);

        $result = $this->get_list($forum->id, ['groupId' => $other->id]);
        $this->assertFalse($result->forum->capabilities->create);
        $this->assertSame([get_string('cannotadddiscussion', 'mod_forum')], array_column($result->notices, 'message'));
    }

    /**
     * In a Q and A forum, the reply count includes the replies the student cannot read before they post.
     */
    public function test_qanda_reply_count_before_posting(): void {
        $this->resetAfterTest();
        [, $forum, $student1, $student2, $teacher] = $this->create_course_with_users(['type' => 'qanda']);
        $discussion = $this->create_discussion($forum, $teacher);
        $this->create_reply($discussion, $student2);
        $this->setUser($student1);

        $summary = self::get_summary($this->get_list($forum->id), $discussion->id);

        $this->assertSame(1, $summary->replies);
        // The question itself stays visible.
        $this->assertSame(fullname($teacher), $summary->firstpostauthor->fullname);
        // The latest post author is not checked on purpose. The discussion summary exporter decides whether it can be
        // seen from the first post, which is always visible in a Q and A forum, so the student sees who replied last
        // before they post. Whether that should change is an open question, so this test does not lock it in.
    }

    /**
     * In a Q and A forum, the link to the participants of the discussion group needs the student to post first, unless
     * they can view the discussions without posting.
     */
    public function test_qanda_participants_link(): void {
        $this->resetAfterTest();
        [$course, $forum, $student1, $student2, $teacher] = $this->create_course_with_users([
            'type' => 'qanda',
            'groupmode' => VISIBLEGROUPS,
        ]);
        $group = self::getDataGenerator()->create_group(['courseid' => $course->id]);
        foreach ([$student1, $student2] as $student) {
            self::getDataGenerator()->create_group_member(['groupid' => $group->id, 'userid' => $student->id]);
        }
        $discussion = $this->create_discussion($forum, $teacher, ['groupid' => $group->id]);
        $this->setUser($student1);

        $urls = self::get_summary($this->get_list($forum->id), $discussion->id)->discussion->group->urls;
        $this->assertFalse(property_exists($urls, 'userlist'));

        $this->create_reply($discussion, $student1);

        $urls = self::get_summary($this->get_list($forum->id), $discussion->id)->discussion->group->urls;
        $this->assertTrue(property_exists($urls, 'userlist'));

        $this->set_capability('mod/forum:viewqandawithoutposting', CAP_ALLOW, 'student', $forum);
        $this->setUser($student2);

        $urls = self::get_summary($this->get_list($forum->id), $discussion->id)->discussion->group->urls;
        $this->assertTrue(property_exists($urls, 'userlist'));
    }

    /**
     * In a forum where each person posts one discussion, a student cannot start another one after their first.
     */
    public function test_eachuser_create_after_posting(): void {
        $this->resetAfterTest();
        [, $forum, $student1, $student2] = $this->create_course_with_users(['type' => 'eachuser']);
        $this->create_discussion($forum, $student1);

        $this->setUser($student1);
        $this->assertFalse($this->get_list($forum->id)->forum->capabilities->create);
        // A student who has not started a discussion yet still can.
        $this->setUser($student2);
        $this->assertTrue($this->get_list($forum->id)->forum->capabilities->create);
    }

    /**
     * The unread counts are there when the user can track the forum, and the tracked flag says whether the user tracks
     * it, which they can stop doing in a forum where tracking is optional.
     *
     * @param int $trackingtype The tracking type of the forum.
     * @param bool $stoptracking Whether the user stops tracking the forum.
     * @param int $tracked The expected tracked flag.
     * @param int $unread The expected unread count of the discussion.
     */
    #[DataProvider('unread_counts_provider')]
    public function test_unread_counts(int $trackingtype, bool $stoptracking, int $tracked, int $unread): void {
        $this->resetAfterTest();
        set_config('forum_trackreadposts', 1);
        [, $forum, $student1, , $teacher] = $this->create_course_with_users(['trackingtype' => $trackingtype]);
        $this->set_track_forums($student1, 1);
        if ($stoptracking) {
            forum_tp_stop_tracking($forum->id, $student1->id);
        }
        $discussion = $this->create_discussion($forum, $teacher);
        $this->create_reply($discussion, $teacher);
        $this->create_reply($discussion, $teacher);

        $result = $this->get_list($forum->id);

        $this->assertSame($tracked, $result->forum->userstate->tracked);
        $this->assertSame($unread, self::get_summary($result, $discussion->id)->unread);
    }

    /**
     * Provides the tracking types, and whether the user stops tracking the forum.
     *
     * @return array
     */
    public static function unread_counts_provider(): array {
        return [
            'Tracking off' => [FORUM_TRACKING_OFF, false, 0, 0],
            'Tracking optional' => [FORUM_TRACKING_OPTIONAL, false, 1, 3],
            // The user can still track the forum, so the unread count stays.
            'Tracking optional, user stopped tracking the forum' => [FORUM_TRACKING_OPTIONAL, true, 0, 3],
        ];
    }

    /**
     * The unread counts leave out the posts the user has read and the posts older than the "forum_oldpostdays" setting.
     */
    public function test_unread_counts_skip_read_and_old_posts(): void {
        global $DB;

        $this->resetAfterTest();
        set_config('forum_trackreadposts', 1);
        set_config('forum_oldpostdays', 14);
        [, $forum, $student1, , $teacher] = $this->create_course_with_users(['trackingtype' => FORUM_TRACKING_OPTIONAL]);
        $this->set_track_forums($student1, 1);
        $discussion = $this->create_discussion($forum, $teacher);
        $read = $this->create_reply($discussion, $teacher);
        $old = $this->create_reply($discussion, $teacher);
        $this->assertSame(3, self::get_summary($this->get_list($forum->id), $discussion->id)->unread);

        forum_tp_add_read_record($student1->id, $read->id);
        $this->assertSame(2, self::get_summary($this->get_list($forum->id), $discussion->id)->unread);

        $DB->set_field('forum_posts', 'modified', time() - 15 * DAYSECS, ['id' => $old->id]);
        $this->assertSame(1, self::get_summary($this->get_list($forum->id), $discussion->id)->unread);
    }

    /**
     * A private reply only counts for its author, its recipient and the users who can read private replies.
     *
     * @param string $viewer The user who gets the list: student1 (the recipient), student2, teacher (the author) or
     *      otherteacher (a teacher who is neither the author nor the recipient).
     * @param bool $prohibit Whether the teachers are prohibited from reading private replies.
     * @param int $replies The expected reply count.
     * @param bool $latestisprivate Whether the latest post is the private reply.
     * @param int $unread The expected unread count.
     */
    #[DataProvider('private_replies_provider')]
    public function test_private_replies(
        string $viewer,
        bool $prohibit,
        int $replies,
        bool $latestisprivate,
        int $unread,
    ): void {
        $this->resetAfterTest();
        set_config('forum_trackreadposts', 1);
        set_config('forum_allowforcedreadtracking', 1);
        [$course, $forum, $student1, $student2, $teacher] = $this->create_course_with_users([
            'trackingtype' => FORUM_TRACKING_FORCED,
        ]);
        $otherteacher = self::getDataGenerator()->create_and_enrol($course, 'editingteacher');
        $discussion = $this->create_discussion($forum, $student1);
        $private = $this->create_reply($discussion, $teacher, ['privatereplyto' => $student1->id]);
        if ($prohibit) {
            $this->set_capability('mod/forum:readprivatereplies', CAP_PROHIBIT, 'editingteacher', $forum);
        }
        $this->setUser([
            'student1' => $student1,
            'student2' => $student2,
            'teacher' => $teacher,
            'otherteacher' => $otherteacher,
        ][$viewer]);

        $summary = self::get_summary($this->get_list($forum->id), $discussion->id);

        $this->assertSame($replies, $summary->replies);
        $this->assertSame((int) ($latestisprivate ? $private->id : $discussion->firstpost), $summary->latestpostid);
        $this->assertSame($unread, $summary->unread);
    }

    /**
     * Provides the users who get the list, with their reply count, latest post and unread count.
     *
     * @return array
     */
    public static function private_replies_provider(): array {
        // Nobody has read the posts, so the unread count is 2 when the private reply counts, and 1 when it does not.
        return [
            'Recipient' => ['student1', false, 1, true, 2],
            'Another student' => ['student2', false, 0, false, 1],
            // Without the capability, only being the author gives access.
            'Author, who cannot read private replies' => ['teacher', true, 1, true, 2],
            // Neither the author nor the recipient, so only the capability gives access.
            'Another teacher, who can read private replies' => ['otherteacher', false, 1, true, 2],
        ];
    }

    /**
     * After the cut-off date, only users who can override it can start a discussion or reply.
     */
    public function test_cutoff_date(): void {
        $this->resetAfterTest();
        [, $forum, $student1, , $teacher] = $this->create_course_with_users(['cutoffdate' => time() - DAYSECS]);
        $discussion = $this->create_discussion($forum, $teacher);

        foreach ([[$student1, false], [$teacher, true]] as [$user, $canpost]) {
            $this->setUser($user);
            $result = $this->get_list($forum->id);
            $this->assertSame($canpost, $result->forum->capabilities->create);
            $this->assertSame($canpost, self::get_summary($result, $discussion->id)->discussion->capabilities->post);
        }
    }

    /**
     * A student who reached the posting limit cannot start a discussion or reply, unlike a teacher.
     */
    public function test_throttling(): void {
        $this->resetAfterTest();
        [, $forum, $student1, , $teacher] = $this->create_course_with_users([
            'blockafter' => 1,
            'blockperiod' => DAYSECS,
        ]);
        $discussion = $this->create_discussion($forum, $student1);

        foreach ([[$student1, false], [$teacher, true]] as [$user, $canpost]) {
            $this->setUser($user);
            $result = $this->get_list($forum->id);
            $this->assertSame($canpost, $result->forum->capabilities->create);
            $this->assertSame($canpost, self::get_summary($result, $discussion->id)->discussion->capabilities->post);
        }
    }

    /**
     * A discussion is locked by hand, or after the "Lock discussions after a period of inactivity" setting, and the
     * time-locked flag tells them apart.
     */
    public function test_locked_discussions(): void {
        $this->resetAfterTest();
        [, $forum, $student1, , $teacher] = $this->create_course_with_users(['lockdiscussionafter' => DAYSECS]);
        $bytheteacher = $this->create_discussion($forum, $teacher, ['timelocked' => time() - MINSECS]);
        $inactive = $this->create_discussion($forum, $teacher, ['timemodified' => time() - 2 * DAYSECS]);
        $this->setUser($student1);

        $result = $this->get_list($forum->id);

        foreach ([[$bytheteacher, false], [$inactive, true]] as [$discussion, $istimelocked]) {
            $exported = self::get_summary($result, $discussion->id)->discussion;
            $this->assertTrue($exported->locked);
            $this->assertSame($istimelocked, $exported->istimelocked);
        }
    }

    /**
     * The actions of each discussion follow the capabilities of the user and the subscription mode of the forum.
     *
     * @param string $role The role of the user in the course: student or editingteacher.
     * @param array $overrides Capability overrides for the role in the forum.
     * @param array $forumoptions Extra settings for the forum.
     * @param bool[] $expected The expected capabilities, by name.
     */
    #[DataProvider('row_capabilities_provider')]
    public function test_row_capabilities(string $role, array $overrides, array $forumoptions, array $expected): void {
        $this->resetAfterTest();
        [, $forum, $student1, , $teacher] = $this->create_course_with_users($forumoptions);
        foreach ($overrides as $capability => $permission) {
            $this->set_capability($capability, $permission, $role, $forum);
        }
        $discussion = $this->create_discussion($forum, $teacher);
        $this->setUser($role === 'student' ? $student1 : $teacher);

        $exported = self::get_summary($this->get_list($forum->id), $discussion->id)->discussion;

        foreach ($expected as $name => $value) {
            $this->assertSame($value, $exported->capabilities->$name, $name);
        }
    }

    /**
     * Provides the roles, overrides and forum settings, with the expected capabilities.
     *
     * @return array
     */
    public static function row_capabilities_provider(): array {
        return [
            'Student' => ['student', [], [], [
                'subscribe' => true,
                'move' => false,
                'pin' => false,
                'post' => true,
                'manage' => false,
                'favourite' => true,
            ]],
            'Editing teacher' => ['editingteacher', [], [], [
                'subscribe' => true,
                'move' => true,
                'pin' => true,
                'post' => true,
                'manage' => true,
                'favourite' => true,
            ]],
            // Both roles can favourite and subscribe by default.
            'Student who cannot favourite' => [
                'student', ['mod/forum:cantogglefavourite' => CAP_PROHIBIT], [], ['favourite' => false],
            ],
            'Student, subscription disabled' => [
                'student', [], ['forcesubscribe' => FORUM_DISALLOWSUBSCRIBE], ['subscribe' => false],
            ],
        ];
    }

    /**
     * Each forum type that uses the discussion list returns its discussions.
     *
     * @param string $type The forum type.
     */
    #[DataProvider('forum_types_provider')]
    public function test_summaries_for_each_type(string $type): void {
        $this->resetAfterTest();
        [, $forum, $student1, , $teacher] = $this->create_course_with_users(['type' => $type]);
        $discussion = $this->create_discussion($forum, $teacher);
        $this->setUser($student1);

        $result = $this->get_list($forum->id);

        $this->assertSame(1, $result->totalCount);
        $this->assertSame([(int) $discussion->id], array_column($result->summaries, 'id'));
    }

    /**
     * Provides the forum types that use the discussion list.
     *
     * @return array
     */
    public static function forum_types_provider(): array {
        return [
            'Standard forum for general use' => ['general'],
            'Each person posts one discussion' => ['eachuser'],
            'Q and A forum' => ['qanda'],
            'News forum' => ['news'],
        ];
    }
}
