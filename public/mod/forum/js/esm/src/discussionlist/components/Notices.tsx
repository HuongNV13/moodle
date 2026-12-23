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
 * The notices shown above the forum discussion list.
 *
 * Renders the notices array of the discussion list route response (cut-off, throttling, group, Q&A and
 * each-user notices) with the MDS Alert component.
 *
 * @module     mod_forum/discussionlist/components/Notices
 * @copyright  2026 Aya Saad <aya.saad@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {Alert} from '@moodlehq/design-system';
import type {DiscussionListNotice} from '../types';

export type NoticesProps = {
    /** The notices to show, in display order. */
    notices: DiscussionListNotice[];
};

/**
 * Render the discussion list notices.
 *
 * The Alert type sets the accessible role: info notices are a status, warning notices are an alert.
 * These notices describe the state of the forum, so they cannot be dismissed.
 *
 * @param props Component props.
 * @returns The notices, or nothing when there are none.
 */
export default function Notices({notices}: NoticesProps) {
    if (notices.length === 0) {
        return null;
    }

    return (
        <div className='mod_forum-discussionlist-notices'>
            {notices.map(notice => (
                <Alert
                    key={notice.kind}
                    className={`mod_forum-discussionlist-notice-${notice.kind}`}
                    type={notice.type}
                    message={notice.message}
                    isDismissible={false}
                />
            ))}
        </div>
    );
}
