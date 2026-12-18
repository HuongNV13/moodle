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

use core\context\system;
use core\context\user;
use core\current_user;
use core\dml\database_proxy;
use core\exception\access_denied_exception;
use core\exception\conflict_exception;
use core\exception\field_errors_exception;
use core\exception\not_found_exception;
use core\exception\unprocessable_entity_exception;
use stdClass;

/**
 * Updates some of the values of a user record, applying the same permissions as the profile editing forms.
 *
 * @package    core_user
 * @copyright  Meirza Arson <meirza.arson@moodle.com>
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class user_updater {
    /** @var string[] Properties which only a user with moodle/user:update may change, even on their own account */
    private const ADMINISTRATIVE = ['username', 'idnumber', 'auth', 'confirmed', 'email', 'suspended'];

    /** @var string[] Properties which every account must have a value for */
    private const NONBLANK = ['username', 'firstname', 'lastname', 'email'];

    /** @var int Seconds to wait for another update of the same user to finish */
    private const LOCK_TIMEOUT = 5;

    /**
     * Constructor.
     *
     * @param database_proxy $db
     * @param current_user $currentuser
     * @param \core\authentication $authentication
     */
    public function __construct(
        /** @var database_proxy The database */
        protected database_proxy $db,
        /** @var current_user The user making the change */
        protected current_user $currentuser,
        /** @var \core\authentication Provides the authentication plugins */
        protected \core\authentication $authentication,
    ) {
    }

    /**
     * Update a user.
     *
     * @param int $userid
     * @param stdClass $changes The new values, keyed by user record property. A null timezone follows the server.
     * @param string[] $fieldnames The caller's name for each property, used to point at it in errors, nested names
     *     separated by a slash. Any other is pointed at by its own name.
     * @param callable|null $precondition Called with the current record just before it is changed, while no other
     *     update of this user can start. It may throw to stop the update.
     * @return stdClass The updated record
     * @throws not_found_exception If the user does not exist or is deleted
     * @throws access_denied_exception If the user is protected, or a property may not be changed by the current user
     * @throws \core\exception\required_capability_exception If the current user may not edit this user
     * @throws unprocessable_entity_exception If any value is not allowed
     * @throws conflict_exception If the username or email address is used by another account
     */
    public function update(int $userid, stdClass $changes, array $fieldnames = [], ?callable $precondition = null): stdClass {
        // Hold a lock so that the precondition still holds when the change is written.
        $lock = \core\lock\lock_config::get_lock_factory('core_user_update')->get_lock("user_{$userid}", self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new conflict_exception([field_errors_exception::error('locktimeout', get_string('locktimeout'))]);
        }

        try {
            $current = $this->db->get_record('user', ['id' => $userid]);
            if (!$current || $current->deleted) {
                throw new not_found_exception('user', (string) $userid);
            }

            $changes = clone $changes;
            $this->require_editable($current, $changes, $fieldnames);

            $this->validate($changes, $fieldnames);
            $this->check_conflicts($current, $changes, $fieldnames);

            if ($precondition) {
                $precondition($current);
            }

            $this->save($current, $changes);
        } finally {
            $lock->release();
        }

        // Ending sessions cannot be rolled back, so it waits until the change is saved.
        if (!empty($changes->suspended) && !$current->suspended) {
            \core\session\manager::destroy_user_sessions($userid);
        }

        return $this->db->get_record('user', ['id' => $userid], '*', MUST_EXIST);
    }

    /**
     * Ensure the current user may make these changes to the user, as the profile editing forms would allow.
     *
     * @param stdClass $current The user's current record
     * @param stdClass $changes
     * @param string[] $fieldnames
     * @throws access_denied_exception
     */
    private function require_editable(stdClass $current, stdClass $changes, array $fieldnames): void {
        if (isguestuser($current)) {
            throw new access_denied_exception('guestnoeditprofileother');
        }
        if (is_mnet_remote_user($current)) {
            throw new access_denied_exception('cannoteditremoteuser');
        }
        // Only administrators may edit other administrators.
        if ((int) $current->id !== $this->currentuser->get_id() && is_siteadmin($current) && !is_siteadmin()) {
            throw new access_denied_exception('useradmineditadmin');
        }

        $changed = array_keys(array_filter(
            (array) $changes,
            fn ($value, string $property): bool => !property_exists($current, $property)
                || (string) $value !== (string) $current->{$property},
            ARRAY_FILTER_USE_BOTH,
        ));

        $refused = [];
        // As on the administration form, only a plugin which keeps its accounts in Moodle allows a new username.
        if (in_array('username', $changed) && !$this->authentication->get_plugin($changes->auth ?? $current->auth)->is_internal()) {
            $refused[] = 'username';
        }
        // As on the administration page (admin/user.php), an account can be confirmed, but never unconfirmed.
        if (in_array('confirmed', $changed)) {
            $auth = $this->authentication->get_plugin($changes->auth ?? $current->auth);
            if (empty($changes->confirmed) || !$auth->can_confirm()) {
                $refused[] = 'confirmed';
            }
        }

        // The administration form (user/editadvanced.php) may change anything, including locked fields.
        if (!$this->currentuser->has_capability('moodle/user:update', system::instance())) {
            // Otherwise the profile form (user/edit.php) rules apply.
            if ((int) $current->id === $this->currentuser->get_id()) {
                $this->currentuser->require_capability('moodle/user:editownprofile', system::instance());
            } else {
                $this->currentuser->require_capability('moodle/user:editprofile', user::instance($current->id));
            }

            $auth = $this->authentication->get_plugin($current->auth);
            foreach ($changed as $property) {
                $lock = $auth->config->{"field_lock_{$property}"} ?? null;
                $locked = $lock === 'locked' || ($lock === 'unlockedifempty' && (string) $current->{$property} !== '');
                if ($locked || in_array($property, self::ADMINISTRATIVE)) {
                    $refused[] = $property;
                }
            }
        }

        if ($refused) {
            $names = array_map(
                fn (string $property): string => str_replace('/', '.', $fieldnames[$property] ?? $property),
                $refused,
            );
            throw new access_denied_exception('cannoteditfields', 'error', '', implode(', ', array_unique($names)));
        }
    }

    /**
     * Ensure every new value may be saved.
     *
     * @param stdClass $changes
     * @param string[] $fieldnames
     * @throws unprocessable_entity_exception
     */
    private function validate(stdClass $changes, array $fieldnames): void {
        // The same plugins as user_creator: mnet users need a remote host, and webservice users are not managed here.
        $auths = array_diff_key(\core_component::get_plugin_list('auth'), ['mnet' => true, 'webservice' => true]);
        $columns = $this->db->get_columns('user');

        $errors = [];
        foreach ((array) $changes as $property => $value) {
            // A null timezone follows the server, and anything which is not a column is not saved.
            if ($value === null || !isset($columns[$property])) {
                continue;
            }

            $valid = match ($property) {
                'auth' => array_key_exists($value, $auths),
                'descriptionformat' => array_key_exists($value, format_text_menu()),
                // The same choices as the email preference forms: 0 for plain text, 1 for HTML.
                'mailformat' => in_array($value, [0, 1], true),
                'maildisplay' => in_array($value, [
                    \core_user::MAILDISPLAY_HIDE,
                    \core_user::MAILDISPLAY_EVERYONE,
                    \core_user::MAILDISPLAY_COURSE_MEMBERS_ONLY,
                ], true),
                // The server default is chosen with null, so 99 is not an accepted name.
                'timezone' => array_key_exists($value, \core_date::get_list_of_timezones()),
                default => !in_array($property, self::NONBLANK, true) || trim($value) !== '',
            };
            $valid = $valid && \core\user::validate([$property => $value]) === true;
            $maxlength = $columns[$property]->max_length;
            if ($valid && is_string($value) && $maxlength > 0) {
                $valid = \core_text::strlen($value) <= $maxlength;
            }

            if (!$valid) {
                $name = $fieldnames[$property] ?? $property;
                $errors[] = field_errors_exception::error(
                    'invalidvalue',
                    get_string('invalidvalue', 'error', str_replace('/', '.', $name)),
                    ...explode('/', $name),
                );
            }
        }

        if ($errors) {
            throw new unprocessable_entity_exception($errors);
        }
    }

    /**
     * Ensure a new username, or a new email address where the site requires it, is not used by another account.
     *
     * @param stdClass $current The user's current record
     * @param stdClass $changes
     * @param string[] $fieldnames
     * @throws conflict_exception
     */
    private function check_conflicts(stdClass $current, stdClass $changes, array $fieldnames): void {
        global $CFG;

        $params = ['mnethostid' => $current->mnethostid, 'id' => $current->id];
        $errors = [];
        if (isset($changes->username)) {
            $select = 'username = :username AND mnethostid = :mnethostid AND id <> :id';
            if ($this->db->record_exists_select('user', $select, $params + ['username' => $changes->username])) {
                $name = $fieldnames['username'] ?? 'username';
                $errors[] = field_errors_exception::error('usernameexists', get_string('usernameexists'), $name);
            }
        }

        if (isset($changes->email) && empty($CFG->allowaccountssameemail)) {
            $select = $this->db->sql_equal('email', ':email', false) . ' AND mnethostid = :mnethostid AND id <> :id';
            if ($this->db->record_exists_select('user', $select, $params + ['email' => $changes->email])) {
                $name = $fieldnames['email'] ?? 'email';
                $errors[] = field_errors_exception::error('emailexists', get_string('emailexists'), $name);
            }
        }

        if ($errors) {
            throw new conflict_exception($errors);
        }
    }

    /**
     * Save the changes, and confirm the account if asked to, all or nothing.
     *
     * @param stdClass $current The user's current record
     * @param stdClass $changes
     */
    private function save(stdClass $current, stdClass $changes): void {
        $confirm = !empty($changes->confirmed) && !$current->confirmed;
        if ($confirm) {
            // Confirmation goes through the authentication plugin, as on the administration page (admin/user.php).
            unset($changes->confirmed);
        }
        if (property_exists($changes, 'timezone') && $changes->timezone === null) {
            $changes->timezone = '99';
        }
        $changes->id = $current->id;

        $transaction = $this->db->start_delegated_transaction();
        try {
            \core\user::update_user($changes, false);
            if ($confirm) {
                $username = $changes->username ?? $current->username;
                $result = $this->authentication->get_plugin($changes->auth ?? $current->auth)
                    ->user_confirm($username, $current->secret);
                if ($result !== AUTH_CONFIRM_OK && $result !== AUTH_CONFIRM_ALREADY) {
                    throw new \core\exception\moodle_exception('usernotconfirmed', '', '', $username);
                }
            }
            $transaction->allow_commit();
        } catch (\Throwable $e) {
            $transaction->rollback($e);
        }
    }
}
