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
 * Jest tests for the DiscussionCard component.
 *
 * @module     mod_forum/tests/discussionlist/components/DiscussionCard
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen, waitFor} from '@testing-library/react';
import DiscussionCard from '../../../src/discussionlist/components/DiscussionCard';
import type {DiscussionSummary, SummaryDiscussion} from '../../../src/discussionlist/types';

// @moodlehq/design-system is ESM only, so Jest cannot resolve it from a CommonJS test bundle.
// Stand Badge and Tag in with the markup they render.
jest.mock('@moodlehq/design-system', () => ({
    Badge: ({label, variant}: {label: string; variant: string}) => (
        <span data-testid='ds-badge' data-variant={variant}>{label}</span>
    ),
    Tag: ({content, type, ...props}: {content: string; type: string; href: string}) => <a {...props}>{content}</a>,
}), {virtual: true});

/**
 * Build a summary with only the fields the card reads.
 *
 * @param name The discussion name, as escaped HTML from the server.
 * @param discussion Discussion fields to change.
 * @param unread The number of unread posts.
 * @returns The summary.
 */
const makeSummary = (name: string, discussion: Partial<SummaryDiscussion> = {}, unread = 0): DiscussionSummary => ({
    id: 5,
    unread,
    discussion: {
        id: 5,
        name,
        pinned: false,
        locked: false,
        timed: {istimed: false, visible: true},
        times: {modified: 0, start: 0, end: 0, locked: 0},
        urls: {
            view: 'https://example.test/mod/forum/discuss.php?d=5',
            viewfirstunread: 'https://example.test/mod/forum/discuss.php?d=5#unread',
        },
        ...discussion,
    },
}) as DiscussionSummary;

const timedHidden = {
    timed: {istimed: true, visible: false},
    times: {modified: 0, start: 0, end: 1, locked: 0},
};

describe('DiscussionCard', () => {
    beforeEach(() => {
        (globalThis as any).mockString('discussionpinned', 'mod_forum', 'Pinned');
        (globalThis as any).mockString('locked', 'mod_forum', 'Locked');
        (globalThis as any).mockString('strftimedateshort', 'langconfig', '%d %B');
        (globalThis as any).mockString('timedhiddensince', 'mod_forum', 'Hidden since 1 January');
        (globalThis as any).mockString('timedhiddenuntil', 'mod_forum', 'Hidden until 1 January');
        (globalThis as any).mockString('unreadcount', 'mod_forum', '38 unread');
        (globalThis as any).mockString('unreadpostsnumber', 'mod_forum', '38 unread posts');
        (globalThis as any).mockAmdModule('core/user_date', {get: jest.fn().mockResolvedValue(['1 January'])});
    });

    it('renders an article named by its title link', () => {
        render(<DiscussionCard summary={makeSummary('Exam format')} tracked />);

        const article = screen.getByRole('article', {name: 'Exam format'});
        expect(article).toHaveClass('mod_forum-discussioncard');

        const link = screen.getByRole('link', {name: 'Exam format'});
        expect(article).toContainElement(link);
        expect(link).toHaveAttribute('href', 'https://example.test/mod/forum/discuss.php?d=5');
        expect(article).toHaveAttribute('aria-labelledby', link.id);
    });

    it('puts the title link in a heading', () => {
        render(<DiscussionCard summary={makeSummary('Exam format')} tracked />);

        const heading = screen.getByRole('heading', {level: 2, name: 'Exam format'});
        expect(heading).toContainElement(screen.getByRole('link'));
    });

    it('renders the title link as the only link of the card', () => {
        render(<DiscussionCard summary={makeSummary('Exam format')} tracked />);

        expect(screen.getAllByRole('link')).toHaveLength(1);
    });

    it('does not escape the already escaped name a second time', () => {
        render(<DiscussionCard summary={makeSummary('Q&amp;A session')} tracked />);

        expect(screen.getByRole('article', {name: 'Q&A session'})).toBeInTheDocument();
        expect(screen.getByRole('link')).toHaveTextContent(/^Q&A session$/);
    });

    it('gives each card its own title id', () => {
        render(
            <>
                <DiscussionCard summary={makeSummary('First')} tracked />
                <DiscussionCard summary={makeSummary('Second')} tracked />
            </>
        );

        const [first, second] = screen.getAllByRole('link');
        expect(first.id).not.toBe(second.id);
        expect(screen.getByRole('article', {name: 'First'})).toBeInTheDocument();
        expect(screen.getByRole('article', {name: 'Second'})).toBeInTheDocument();
    });

    it('dims a timed discussion that is hidden now, and shows its Timed badge', async() => {
        render(<DiscussionCard summary={makeSummary('Exam format', timedHidden)} tracked />);

        expect(screen.getByRole('article')).toHaveClass('mod_forum-discussioncard-timedhidden');
        expect(await screen.findByText('Hidden since 1 January')).toBeInTheDocument();
    });

    it('dims a timed discussion that has not started yet', async() => {
        const notStarted = {
            timed: {istimed: true, visible: false},
            times: {modified: 0, start: Date.now() / 1000 + 86400, end: 0, locked: 0},
        };
        render(<DiscussionCard summary={makeSummary('Exam format', notStarted)} tracked />);

        expect(screen.getByRole('article')).toHaveClass('mod_forum-discussioncard-timedhidden');
        expect(await screen.findByText('Hidden until 1 January')).toBeInTheDocument();
    });

    it.each([
        ['a timed discussion that is visible', {timed: {istimed: true, visible: true}}],
        ['a discussion that is not timed', {timed: {istimed: false, visible: true}}],
        ['a discussion whose timed state the user cannot see', {timed: {istimed: null, visible: null}}],
    ])('does not dim %s', (_, discussion) => {
        render(<DiscussionCard summary={makeSummary('Exam format', discussion)} tracked />);

        expect(screen.getByRole('article')).not.toHaveClass('mod_forum-discussioncard-timedhidden');
    });

    it('keeps the title as the name of the article when badges show', async() => {
        render(<DiscussionCard summary={makeSummary('Exam format', {pinned: true, locked: true})} tracked />);

        await screen.findByText('Locked');
        expect(screen.getByRole('article', {name: 'Exam format'})).toContainElement(screen.getByText('Pinned'));
    });

    it('links the unread count when read tracking is on', async() => {
        render(<DiscussionCard summary={makeSummary('Exam format', {}, 38)} tracked />);

        const link = await screen.findByRole('link', {name: '38 unread posts'});
        expect(link).toHaveAttribute('href', 'https://example.test/mod/forum/discuss.php?d=5#unread');
    });

    it('hides the unread count when read tracking is off', async() => {
        const summary = makeSummary('Exam format', {}, 38);
        const {rerender} = render(<DiscussionCard summary={summary} tracked />);
        // The count shows with tracking on, so its absence below comes from tracking, not from loading.
        await screen.findByRole('link', {name: '38 unread posts'});

        rerender(<DiscussionCard summary={summary} tracked={false} />);

        expect(screen.queryByRole('link', {name: '38 unread posts'})).not.toBeInTheDocument();
        expect(screen.getAllByRole('link')).toHaveLength(1);
    });

    it('shows the badges of each card only', async() => {
        render(
            <>
                <DiscussionCard summary={makeSummary('First', {pinned: true})} tracked />
                <DiscussionCard summary={makeSummary('Second', {locked: true})} tracked />
            </>
        );

        await screen.findByText('Locked');
        expect(screen.getByRole('article', {name: 'First'})).toContainElement(screen.getByText('Pinned'));
        expect(screen.getByRole('article', {name: 'Second'})).toContainElement(screen.getByText('Locked'));
        expect(screen.getAllByTestId('ds-badge')).toHaveLength(2);
    });
});
