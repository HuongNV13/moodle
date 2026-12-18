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

use core\exception\field_errors_exception;
use core\exception\invalid_parameter_exception;
use core\exception\unprocessable_entity_exception;
use core\param;
use core\router\schema\objects\scalar_type;
use core\router\schema\objects\schema_object;
use core\router\schema\referenced_object;
use core\router\schema\specification;
use stdClass;

/**
 * The schema of a request to update a user.
 *
 * @package    core_user
 * @copyright  Meirza Arson <meirza.arson@moodle.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class user_update extends schema_object implements referenced_object {
    /** @var string[] Fields of the User representation which cannot be written */
    private const READONLY = ['id', 'fullName', 'profileImageUrl', 'profileImageUrlSmall', 'timeZone', 'deleted'];

    /** @var string[] The request field for each user record property, nested fields separated by a slash */
    public const PROPERTIES = [
        'username' => 'username',
        'idnumber' => 'idnumber',
        'firstname' => 'firstName',
        'lastname' => 'lastName',
        'firstnamephonetic' => 'firstNamePhonetic',
        'lastnamephonetic' => 'lastNamePhonetic',
        'middlename' => 'middleName',
        'alternatename' => 'alternateName',
        'email' => 'email',
        'mailformat' => 'mailFormat',
        'maildisplay' => 'mailDisplay',
        'lang' => 'language',
        'calendartype' => 'calendarType',
        'auth' => 'authenticationMethod',
        'confirmed' => 'confirmed',
        'suspended' => 'suspended',
        'imagealt' => 'profileImageAlt',
        'timezone' => 'timeZonePreference',
        'city' => 'profile/city',
        'country' => 'profile/country',
        'institution' => 'profile/institution',
        'department' => 'profile/department',
        'address' => 'profile/address',
        'description' => 'profile/description',
        'descriptionformat' => 'profile/descriptionFormat',
        'phone1' => 'profile/phone',
        'phone2' => 'profile/mobilePhone',
    ];

    /**
     * Constructor.
     *
     * @param mixed[] ...$extra
     */
    public function __construct(...$extra) {
        // Only timeZonePreference may be sent as null. Optional text is cleared with an empty string.
        $field = fn (param $type, ?string $description = null): scalar_type => new scalar_type(
            $type,
            nullable: false,
            description: $description,
        );

        $extra['description'] = 'Request to update an existing user account.';
        $extra['content'] = [
            'username' => $field(
                param::USERNAME,
                'Nonblank username following site policy and uniqueness rules. Requires administrative account-edit permission.',
            ),
            'idnumber' => $field(
                param::RAW,
                'Account identifier. Requires administrative account-edit permission; no new uniqueness guarantee.',
            ),
            'firstName' => $field(param::NOTAGS),
            'lastName' => $field(param::NOTAGS),
            'firstNamePhonetic' => $field(param::NOTAGS),
            'lastNamePhonetic' => $field(param::NOTAGS),
            'middleName' => $field(param::NOTAGS),
            'alternateName' => $field(param::NOTAGS),
            'email' => $field(param::EMAIL, 'Requires administrative account-edit permission.'),
            'mailFormat' => $field(param::INT, 'Email format preference: 0 for plain text, 1 for HTML.'),
            'mailDisplay' => $field(
                param::INT,
                'Email visibility preference: 0 for hidden, 1 for everyone, 2 for course members.',
            ),
            'language' => $field(param::LANG, 'Stored Moodle language preference, following installed-language validation.'),
            'calendarType' => $field(
                param::PLUGIN,
                'Installed calendar type plugin name, such as gregorian. An empty string clears the preference to follow'
                    . ' the site calendar.',
            ),
            'authenticationMethod' => $field(
                param::AUTH,
                'Supported account authentication plugin. Requires administrative account-edit permission.',
            ),
            'confirmed' => $field(
                param::BOOL,
                'Account confirmation, not universal email verification. Only true is accepted for an account which is'
                    . ' already confirmed. Requires administrative account-edit permission, and an authentication plugin'
                    . ' which can confirm accounts.',
            ),
            'suspended' => $field(
                param::BOOL,
                'Requires administrative account-edit permission. Suspending an account ends its active sessions.',
            ),
            'profileImageAlt' => $field(param::TEXT, 'Profile image alternative text, not an image upload.'),
            'timeZonePreference' => new scalar_type(
                param::TIMEZONE,
                nullable: true,
                description: 'Supported IANA timezone preference, or null for the server default. The effective timeZone'
                    . ' is read-only.',
            ),
            'profile' => new schema_object(content: [
                'city' => $field(param::TEXT),
                'country' => $field(param::ALPHA, 'ISO 3166-1 alpha-2 country code.'),
                'institution' => $field(param::TEXT),
                'department' => $field(param::TEXT),
                'address' => $field(param::TEXT),
                'description' => $field(param::RAW),
                'descriptionFormat' => $field(param::INT, 'Moodle content format for the supplied description.'),
                'phone' => $field(param::NOTAGS),
                'mobilePhone' => $field(param::NOTAGS),
            ]),
        ];

        parent::__construct(...$extra);
    }

    /**
     * Validate the request, reporting every empty, unknown, read-only and invalid field together.
     *
     * @param mixed $data
     * @return array The data, unchanged
     * @throws unprocessable_entity_exception
     */
    #[\Override]
    public function validate_data(mixed $data) {
        $errors = [];
        if ($data === []) {
            $errors[] = field_errors_exception::error('nofields', get_string('nofields', 'error'));
        }
        $this->validate_object($this, $data, [], $errors);

        if ($errors) {
            throw new unprocessable_entity_exception($errors);
        }

        return $data;
    }

    /**
     * Validate each field of an object against the schema, adding a problem entry for each failure.
     *
     * @param schema_object $schema
     * @param array $data
     * @param string[] $path The names leading to this object in the request
     * @param array $errors The problem entries found so far
     */
    private function validate_object(schema_object $schema, array $data, array $path, array &$errors): void {
        foreach ($data as $key => $value) {
            // Where this field sits in the request, for example ['profile', 'city'], so an error can point at it.
            $fieldpath = [...$path, (string) $key];
            // The same location as a readable name, for example 'profile.city', for the error message.
            $field = implode('.', $fieldpath);

            if (!$schema->has($key)) {
                $code = ($path === [] && in_array($key, self::READONLY, true)) ? 'readonlyfield' : 'unknownfield';
                $errors[] = field_errors_exception::error($code, get_string($code, 'error', $field), ...$fieldpath);
                continue;
            }

            $type = $schema->get($key);
            if ($type instanceof schema_object) {
                // The profile must be a JSON object, which decodes to an associative array, or to [] for {}.
                $valid = is_array($value) && ($value === [] || !array_is_list($value));
                if ($valid) {
                    $this->validate_object($type, $value, $fieldpath, $errors);
                }
            } else {
                try {
                    $type->validate_data($value);
                    $valid = true;
                } catch (invalid_parameter_exception) {
                    $valid = false;
                }
            }

            if (!$valid) {
                $errors[] = field_errors_exception::error(
                    'invalidvalue',
                    get_string('invalidvalue', 'error', $field),
                    ...$fieldpath,
                );
            }
        }
    }

    #[\Override]
    public function get_openapi_description(
        specification $api,
        ?string $path = null,
    ): ?\stdClass {
        $data = parent::get_openapi_description($api, $path);
        $data->additionalProperties = false;
        $data->properties->profile->additionalProperties = false;
        $data->minProperties = 1;

        return $data;
    }

    /**
     * Get the changes asked for in a valid request, keyed by user record property.
     *
     * @param array $data
     * @return stdClass
     */
    public static function get_changes(array $data): stdClass {
        foreach ($data['profile'] ?? [] as $key => $value) {
            $data["profile/{$key}"] = $value;
        }

        $changes = new stdClass();
        foreach (self::PROPERTIES as $property => $field) {
            if (array_key_exists($field, $data)) {
                $changes->{$property} = $data[$field];
            }
        }
        foreach (['confirmed', 'suspended'] as $property) {
            if (isset($changes->{$property})) {
                $changes->{$property} = (int) $changes->{$property};
            }
        }

        return $changes;
    }
}
