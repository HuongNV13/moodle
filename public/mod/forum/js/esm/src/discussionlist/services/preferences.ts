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
 * Discussion list preference services.
 *
 * @module     mod_forum/discussionlist/services/preferences
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {DiscussionSortOrder, SortDirection} from '../types';
import {withPending} from './pending';
import {fetchOne} from '@moodle/lms/core/ajax';

/** The discussion_list::SORTORDER_* value of each route sort order and direction. */
const SORT_PREFERENCES: Record<DiscussionSortOrder, Record<SortDirection, number>> = {
    lastpost: {desc: 1, asc: 2},
    created: {desc: 3, asc: 4},
    replies: {desc: 5, asc: 6},
    discussion: {desc: 7, asc: 8},
    starter: {desc: 9, asc: 10},
    group: {desc: 11, asc: 12},
};

/**
 * Save the discussion list sort preference.
 *
 * The returned promise resolves when the server accepts the request, not when the value is saved as sent:
 * core_user_update_user_preferences always returns null, silently skips a preference the user cannot edit
 * and silently replaces an invalid value with the default.
 *
 * @param sortOrder What to sort the discussions by.
 * @param sortDirection Whether to sort ascending or descending.
 * @returns A promise that resolves when the server has accepted the preference.
 */
export const saveSortPreference = async (
    sortOrder: DiscussionSortOrder,
    sortDirection: SortDirection,
): Promise<void> => withPending(
    'mod_forum/discussionlist/services/preferences:saveSortPreference',
    async () => {
        await fetchOne<null>({
            methodname: 'core_user_update_user_preferences',
            args: {
                preferences: [{
                    type: 'forum_discussionlistsortorder',
                    value: String(SORT_PREFERENCES[sortOrder][sortDirection]),
                }],
            },
        });
    },
);
