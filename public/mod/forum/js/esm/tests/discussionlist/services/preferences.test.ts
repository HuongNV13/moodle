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
 * Tests for mod_forum/discussionlist/services/preferences.
 *
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {saveSortPreference} from '../../../src/discussionlist/services/preferences';
import type {DiscussionSortOrder, SortDirection} from '../../../src/discussionlist/types';

const PENDING_KEY = 'mod_forum/discussionlist/services/preferences:saveSortPreference';

const mockFetchOne = jest.fn<Promise<unknown>, [unknown]>();

jest.mock('@moodle/lms/core/ajax', () => ({
    fetchOne: (request: unknown) => mockFetchOne(request),
}));

describe('discussion list preference services', () => {
    beforeEach(() => {
        mockFetchOne.mockReset();
    });

    it.each<[DiscussionSortOrder, SortDirection, string]>([
        ['lastpost', 'desc', '1'],
        ['lastpost', 'asc', '2'],
        ['created', 'desc', '3'],
        ['created', 'asc', '4'],
        ['replies', 'desc', '5'],
        ['replies', 'asc', '6'],
        ['discussion', 'desc', '7'],
        ['discussion', 'asc', '8'],
        ['starter', 'desc', '9'],
        ['starter', 'asc', '10'],
        ['group', 'desc', '11'],
        ['group', 'asc', '12'],
    ])('saves %s %s as discussion_list sort order %s', async (sortOrder, sortDirection, value) => {
        mockFetchOne.mockResolvedValue(null);

        await expect(saveSortPreference(sortOrder, sortDirection)).resolves.toBeUndefined();
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'core_user_update_user_preferences',
            args: {
                preferences: [{
                    type: 'forum_discussionlistsortorder',
                    value,
                }],
            },
        });
        expect(pendingStack).toEqual([PENDING_KEY]);
        expect(completeStack).toEqual([PENDING_KEY]);
    });

    it('completes pending when saving fails', async () => {
        const error = new Error('Network error');
        mockFetchOne.mockRejectedValue(error);

        await expect(saveSortPreference('lastpost', 'desc')).rejects.toBe(error);
        expect(pendingStack).toEqual([PENDING_KEY]);
        expect(completeStack).toEqual([PENDING_KEY]);
    });
});
