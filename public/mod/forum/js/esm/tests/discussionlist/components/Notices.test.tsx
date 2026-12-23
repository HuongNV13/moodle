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
 * Tests for mod_forum/discussionlist/components/Notices.
 *
 * @copyright  2026 Aya Saad <aya.saad@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen} from '@testing-library/react';
import Notices from '@moodle/lms/mod_forum/discussionlist/components/Notices';
import type {DiscussionListNotice} from '@moodle/lms/mod_forum/discussionlist/types';

// @moodlehq/design-system is ESM only, so Jest cannot resolve it from a CommonJS test bundle.
// Stand Alert in with markup exposing the props it receives. Like the MDS Alert, info is a status and warning is an alert.
jest.mock('@moodlehq/design-system', () => ({
    Alert: ({type, message, isDismissible, className}: {
        type: string;
        message: string;
        isDismissible?: boolean;
        className?: string;
    }) => (
        <div
            data-testid="ds-alert"
            data-type={type}
            data-dismissible={String(isDismissible ?? true)}
            className={className}
            role={type === 'warning' ? 'alert' : 'status'}
        >
            {message}
        </div>
    ),
}), {virtual: true});

describe('mod_forum/discussionlist/components/Notices', () => {
    it('renders nothing when there are no notices', () => {
        const {container} = render(<Notices notices={[]} />);
        expect(container).toBeEmptyDOMElement();
    });

    it('renders each notice with its text, type and role, in order', () => {
        const notices: DiscussionListNotice[] = [
            {type: 'warning', kind: 'cutoff', message: 'The cut-off date for posting to this forum is reached.'},
            {type: 'warning', kind: 'group', message: 'You are not able to create a discussion.'},
            {type: 'info', kind: 'throttling', message: 'This forum has a limit to the number of posts you can make.'},
            {type: 'info', kind: 'qanda', message: 'This is a question and answer forum.'},
            {type: 'info', kind: 'eachuser', message: 'Each person may post exactly one new discussion topic.'},
        ];
        const {container} = render(<Notices notices={notices} />);

        const alerts = screen.getAllByTestId('ds-alert');
        expect(alerts.map(alert => alert.textContent)).toEqual(notices.map(notice => notice.message));
        expect(alerts.map(alert => alert.dataset.type)).toEqual(['warning', 'warning', 'info', 'info', 'info']);
        notices.forEach((notice, index) => {
            expect(alerts[index]).toHaveClass(`mod_forum-discussionlist-notice-${notice.kind}`);
            expect(alerts[index].dataset.dismissible).toBe('false');
        });

        expect(screen.getAllByRole('status')).toHaveLength(3);
        expect(screen.getAllByRole('alert').map(alert => alert.textContent)).toEqual([
            'The cut-off date for posting to this forum is reached.',
            'You are not able to create a discussion.',
        ]);
        expect(container.querySelector('.mod_forum-discussionlist-notices')).toBeInTheDocument();
    });
});
