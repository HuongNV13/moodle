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
 * Jest tests for the DiscussionUnread component.
 *
 * @module     mod_forum/tests/discussionlist/components/DiscussionUnread
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen, waitFor} from '@testing-library/react';
import * as stringUtils from '@moodle/lms/core/stringUtils';
import DiscussionUnread from '../../../src/discussionlist/components/DiscussionUnread';

// @moodlehq/design-system is ESM only, so Jest cannot resolve it from a CommonJS test bundle.
// Stand Tag in with the link it renders in link mode, passing other attributes to the anchor.
jest.mock('@moodlehq/design-system', () => ({
    Tag: ({content, type, ...props}: {content: string; type: string; href: string}) => (
        <a data-type={type} {...props}>{content}</a>
    ),
}), {virtual: true});

const href = 'https://example.test/mod/forum/discuss.php?d=5#unread';

describe('DiscussionUnread', () => {
    beforeEach(() => {
        jest.spyOn(stringUtils, 'getString');
        (globalThis as any).mockString('unreadcount', 'mod_forum', '38 unread');
        (globalThis as any).mockString('unreadpostsnumber', 'mod_forum', '38 unread posts');
        (globalThis as any).mockString('unreadpostsone', 'mod_forum', '1 unread post');
    });

    it('links the count to the first unread post and names it for assistive technology', async() => {
        render(<DiscussionUnread unread={38} tracked href={href} />);

        const link = await screen.findByRole('link', {name: '38 unread posts'});
        expect(link).toHaveTextContent('38 unread');
        expect(link).toHaveAttribute('href', href);
        expect(link).toHaveAttribute('data-type', 'link');
        expect(stringUtils.getString).toHaveBeenCalledWith('unreadcount', 'mod_forum', 38);
        expect(stringUtils.getString).toHaveBeenCalledWith('unreadpostsnumber', 'mod_forum', 38);
    });

    it('uses the singular name for one unread post', async() => {
        render(<DiscussionUnread unread={1} tracked href={href} />);

        expect(await screen.findByRole('link', {name: '1 unread post'})).toBeInTheDocument();
        expect(stringUtils.getString).not.toHaveBeenCalledWith('unreadpostsnumber', 'mod_forum', 1);
    });

    it('renders nothing when every post is read', async() => {
        const {container} = render(<DiscussionUnread unread={0} tracked href={href} />);

        await waitFor(() => expect(container).toBeEmptyDOMElement());
        expect(stringUtils.getString).not.toHaveBeenCalled();
    });

    it('renders nothing when read tracking is off', async() => {
        const {container} = render(<DiscussionUnread unread={38} tracked={false} href={href} />);

        await waitFor(() => expect(container).toBeEmptyDOMElement());
        expect(stringUtils.getString).not.toHaveBeenCalled();
    });

    it('goes away when the discussion is marked as read', async() => {
        const {rerender} = render(<DiscussionUnread unread={38} tracked href={href} />);
        await screen.findByRole('link');

        rerender(<DiscussionUnread unread={0} tracked href={href} />);

        expect(screen.queryByRole('link')).not.toBeInTheDocument();
    });

    it('does not show the old count while the new one loads', async() => {
        (globalThis as any).mockString('unreadpostsnumber', 'mod_forum', '38 unread posts');
        const {rerender} = render(<DiscussionUnread unread={38} tracked href={href} />);
        await screen.findByRole('link', {name: '38 unread posts'});

        rerender(<DiscussionUnread unread={5} tracked href={href} />);

        expect(screen.queryByRole('link')).not.toBeInTheDocument();
        await waitFor(() => expect(stringUtils.getString).toHaveBeenCalledWith('unreadpostsnumber', 'mod_forum', 5));
        expect(await screen.findByRole('link')).toBeInTheDocument();
    });
});
