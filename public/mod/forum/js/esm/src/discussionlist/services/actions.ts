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
 * Discussion list action services.
 *
 * The web services behind these actions do not export a full discussion: only the fields named in each
 * response type are reliable, so a consumer should merge just those fields into its row state.
 *
 * @module     mod_forum/discussionlist/services/actions
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {LockDiscussionResponse, MarkDiscussionReadResponse, SummaryDiscussion} from '../types';
import {withPending} from './pending';
import {fetchOne} from '@moodle/lms/core/ajax';
import Fetch from '@moodle/lms/core/fetch';

/**
 * The reliable part of the response of mod_forum_set_subscription_state.
 *
 * The rest of the exported discussion has no favourite state and no group.
 */
export type SubscriptionStateResponse = Pick<SummaryDiscussion, 'id'> & {
    userstate: Pick<SummaryDiscussion['userstate'], 'subscribed'>;
};

/**
 * The reliable part of the response of mod_forum_toggle_favourite_state.
 *
 * The rest of the exported discussion has no group.
 */
export type FavouriteStateResponse = Pick<SummaryDiscussion, 'id'> & {
    userstate: Pick<SummaryDiscussion['userstate'], 'favourited'>;
};

/**
 * The reliable part of the response of mod_forum_set_pin_state.
 *
 * The rest of the exported discussion has no favourite state and no group.
 */
export type PinStateResponse = Pick<SummaryDiscussion, 'id' | 'pinned'>;

/**
 * Set the subscription state for a discussion.
 *
 * @param forumId Forum containing the discussion.
 * @param discussionId Discussion to update.
 * @param targetState Whether the discussion should be subscribed.
 * @returns The updated subscription state.
 */
export const setDiscussionSubscriptionState = async (
    forumId: number,
    discussionId: number,
    targetState: boolean,
): Promise<SubscriptionStateResponse> => withPending(
    'mod_forum/discussionlist/services/actions:setDiscussionSubscriptionState',
    async () => fetchOne<SubscriptionStateResponse>({
        methodname: 'mod_forum_set_subscription_state',
        args: {
            forumid: forumId,
            discussionid: discussionId,
            targetstate: targetState,
        },
    }),
);

/**
 * Set the favourite state for a discussion.
 *
 * @param discussionId Discussion to update.
 * @param targetState Whether the discussion should be favourited.
 * @returns The updated favourite state.
 */
export const setFavouriteDiscussionState = async (
    discussionId: number,
    targetState: boolean,
): Promise<FavouriteStateResponse> => withPending(
    'mod_forum/discussionlist/services/actions:setFavouriteDiscussionState',
    async () => fetchOne<FavouriteStateResponse>({
        methodname: 'mod_forum_toggle_favourite_state',
        args: {
            discussionid: discussionId,
            targetstate: targetState,
        },
    }),
);

/**
 * Set the pin state for a discussion.
 *
 * @param discussionId Discussion to update.
 * @param targetState Whether the discussion should be pinned.
 * @returns The updated pin state.
 */
export const setPinDiscussionState = async (
    discussionId: number,
    targetState: boolean,
): Promise<PinStateResponse> => withPending(
    'mod_forum/discussionlist/services/actions:setPinDiscussionState',
    async () => fetchOne<PinStateResponse>({
        methodname: 'mod_forum_set_pin_state',
        args: {
            discussionid: discussionId,
            // The service declares targetstate as PARAM_INT, which rejects a JSON false.
            targetstate: targetState ? 1 : 0,
        },
    }),
);

/**
 * Set the lock state for a discussion.
 *
 * The server inverts the supplied state: a non-zero timestamp unlocks the discussion,
 * while zero locks it.
 *
 * @param forumId Forum containing the discussion.
 * @param discussionId Discussion to update.
 * @param currentLockTime Current lock timestamp to pass as the target state.
 * @returns The updated lock state.
 */
export const setDiscussionLockState = async (
    forumId: number,
    discussionId: number,
    currentLockTime: number,
): Promise<LockDiscussionResponse> => withPending(
    'mod_forum/discussionlist/services/actions:setDiscussionLockState',
    async () => fetchOne<LockDiscussionResponse>({
        methodname: 'mod_forum_set_lock_state',
        args: {
            forumid: forumId,
            discussionid: discussionId,
            targetstate: currentLockTime,
        },
    }),
);

/**
 * Mark every unread post in a discussion as read for the current user.
 *
 * Works in both automatic and manual read-tracking modes. The server rejects the request
 * when the user does not track the forum.
 *
 * @param discussionId Discussion to mark as read.
 * @returns The read state of the discussion.
 * @throws {Response} When the request fails.
 */
export const markDiscussionRead = async (discussionId: number): Promise<MarkDiscussionReadResponse> => withPending(
    'mod_forum/discussionlist/services/actions:markDiscussionRead',
    async () => {
        const response = await Fetch.performPatch('mod_forum', `/discussions/${discussionId}`, {
            body: {read: true},
        });
        return await response.json() as MarkDiscussionReadResponse;
    },
);
