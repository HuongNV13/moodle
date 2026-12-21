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
 * The unread post count of a discussion card, as a link to the first unread post.
 *
 * @module     mod_forum/discussionlist/components/DiscussionUnread
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useEffect, useState} from 'react';
import {Tag} from '@moodlehq/design-system';
import {getString} from '@moodle/lms/core/stringUtils';

export type DiscussionUnreadProps = {
    /** The number of unread posts in the discussion. */
    unread: number;
    /** Whether the user tracks read posts in this forum. */
    tracked: boolean;
    /** The link to the first unread post. */
    href: string;
};

/**
 * Render the unread post count as a link to the first unread post.
 *
 * Nothing is rendered when read tracking is off or every post is read.
 * The link reads as "38 unread posts", which starts with the visible "38 unread".
 *
 * @param props What the count shows.
 * @param props.unread The number of unread posts.
 * @param props.tracked Whether the user tracks read posts in this forum.
 * @param props.href The link to the first unread post.
 * @returns The unread link, or null.
 */
export default function DiscussionUnread({unread, tracked, href}: DiscussionUnreadProps) {
    const [labels, setLabels] = useState<{count: number; content: string; name: string} | null>(null);
    const show = tracked && unread > 0;

    useEffect(() => {
        if (!show) {
            return undefined;
        }

        let cancelled = false;
        void Promise.all([
            getString('unreadcount', 'mod_forum', unread),
            unread === 1 ? getString('unreadpostsone', 'mod_forum') : getString('unreadpostsnumber', 'mod_forum', unread),
        ]).then(([content, name]) => {
            if (!cancelled) {
                setLabels({count: unread, content, name});
            }

            return undefined;
        });

        return () => {
            cancelled = true;
        };
    }, [show, unread]);

    // Labels of an earlier count stay until the new ones resolve, so check they match.
    if (!show || labels?.count !== unread) {
        return null;
    }

    return <Tag type='link' href={href} content={labels.content} aria-label={labels.name} />;
}
