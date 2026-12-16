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
 * Tests for mod_forum/discussionlist/services/actions.
 *
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {
    markDiscussionRead,
    setDiscussionLockState,
    setDiscussionSubscriptionState,
    setFavouriteDiscussionState,
    setPinDiscussionState,
} from '../../../src/discussionlist/services/actions';

const mockFetchOne = jest.fn<Promise<unknown>, [unknown]>();
const mockPerformPatch = jest.fn<Promise<unknown>, unknown[]>();

jest.mock('@moodle/lms/core/ajax', () => ({
    fetchOne: (request: unknown) => mockFetchOne(request),
}));

jest.mock('@moodle/lms/core/fetch', () => ({
    __esModule: true,
    'default': {
        performPatch: (...args: unknown[]) => mockPerformPatch(...args),
    },
}));

describe('discussion list action services', () => {
    beforeEach(() => {
        mockFetchOne.mockReset();
        mockPerformPatch.mockReset();
    });

    it('sets the discussion subscription state', async () => {
        const response = {id: 2};
        mockFetchOne.mockResolvedValue(response);

        await expect(setDiscussionSubscriptionState(1, 2, true)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_set_subscription_state',
            args: {
                forumid: 1,
                discussionid: 2,
                targetstate: true,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionSubscriptionState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionSubscriptionState']);
    });

    it('sets the favourite state', async () => {
        const response = {id: 2};
        mockFetchOne.mockResolvedValue(response);

        await expect(setFavouriteDiscussionState(2, false)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_toggle_favourite_state',
            args: {
                discussionid: 2,
                targetstate: false,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setFavouriteDiscussionState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setFavouriteDiscussionState']);
    });

    it('sends 1 as the target state when pinning', async () => {
        const response = {id: 2, pinned: true};
        mockFetchOne.mockResolvedValue(response);

        await expect(setPinDiscussionState(2, true)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_set_pin_state',
            args: {
                discussionid: 2,
                targetstate: 1,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
    });

    it('sends 0 as the target state when unpinning', async () => {
        const response = {id: 2, pinned: false};
        mockFetchOne.mockResolvedValue(response);

        await expect(setPinDiscussionState(2, false)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_set_pin_state',
            args: {
                discussionid: 2,
                targetstate: 0,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
    });

    it('passes the current lock time as the target state when unlocking', async () => {
        const response = {id: 2, locked: false, times: {locked: 0}};
        mockFetchOne.mockResolvedValue(response);

        await expect(setDiscussionLockState(1, 2, 1234)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_set_lock_state',
            args: {
                forumid: 1,
                discussionid: 2,
                targetstate: 1234,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionLockState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionLockState']);
    });

    it('passes zero as the target state when locking', async () => {
        const response = {id: 2, locked: true, times: {locked: 5678}};
        mockFetchOne.mockResolvedValue(response);

        await expect(setDiscussionLockState(1, 2, 0)).resolves.toEqual(response);
        expect(mockFetchOne).toHaveBeenCalledWith({
            methodname: 'mod_forum_set_lock_state',
            args: {
                forumid: 1,
                discussionid: 2,
                targetstate: 0,
            },
        });
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionLockState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setDiscussionLockState']);
    });

    it('marks a discussion as read through the discussions route', async () => {
        const response = {discussionId: 5, read: true};
        mockPerformPatch.mockResolvedValue({json: async () => response});

        await expect(markDiscussionRead(5)).resolves.toEqual(response);
        expect(mockPerformPatch).toHaveBeenCalledWith('mod_forum', '/discussions/5', {body: {read: true}});
        expect(mockFetchOne).not.toHaveBeenCalled();
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:markDiscussionRead']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:markDiscussionRead']);
    });

    it('completes pending when marking a discussion as read fails', async () => {
        const failure = new Error('Forbidden');
        mockPerformPatch.mockRejectedValue(failure);

        await expect(markDiscussionRead(5)).rejects.toBe(failure);
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:markDiscussionRead']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:markDiscussionRead']);
    });

    it('completes pending when a web service call fails', async () => {
        const error = new Error('Network error');
        mockFetchOne.mockRejectedValue(error);

        await expect(setPinDiscussionState(2, false)).rejects.toBe(error);
        expect(pendingStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
        expect(completeStack).toEqual(['mod_forum/discussionlist/services/actions:setPinDiscussionState']);
    });
});
