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

namespace core_user\local;

use core\exception\access_denied_exception;
use core\exception\conflict_exception;
use core\exception\field_errors_exception;
use core\exception\not_found_exception;
use core\exception\required_capability_exception;
use core\exception\unprocessable_entity_exception;
use stdClass;

/**
 * Tests for the user updater.
 *
 * @package    core_user
 * @category   test
 * @copyright  Meirza Arson <meirza.arson@moodle.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(user_updater::class)]
final class user_updater_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
    }

    /**
     * Update a user as the current user.
     *
     * @param stdClass $user
     * @param array $changes The new values, keyed by user record property
     * @param callable|null $precondition
     * @return stdClass The updated record
     */
    private function update(stdClass $user, array $changes, ?callable $precondition = null): stdClass {
        return \core\di::get(user_updater::class)->update(
            (int) $user->id,
            (object) $changes,
            ['firstname' => 'firstName', 'suspended' => 'suspended', 'city' => 'profile/city'],
            $precondition,
        );
    }

    /**
     * Get the pointer and code of each problem reported when updating the user.
     *
     * @param stdClass $user
     * @param array $changes
     * @param string $classname The exception expected
     * @return string[]
     */
    private function get_problems(stdClass $user, array $changes, string $classname): array {
        try {
            $this->update($user, $changes);
        } catch (field_errors_exception $e) {
            $this->assertInstanceOf($classname, $e);
            return array_map(fn (array $error): string => "{$error['pointer']}:{$error['code']}", $e->errors);
        }
        $this->fail('Expected the update to be rejected');
    }

    public function test_only_supplied_fields_change(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user(['city' => 'Perth', 'institution' => 'Moodle', 'suspended' => 1]);
        $this->setAdminUser();
        $sink = $this->redirectEvents();

        $updated = $this->update($user, ['city' => '', 'firstname' => 'Alex', 'suspended' => 0]);

        $record = $DB->get_record('user', ['id' => $user->id]);
        $this->assertEquals($record, $updated);
        $this->assertSame('', $record->city);
        $this->assertSame('Alex', $record->firstname);
        $this->assertSame('0', $record->suspended);
        $this->assertSame('Moodle', $record->institution);
        $this->assertSame($user->email, $record->email);
        $events = array_filter($sink->get_events(), fn ($event) => $event instanceof \core\event\user_updated);
        $this->assertCount(1, $events);
    }

    public function test_timezone_preference(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user(['timezone' => 'Europe/London']);
        $this->setAdminUser();
        set_config('forcetimezone', 'Asia/Jakarta');

        $this->update($user, ['timezone' => 'Australia/Perth']);
        $this->assertSame('Australia/Perth', $DB->get_field('user', 'timezone', ['id' => $user->id]));

        $this->update($user, ['timezone' => null]);
        $this->assertSame('99', $DB->get_field('user', 'timezone', ['id' => $user->id]));
    }

    public function test_invalid_values_are_named_for_the_caller(): void {
        $user = $this->getDataGenerator()->create_user();
        $this->setAdminUser();

        $this->assertSame(
            ['#/firstName:invalidvalue', '#/timezone:invalidvalue'],
            $this->get_problems($user, ['firstname' => '', 'timezone' => '99'], unprocessable_entity_exception::class),
        );
        $this->assertSame(
            ['#/username:invalidvalue', '#/lastname:invalidvalue', '#/email:invalidvalue', '#/descriptionformat:invalidvalue'],
            $this->get_problems(
                $user,
                ['username' => '', 'lastname' => ' ', 'email' => '', 'descriptionformat' => 99],
                unprocessable_entity_exception::class,
            ),
        );
        $this->assertSame(
            ['#/mailformat:invalidvalue', '#/maildisplay:invalidvalue'],
            $this->get_problems($user, ['mailformat' => 2, 'maildisplay' => 3], unprocessable_entity_exception::class),
        );
        $this->assertSame('', $this->update($user, ['city' => '', 'descriptionformat' => FORMAT_HTML])->city);
    }

    public function test_conflicts_with_other_accounts(): void {
        $this->getDataGenerator()->create_user(['username' => 'taken', 'email' => 'taken@example.com']);
        $user = $this->getDataGenerator()->create_user(['username' => 'alice', 'email' => 'alice@example.com']);
        $this->setAdminUser();

        $this->assertSame(
            ['#/username:usernameexists', '#/email:emailexists'],
            $this->get_problems($user, ['username' => 'taken', 'email' => 'TAKEN@example.com'], conflict_exception::class),
        );
        $this->assertSame('alice', $this->update($user, ['username' => 'alice', 'email' => 'Alice@Example.com'])->username);

        // An address shared before the site required unique ones only conflicts when it is sent.
        $this->getDataGenerator()->create_user(['email' => 'alice@example.com']);
        $this->assertSame('Perth', $this->update($user, ['city' => 'Perth'])->city);
    }

    public function test_self_edit_cannot_change_administrative_fields(): void {
        $user = $this->getDataGenerator()->create_user(['idnumber' => 'A1']);
        $this->setUser($user);

        $this->assertSame('Alex', $this->update($user, ['firstname' => 'Alex', 'city' => 'Perth'])->firstname);
        // Sending a value which is not changing is not an administrative change.
        $this->assertSame('A1', $this->update($user, ['idnumber' => 'A1', 'city' => 'Perth'])->idnumber);

        $administrative = [
            'username' => 'other',
            'idnumber' => 'B2',
            'auth' => 'nologin',
            'confirmed' => 0,
            'email' => 'new@example.com',
            'suspended' => 1,
        ];
        foreach ($administrative as $property => $value) {
            try {
                $this->update($user, [$property => $value]);
                $this->fail("Expected {$property} to be refused");
            } catch (access_denied_exception) {
                $this->assertTrue(true);
            }
        }
    }

    public function test_self_edit_requires_edit_own_profile(): void {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/user:editownprofile', CAP_PROHIBIT, $roleid, \core\context\system::instance());
        role_assign($roleid, $user->id, \core\context\system::instance());
        $this->setUser($user);

        $this->expectException(required_capability_exception::class);
        $this->update($user, ['city' => 'Perth']);
    }

    public function test_editing_another_user_requires_capability(): void {
        $this->setUser($this->getDataGenerator()->create_user());

        $this->expectException(required_capability_exception::class);
        $this->update($this->getDataGenerator()->create_user(), ['city' => 'Perth']);
    }

    public function test_editing_another_user_with_edit_profile(): void {
        global $DB;

        $parent = $this->getDataGenerator()->create_user();
        $child = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/user:editprofile', CAP_ALLOW, $roleid, \core\context\system::instance());
        role_assign($roleid, $parent->id, \core\context\user::instance($child->id));
        $this->setUser($parent);

        $this->update($child, ['city' => 'Perth']);
        $this->assertSame('Perth', $DB->get_field('user', 'city', ['id' => $child->id]));

        $this->expectException(access_denied_exception::class);
        $this->update($child, ['email' => 'new@example.com']);
    }

    public function test_protected_accounts(): void {
        global $CFG, $DB;

        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        assign_capability('moodle/user:update', CAP_ALLOW, $roleid, \core\context\system::instance());
        role_assign($roleid, $user->id, \core\context\system::instance());
        $this->setUser($user);

        $remote = $this->getDataGenerator()->create_user(['mnethostid' => $CFG->mnet_localhost_id + 1]);
        foreach ([get_admin(), \core_user::get_user($CFG->siteguest), $remote] as $target) {
            try {
                $this->update($target, ['city' => 'Perth']);
                $this->fail("Expected user {$target->id} to be protected");
            } catch (access_denied_exception) {
                $this->assertNotSame('Perth', $DB->get_field('user', 'city', ['id' => $target->id]));
            }
        }

        $deleted = $this->getDataGenerator()->create_user();
        delete_user($deleted);
        $this->expectException(not_found_exception::class);
        $this->update($deleted, ['city' => 'Perth']);
    }

    public function test_authentication_plugin_locks(): void {
        $user = $this->getDataGenerator()->create_user(['city' => 'Perth', 'institution' => '']);
        set_config('field_lock_city', 'locked', 'auth_manual');
        set_config('field_lock_institution', 'unlockedifempty', 'auth_manual');
        $this->setUser($user);

        $this->assertSame('Moodle', $this->update($user, ['institution' => 'Moodle'])->institution);
        foreach (['city' => 'Sydney', 'institution' => 'Other'] as $property => $value) {
            try {
                $this->update($user, [$property => $value]);
                $this->fail("Expected the {$property} lock to apply");
            } catch (access_denied_exception $e) {
                // The refused field is named as the caller sent it.
                $name = $property === 'city' ? 'profile.city' : 'institution';
                $this->assertStringContainsString(get_string('cannoteditfields', 'error', $name), $e->getMessage());
            }
        }

        // An administrator may change a locked field, as on the administration form.
        $this->setAdminUser();
        $this->assertSame('Sydney', $this->update($user, ['city' => 'Sydney'])->city);
    }

    public function test_suspending_ends_sessions(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user();
        (new \core\tests\session\mock_handler())->add_test_session((object) [
            'state' => 0, 'sid' => md5('suspend'), 'sessdata' => null, 'userid' => $user->id,
            'timecreated' => time(), 'timemodified' => time(), 'firstip' => '10.0.0.1', 'lastip' => '10.0.0.1',
        ]);
        $this->setAdminUser();

        $this->update($user, ['city' => 'Perth']);
        $this->assertTrue($DB->record_exists('sessions', ['userid' => $user->id]));

        $this->update($user, ['suspended' => 1]);
        $this->assertFalse($DB->record_exists('sessions', ['userid' => $user->id]));
    }

    public function test_username_changes_only_with_an_internal_authentication_plugin(): void {
        $this->setAdminUser();
        $external = $this->getDataGenerator()->create_user(['auth' => 'shibboleth', 'username' => 'external']);
        $internal = $this->getDataGenerator()->create_user(['auth' => 'manual', 'username' => 'internal']);

        $refused = [
            [$external, ['username' => 'renamed']],
            [$internal, ['username' => 'renamed', 'auth' => 'shibboleth']],
        ];
        foreach ($refused as [$user, $changes]) {
            try {
                $this->update($user, $changes);
                $this->fail('Expected the new username to be refused');
            } catch (access_denied_exception) {
                $this->assertTrue(true);
            }
        }

        // Moving the account to a plugin which keeps it in Moodle allows the new username, as the form does.
        $this->assertSame('renamed', $this->update($external, ['username' => 'renamed', 'auth' => 'manual'])->username);
    }

    public function test_confirming_uses_the_authentication_plugin(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user(['auth' => 'email', 'confirmed' => 0]);
        $this->setAdminUser();

        $this->update($user, ['confirmed' => 1]);
        $this->assertSame('1', $DB->get_field('user', 'confirmed', ['id' => $user->id]));

        // A confirmed account is never unconfirmed.
        try {
            $this->update($user, ['confirmed' => 0]);
            $this->fail('Expected unconfirming to be refused');
        } catch (access_denied_exception) {
            $this->assertSame('1', $DB->get_field('user', 'confirmed', ['id' => $user->id]));
        }

        // The nologin plugin cannot confirm accounts.
        $other = $this->getDataGenerator()->create_user(['auth' => 'nologin', 'confirmed' => 0]);
        $this->expectException(access_denied_exception::class);
        $this->update($other, ['confirmed' => 1]);
    }

    public function test_precondition_sees_the_current_record_and_can_stop_the_update(): void {
        global $DB;

        $user = $this->getDataGenerator()->create_user(['city' => 'Perth']);
        $this->setAdminUser();

        try {
            $this->update($user, ['city' => 'Sydney'], function (stdClass $current) use ($user): void {
                $this->assertSame((string) $user->id, (string) $current->id);
                $this->assertSame('Perth', $current->city);
                throw new \core\exception\precondition_failed_exception();
            });
            $this->fail('Expected the precondition to fail');
        } catch (\core\exception\precondition_failed_exception) {
            $this->assertSame('Perth', $DB->get_field('user', 'city', ['id' => $user->id]));
        }
    }

    public function test_failure_leaves_no_partial_update(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/auth/email/auth.php');

        // The test must not run inside a transaction of its own, or the rollback cannot be seen.
        $this->preventResetByRollback();
        $user = $this->getDataGenerator()->create_user(['auth' => 'email', 'confirmed' => 0, 'city' => 'Perth']);
        $this->setAdminUser();

        $plugin = $this->createMock(\auth_plugin_email::class);
        $plugin->method('can_confirm')->willReturn(true);
        $plugin->method('user_confirm')->willThrowException(new \RuntimeException('Failure after saving'));
        $authentication = $this->createMock(\core\authentication::class);
        $authentication->method('get_plugin')->willReturn($plugin);
        \core\di::set(\core\authentication::class, $authentication);

        try {
            $this->update($user, ['city' => 'Sydney', 'confirmed' => 1]);
            $this->fail('Expected the failure to be thrown');
        } catch (\RuntimeException $e) {
            $this->assertSame('Failure after saving', $e->getMessage());
        }

        $this->assertSame('Perth', $DB->get_field('user', 'city', ['id' => $user->id]));
    }
}
