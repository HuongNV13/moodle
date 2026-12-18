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

namespace core_user\route\requests;

use core\router\schema\example;
use core\router\schema\request_body;
use core\router\schema\response\content\payload_response_type;
use core_user\route\schema\user_update;

/**
 * The request body to update a user.
 *
 * @package    core_user
 * @copyright  Meirza Arson <meirza.arson@moodle.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class user_update_request extends request_body {
    /**
     * Constructor.
     */
    public function __construct() {
        parent::__construct(
            description: 'Supply at least one writable account or standard profile field. Omitted fields are unchanged.'
                . ' Only timeZonePreference accepts null (server default); other null, unknown, read-only and customFields'
                . ' inputs are rejected with 422. Standard profile fields go in profile, where descriptionFormat specifies'
                . ' the Moodle content format when writing description.',
            required: true,
            content: new payload_response_type(
                schema: new user_update(),
                examples: [
                    new example(
                        name: 'updateNameAndTimeZone',
                        summary: "Update a user's name and time zone",
                        description: 'Change only the supplied core fields. Other values remain unchanged. The caller must'
                            . ' have permission to edit this user, and authentication-plugin field locks still apply.',
                        value: ['firstName' => 'Alex', 'lastName' => 'Student', 'timeZonePreference' => 'Australia/Perth'],
                    ),
                    new example(
                        name: 'updateAccountDetails',
                        summary: 'Update account identifiers, language and additional names',
                        description: 'Administrative fields require applicable account-edit permissions; self scope alone'
                            . ' is insufficient.',
                        value: [
                            'username' => 'alex.student',
                            'idnumber' => 'STUDENT-001',
                            'language' => 'en',
                            'calendarType' => 'gregorian',
                            'authenticationMethod' => 'manual',
                            'confirmed' => true,
                            'firstNamePhonetic' => 'Al-ex',
                            'lastNamePhonetic' => 'Stoo-dent',
                            'middleName' => 'Morgan',
                            'alternateName' => 'Alex',
                            'profileImageAlt' => 'Alex smiling',
                        ],
                    ),
                    new example(
                        name: 'followServerTimeZone',
                        summary: 'Follow the server default timezone',
                        value: ['timeZonePreference' => null],
                    ),
                    new example(
                        name: 'updateDescription',
                        summary: 'Update a formatted profile description',
                        value: [
                            'profile' => [
                                'description' => '<p>A <strong>formatted</strong> profile.</p>',
                                'descriptionFormat' => 1,
                            ],
                        ],
                    ),
                    new example(
                        name: 'updateEmail',
                        summary: "Change a user's email address",
                        description: 'Set a new email address. This administrative field requires moodle/user:update, even'
                            . " when changing the caller's own account. Site email uniqueness rules apply.",
                        value: ['email' => 'alex.student@example.invalid'],
                    ),
                    new example(
                        name: 'suspendAccount',
                        summary: 'Suspend a user account',
                        description: 'Suspend the account and invalidate its active sessions. Requires moodle/user:update.'
                            . ' Other core fields remain unchanged.',
                        value: ['suspended' => true],
                    ),
                    new example(
                        name: 'updateLocation',
                        summary: 'Update profile location',
                        description: "Change the user's city and country, leaving all other profile fields unchanged. The"
                            . ' country is an ISO 3166-1 alpha-2 code.',
                        value: ['profile' => ['city' => 'Perth', 'country' => 'AU']],
                    ),
                    new example(
                        name: 'updateOrganisation',
                        summary: 'Update organisation details',
                        description: 'Change the institution and department without modifying other profile fields.'
                            . ' Authentication-plugin field locks still apply.',
                        value: ['profile' => ['institution' => 'Example University', 'department' => 'Computer Science']],
                    ),
                    new example(
                        name: 'clearOptionalProfileField',
                        summary: 'Clear an optional profile field',
                        description: 'Remove the current city value by sending an empty string. Omitted profile fields'
                            . ' remain unchanged.',
                        value: ['profile' => ['city' => '']],
                    ),
                ],
            ),
        );
    }
}
