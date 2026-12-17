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

/**
 * Pending helper shared by the discussion list services.
 *
 * @module     mod_forum/discussionlist/services/pending
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import Pending from '@moodle/lms/core/pending';

/**
 * Run a request while tracking it with Pending.
 *
 * The pending key is always completed, including when the request fails, so Behat does not wait forever.
 *
 * @param pendingKey Pending key for the request.
 * @param request Request to execute.
 * @returns The request response.
 */
export const withPending = async <T>(pendingKey: string, request: () => Promise<T>): Promise<T> => {
    const pending = new Pending(pendingKey);

    try {
        return await request();
    } finally {
        pending.resolve();
    }
};
