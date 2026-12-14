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

namespace core_user\route\schema;

use core\exception\unprocessable_entity_exception;
use core\router\schema\specification;

/**
 * Tests for the UserUpdate request schema.
 *
 * @package    core_user
 * @category   test
 * @copyright  Meirza Arson <meirza.arson@moodle.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(user_update::class)]
final class user_update_test extends \advanced_testcase {
    /**
     * Get the pointer and code of each problem raised when validating the data.
     *
     * @param array $data
     * @return string[]
     */
    private function get_errors(array $data): array {
        try {
            (new user_update())->validate_data($data);
        } catch (unprocessable_entity_exception $e) {
            return array_map(fn (array $error): string => "{$error['pointer']}:{$error['code']}", $e->errors);
        }
        $this->fail('Expected the data to be rejected');
    }

    public function test_every_writable_field_maps_to_a_user_property(): void {
        $data = [
            'username' => 'alex', 'idnumber' => 'S1', 'firstName' => 'Alex', 'lastName' => 'Student',
            'firstNamePhonetic' => 'Al-ex', 'lastNamePhonetic' => 'Stoo-dent', 'middleName' => 'Morgan',
            'alternateName' => 'Al', 'email' => 'alex@example.com', 'mailFormat' => 0, 'mailDisplay' => 2,
            'language' => 'en', 'calendarType' => '', 'authenticationMethod' => 'manual', 'confirmed' => false,
            'suspended' => true, 'profileImageAlt' => 'Alex', 'timeZonePreference' => null, 'profile' => [
                'city' => '', 'country' => 'AU', 'institution' => 'Moodle', 'department' => 'Dev', 'address' => '1 Road',
                'description' => '<p>Hi</p>', 'descriptionFormat' => 1, 'phone' => '1', 'mobilePhone' => '2',
            ],
        ];

        $this->assertSame($data, (new user_update())->validate_data($data));
        $this->assertEquals((object) [
            'username' => 'alex', 'idnumber' => 'S1', 'firstname' => 'Alex', 'lastname' => 'Student',
            'firstnamephonetic' => 'Al-ex', 'lastnamephonetic' => 'Stoo-dent', 'middlename' => 'Morgan',
            'alternatename' => 'Al', 'email' => 'alex@example.com', 'mailformat' => 0, 'maildisplay' => 2,
            'lang' => 'en', 'calendartype' => '', 'auth' => 'manual', 'confirmed' => 0, 'suspended' => 1,
            'imagealt' => 'Alex', 'timezone' => null, 'city' => '', 'country' => 'AU', 'institution' => 'Moodle',
            'department' => 'Dev', 'address' => '1 Road', 'description' => '<p>Hi</p>', 'descriptionformat' => 1,
            'phone1' => '1', 'phone2' => '2',
        ], user_update::get_changes($data));
        $fields = [...array_keys(array_diff_key($data, ['profile' => true])), ...array_map(
            fn (string $field): string => "profile/{$field}",
            array_keys($data['profile']),
        )];
        $this->assertSame($fields, array_values(user_update::PROPERTIES));
    }

    public function test_omitted_fields_are_not_changes(): void {
        $this->assertEquals((object) ['city' => 'Perth'], user_update::get_changes(['profile' => ['city' => 'Perth']]));
        $this->assertEquals(new \stdClass(), user_update::get_changes(['profile' => []]));
    }

    public function test_rejected_input(): void {
        $this->assertSame(['#/:nofields'], $this->get_errors([]));
        $this->assertSame(
            ['#/firstName:invalidvalue', '#/id:readonlyfield', '#/timeZone:readonlyfield', '#/deleted:readonlyfield',
                '#/customFields:unknownfield', '#/city:unknownfield', '#/profile/town:unknownfield',
                '#/profile/country:invalidvalue', '#/profile/id:unknownfield'],
            $this->get_errors([
                'firstName' => null, 'id' => 1, 'timeZone' => 'UTC', 'deleted' => false, 'customFields' => [],
                'city' => 'Perth', 'profile' => ['town' => 'Perth', 'country' => null, 'id' => 1],
            ]),
        );
        // The profile must be an object.
        $this->assertSame(['#/profile:invalidvalue'], $this->get_errors(['profile' => ['Perth']]));
    }

    public function test_description(): void {
        $data = (new user_update())->get_openapi_description(new specification());

        $this->assertFalse($data->additionalProperties);
        $this->assertFalse($data->properties->profile->additionalProperties);
        $this->assertSame(1, $data->minProperties);
        $this->assertObjectNotHasProperty('required', $data);
        $this->assertSame(['string', 'null'], $data->properties->timeZonePreference->type);
        $this->assertSame('string', $data->properties->firstName->type);
    }
}
