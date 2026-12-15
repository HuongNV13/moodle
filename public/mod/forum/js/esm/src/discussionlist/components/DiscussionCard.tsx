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
 * A single discussion in the forum discussion list.
 *
 * @module     mod_forum/discussionlist/components/DiscussionCard
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {useId} from 'react';
import type {DiscussionSummary} from '../types';
import {Card} from '@moodle/lms/mod_forum/local/mds/Card';
import DiscussionBadges, {isTimedHidden} from '@moodle/lms/mod_forum/discussionlist/components/DiscussionBadges';
import DiscussionUnread from '@moodle/lms/mod_forum/discussionlist/components/DiscussionUnread';

export type DiscussionCardProps = {
    /** The discussion summary from the discussion list route. */
    summary: DiscussionSummary;
    /** Whether the user tracks read posts in this forum: forum.userstate.tracked === 1. */
    tracked: boolean;
};

/**
 * Render a discussion as an article labelled by its title link.
 *
 * The title link names the article. The unread count is a separate link, so
 * each control of the card stays reachable by keyboard on its own.
 *
 * A timed discussion that students cannot see now is dimmed.
 *
 * @param props What the card shows.
 * @param props.summary One item of the summaries returned by the discussion list route.
 * @param props.tracked Whether the user tracks read posts in this forum.
 * @returns An article holding the card, named by the title link.
 */
export default function DiscussionCard({summary, tracked}: DiscussionCardProps) {
    const titleId = useId();
    const {discussion} = summary;
    const classes = ['mod_forum-discussioncard'];
    if (isTimedHidden(discussion)) {
        classes.push('mod_forum-discussioncard-timedhidden');
    }

    // The article wraps the card, so the semantics stay here when the MDS Card replaces the local one.
    return (
        <article className={classes.join(' ')} aria-labelledby={titleId}>
            <Card>
                <DiscussionBadges discussion={discussion} />
                <h2 className='mod_forum-discussioncard-title'>
                    {/* The name comes from format_string() and is already escaped HTML. */}
                    <a id={titleId} href={discussion.urls.view} dangerouslySetInnerHTML={{__html: discussion.name}} />
                </h2>
                <div className='mod_forum-discussioncard-footer'>
                    <DiscussionUnread
                        unread={summary.unread}
                        tracked={tracked}
                        href={discussion.urls.viewfirstunread ?? discussion.urls.view}
                    />
                </div>
            </Card>
        </article>
    );
}
