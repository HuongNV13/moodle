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
 * The status badges of a discussion card: Pinned, Locked and Timed.
 *
 * @module     mod_forum/discussionlist/components/DiscussionBadges
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useState} from 'react';
import {Badge} from '@moodlehq/design-system';
import type {SummaryDiscussion} from '../types';
import {requireAsync} from '@moodle/lms/core/amd';
import Pending from '@moodle/lms/core/pending';
import {getString} from '@moodle/lms/core/stringUtils';

/** Where a timed discussion is in its display period, named after the string that describes it. */
export type TimedState = 'visibleuntil' | 'hiddenuntil' | 'hiddensince';

/** The part of core/user_date used here. */
type UserDateModule = {
    get(requests: Array<{timestamp: number; format: string}>): Promise<string[]>;
};

/** The part of core/notification used here. */
type NotificationModule = {
    exception(error: unknown): void;
};

/** A date waiting to be formatted with the others asked for at the same time. */
type DateRequest = {
    timestamp: number;
    resolve: (date: string) => void;
    reject: (error: unknown) => void;
};

let dateQueue: DateRequest[] = [];

/**
 * Format the queued dates on the server in one request, and report a failure once.
 */
const formatQueuedDates = () => {
    const batch = dateQueue;
    dateQueue = [];
    void Promise.all([
        requireAsync<UserDateModule>('core/user_date'),
        getString('strftimedateshort', 'langconfig'),
    ]).then(async ([userDate, format]) => userDate.get(batch.map(({timestamp}) => ({timestamp, format}))))
        .then(dates => {
            for (const [index, {resolve}] of batch.entries()) {
                resolve(dates[index]);
            }

            return undefined;
        })
        .catch((error: unknown) => {
            for (const {reject} of batch) {
                reject(error);
            }

            void requireAsync<NotificationModule>('core/notification').then(notification => {
                notification.exception(error);

                return undefined;
            });
        });
};

/**
 * Format a date in the user's language and timezone.
 *
 * The cards of a list mount together, so the dates they ask for in the same task
 * are sent to the server in one request instead of one request each.
 *
 * @param timestamp The date to format, in seconds.
 * @returns The formatted date.
 */
export const formatDate = async (timestamp: number): Promise<string> => new Promise((resolve, reject) => {
    if (dateQueue.length === 0) {
        setTimeout(formatQueuedDates, 0);
    }

    dateQueue.push({timestamp, resolve, reject});
});

export type DiscussionBadgesProps = {
    /** The discussion of one discussion list summary. */
    discussion: SummaryDiscussion;
};

/**
 * Work out where a timed discussion is in its display period.
 *
 * The server only sends the timed state to users who can always see timed discussions,
 * and decides whether the discussion is visible. The times only tell a hidden discussion
 * that has not started from one that has ended. A visible discussion with no end date
 * stays visible, so it has no Timed badge.
 *
 * @param discussion The discussion of a summary.
 * @param now The current time, in seconds.
 * @returns The state, or null when there is no Timed badge to show.
 */
export function getTimedState({timed, times}: SummaryDiscussion, now = Date.now() / 1000): TimedState | null {
    if (timed.istimed !== true) {
        return null;
    }

    if (timed.visible === false) {
        // Hidden with only one date set can mean one thing, so the clock of the browser,
        // which may differ from the server one, is only asked when both dates are set.
        if (times.end === 0) {
            return 'hiddenuntil';
        }

        if (times.start === 0) {
            return 'hiddensince';
        }

        // The server hides it only before the start or after the end, so compare with the
        // midpoint: a browser clock a little off near either date still picks the right side.
        return now < (times.start + times.end) / 2 ? 'hiddenuntil' : 'hiddensince';
    }

    return times.end > 0 ? 'visibleuntil' : null;
}

/**
 * Whether the card of this discussion is dimmed: a timed discussion that students cannot see now.
 *
 * @param discussion The discussion of a summary.
 * @returns True when the discussion is timed and hidden.
 */
export const isTimedHidden = ({timed}: SummaryDiscussion): boolean =>
    timed.istimed === true && timed.visible === false;

/** The badge colour of each timed state. */
const timedVariants = {
    visibleuntil: 'success',
    hiddenuntil: 'warning',
    hiddensince: 'secondary',
} as const;

/**
 * Get the date a timed state is about: the end for "until" a visible discussion and "since" a hidden one.
 *
 * @param state Which part of the display period the discussion is in.
 * @param times The discussion times.
 * @param times.start When the discussion starts to display.
 * @param times.end When the discussion stops to display.
 * @returns The timestamp to show.
 */
const getTimedTimestamp = (state: TimedState, {start, end}: SummaryDiscussion['times']): number =>
    state === 'visibleuntil' || state === 'hiddensince' ? end : start;

/**
 * Render the Pinned, Locked and Timed badges of a discussion.
 *
 * Each badge shows only when its flag is set. When none is set nothing is rendered,
 * so the card has no empty badge row.
 *
 * @param props What the badges show.
 * @param props.discussion The discussion of one summary.
 * @returns The badge row, or null.
 */
export default function DiscussionBadges({discussion}: DiscussionBadgesProps) {
    const [labels, setLabels] = useState<{pinned: string; locked: string} | null>(null);
    const [timed, setTimed] = useState<{key: string; label: string} | null>(null);

    const {pinned, locked} = discussion;
    const timedState = getTimedState(discussion);
    const timedTimestamp = timedState === null ? 0 : getTimedTimestamp(timedState, discussion.times);
    const dimmed = isTimedHidden(discussion);
    // Labels of an earlier state or date stay until the new one resolves, so check they match.
    const timedKey = `${timedState}:${timedTimestamp}`;
    const timedLabel = timed?.key === timedKey ? timed.label : null;

    const needsLabels = pinned || locked;
    useEffect(() => {
        if (!needsLabels) {
            return undefined;
        }

        let cancelled = false;
        void Promise.all([
            getString('discussionpinned', 'mod_forum'),
            getString('locked', 'mod_forum'),
        ]).then(([pinnedLabel, lockedLabel]) => {
            if (!cancelled) {
                setLabels({pinned: pinnedLabel, locked: lockedLabel});
            }

            return undefined;
        });

        return () => {
            cancelled = true;
        };
    }, [needsLabels]);

    useEffect(() => {
        if (timedState === null) {
            return undefined;
        }

        let cancelled = false;
        const pending = new Pending('mod_forum/discussionlist/components/DiscussionBadges:timed');
        void formatDate(timedTimestamp)
            .then(async date => getString(`timed${timedState}`, 'mod_forum', date))
            .catch(async () => getString('timed', 'mod_forum'))
            .then(label => {
                if (!cancelled) {
                    setTimed({key: `${timedState}:${timedTimestamp}`, label});
                }

                return undefined;
            })
            .finally(() => {
                pending.resolve();
            });

        return () => {
            cancelled = true;
        };
    }, [timedState, timedTimestamp]);

    const hasLabels = labels !== null && (pinned || locked);
    if (!hasLabels && (timedState === null || timedLabel === null)) {
        return null;
    }

    return (
        <div className='mod_forum-discussionbadges'>
            {pinned && labels !== null && (
                <Badge
                    label={labels.pinned}
                    variant={dimmed ? 'secondary' : 'info'}
                    subtle
                    pill
                    startIcon={<i className='fa-solid fa-thumbtack' aria-hidden='true' />}
                />
            )}
            {locked && labels !== null && (
                <Badge
                    label={labels.locked}
                    variant={dimmed ? 'secondary' : 'danger'}
                    subtle
                    pill
                    startIcon={<i className='fa-solid fa-lock' aria-hidden='true' />}
                />
            )}
            {timedState !== null && timedLabel !== null && (
                <Badge
                    label={timedLabel}
                    variant={timedVariants[timedState]}
                    subtle
                    pill
                    startIcon={<i className='fa-solid fa-eye' aria-hidden='true' />}
                />
            )}
        </div>
    );
}
