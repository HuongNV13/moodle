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
 * Jest tests for the DiscussionBadges component.
 *
 * @module     mod_forum/tests/discussionlist/components/DiscussionBadges
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {render, screen, waitFor} from '@testing-library/react';
import * as stringUtils from '@moodle/lms/core/stringUtils';
import DiscussionBadges, {getTimedState, isTimedHidden} from '../../../src/discussionlist/components/DiscussionBadges';
import type {SummaryDiscussion} from '../../../src/discussionlist/types';

// @moodlehq/design-system is ESM only, so Jest cannot resolve it from a CommonJS test bundle.
// Stand Badge in with markup exposing the props it receives.
jest.mock('@moodlehq/design-system', () => ({
    Badge: ({label, variant}: {label: string; variant: string}) => (
        <span data-testid='ds-badge' data-variant={variant}>{label}</span>
    ),
}), {virtual: true});

/** Now, in seconds, for the timed states. */
const now = Date.now() / 1000;
const day = 24 * 60 * 60;

/**
 * Build a discussion with only the fields the badges read.
 *
 * @param overrides Fields to change.
 * @returns The discussion.
 */
const makeDiscussion = (overrides: Partial<SummaryDiscussion> = {}): SummaryDiscussion => ({
    pinned: false,
    locked: false,
    timed: {istimed: false, visible: true},
    times: {modified: 0, start: 0, end: 0, locked: 0},
    ...overrides,
}) as SummaryDiscussion;

const userDateGet = jest.fn();

describe('DiscussionBadges', () => {
    beforeEach(() => {
        jest.spyOn(stringUtils, 'getString');
        (globalThis as any).mockString('discussionpinned', 'mod_forum', 'Pinned');
        (globalThis as any).mockString('locked', 'mod_forum', 'Locked');
        (globalThis as any).mockString('strftimedateshort', 'langconfig', '%d %B');
        (globalThis as any).mockString('timedvisibleuntil', 'mod_forum', 'Visible until 29 December');
        (globalThis as any).mockString('timedhiddenuntil', 'mod_forum', 'Hidden until 3 November');
        (globalThis as any).mockString('timedhiddensince', 'mod_forum', 'Hidden since 29 December');
        (globalThis as any).mockString('timed', 'mod_forum', 'Timed');
        userDateGet.mockResolvedValue(['29 December']);
        (globalThis as any).mockAmdModule('core/user_date', {get: userDateGet});
    });

    it('renders nothing when no flag is set', async() => {
        const {container} = render(<DiscussionBadges discussion={makeDiscussion()} />);

        expect(container).toBeEmptyDOMElement();
        // No badge needs a label, so none is loaded.
        expect(stringUtils.getString).not.toHaveBeenCalled();
    });

    it('renders the Pinned badge for a pinned discussion', async() => {
        render(<DiscussionBadges discussion={makeDiscussion({pinned: true})} />);

        const badge = await screen.findByText('Pinned');
        expect(badge).toHaveAttribute('data-variant', 'info');
        expect(screen.getAllByTestId('ds-badge')).toHaveLength(1);
    });

    it('renders the Locked badge for a locked discussion', async() => {
        render(<DiscussionBadges discussion={makeDiscussion({locked: true})} />);

        const badge = await screen.findByText('Locked');
        expect(badge).toHaveAttribute('data-variant', 'danger');
        expect(screen.getAllByTestId('ds-badge')).toHaveLength(1);
    });

    it.each([
        ['visible with an end date', true, {start: 0, end: now + day}, 'Visible until 29 December', 'success', 'end'],
        ['hidden before it starts', false, {start: now + day, end: 0}, 'Hidden until 3 November', 'warning', 'start'],
        ['hidden after it ends', false, {start: 0, end: now - day}, 'Hidden since 29 December', 'secondary', 'end'],
        // The server has already passed the end, the browser clock has not.
        ['that has ended, read by a browser clock behind the server', false, {start: 0, end: now + 60},
            'Hidden since 29 December', 'secondary', 'end'],
        // The server has not reached the start yet, the browser clock has.
        ['that has not started, read by a browser clock ahead of the server', false, {start: now - 60, end: 0},
            'Hidden until 3 November', 'warning', 'start'],
    ] as const)('renders the Timed badge for a discussion %s', async(_, visible, range, label, variant, dateField) => {
        const times = {modified: 0, locked: 0, ...range};
        render(<DiscussionBadges discussion={makeDiscussion({timed: {istimed: true, visible}, times})} />);

        const badge = await screen.findByText(label);
        expect(badge).toHaveAttribute('data-variant', variant);
        expect(userDateGet).toHaveBeenCalledWith([{timestamp: times[dateField], format: '%d %B'}]);
        expect(stringUtils.getString).toHaveBeenCalledWith(
            `timed${getTimedState(makeDiscussion({timed: {istimed: true, visible}, times}))}`,
            'mod_forum',
            '29 December',
        );
    });

    it('renders no Timed badge for a visible discussion with no end date', async() => {
        render(
            <DiscussionBadges
                discussion={makeDiscussion({
                    pinned: true,
                    timed: {istimed: true, visible: true},
                    times: {modified: 0, start: now - day, end: 0, locked: 0},
                })}
            />
        );

        await screen.findByText('Pinned');
        expect(screen.getAllByTestId('ds-badge')).toHaveLength(1);
        expect(userDateGet).not.toHaveBeenCalled();
    });

    it('renders no Timed badge when the user cannot see the timed state', async() => {
        render(<DiscussionBadges discussion={makeDiscussion({pinned: true, timed: {istimed: null, visible: null}})} />);

        await screen.findByText('Pinned');
        expect(screen.getAllByTestId('ds-badge')).toHaveLength(1);
        expect(userDateGet).not.toHaveBeenCalled();
    });

    it('renders every badge together, in the design order', async() => {
        render(
            <DiscussionBadges
                discussion={makeDiscussion({
                    pinned: true,
                    locked: true,
                    timed: {istimed: true, visible: true},
                    times: {modified: 0, start: 0, end: now + day, locked: 0},
                })}
            />
        );

        await screen.findByText('Visible until 29 December');
        expect(screen.getAllByTestId('ds-badge').map(badge => badge.textContent)).toEqual([
            'Pinned',
            'Locked',
            'Visible until 29 December',
        ]);
    });

    it.each([
        ['before it starts', {start: now + day, end: 0}, 'Hidden until 3 November', 'warning'],
        ['after it ends', {start: 0, end: now - day}, 'Hidden since 29 December', 'secondary'],
    ])('turns Pinned and Locked secondary for a discussion hidden %s', async(_, range, timedLabel, timedVariant) => {
        render(
            <DiscussionBadges
                discussion={makeDiscussion({
                    pinned: true,
                    locked: true,
                    timed: {istimed: true, visible: false},
                    times: {modified: 0, locked: 0, ...range},
                })}
            />
        );

        expect(await screen.findByText(timedLabel)).toHaveAttribute('data-variant', timedVariant);
        expect(screen.getByText('Pinned')).toHaveAttribute('data-variant', 'secondary');
        expect(screen.getByText('Locked')).toHaveAttribute('data-variant', 'secondary');
    });

    it('does not show the old Timed label while the new one loads', async() => {
        const visible = makeDiscussion({
            timed: {istimed: true, visible: true},
            times: {modified: 0, start: 0, end: now + day, locked: 0},
        });
        const {rerender} = render(<DiscussionBadges discussion={visible} />);
        await screen.findByText('Visible until 29 December');

        // The display period is moved to start tomorrow, so the discussion is hidden until then.
        rerender(
            <DiscussionBadges
                discussion={{
                    ...visible,
                    timed: {istimed: true, visible: false},
                    times: {modified: 0, start: now + day, end: now + 2 * day, locked: 0},
                }}
            />
        );

        expect(screen.queryByText('Visible until 29 December')).not.toBeInTheDocument();
        expect(await screen.findByText('Hidden until 3 November')).toBeInTheDocument();
    });

    it('formats the dates of the cards shown together in one request', async() => {
        userDateGet.mockResolvedValue(['29 December', '30 December']);
        render(
            <>
                <DiscussionBadges
                    discussion={makeDiscussion({
                        timed: {istimed: true, visible: true},
                        times: {modified: 0, start: 0, end: now + day, locked: 0},
                    })}
                />
                <DiscussionBadges
                    discussion={makeDiscussion({
                        timed: {istimed: true, visible: true},
                        times: {modified: 0, start: 0, end: now + 2 * day, locked: 0},
                    })}
                />
            </>
        );

        await waitFor(() => expect(screen.getAllByTestId('ds-badge')).toHaveLength(2));
        expect(userDateGet).toHaveBeenCalledTimes(1);
        expect(userDateGet).toHaveBeenCalledWith([
            {timestamp: now + day, format: '%d %B'},
            {timestamp: now + 2 * day, format: '%d %B'},
        ]);
    });

    it('falls back to a plain Timed badge and reports the error when the date cannot be formatted', async() => {
        const error = new Error('No connection');
        const exception = jest.fn();
        userDateGet.mockRejectedValue(error);
        (globalThis as any).mockAmdModule('core/notification', {exception});
        render(
            <>
                <DiscussionBadges
                    discussion={makeDiscussion({
                        timed: {istimed: true, visible: false},
                        times: {modified: 0, start: 0, end: now - day, locked: 0},
                    })}
                />
                <DiscussionBadges
                    discussion={makeDiscussion({
                        timed: {istimed: true, visible: false},
                        times: {modified: 0, start: 0, end: now - 2 * day, locked: 0},
                    })}
                />
            </>
        );

        await waitFor(() => expect(screen.getAllByText('Timed')).toHaveLength(2));
        expect(screen.getAllByText('Timed')[0]).toHaveAttribute('data-variant', 'secondary');
        // One failed request is reported once, not once a card.
        await waitFor(() => expect(exception).toHaveBeenCalledTimes(1));
        expect(exception).toHaveBeenCalledWith(error);
    });

    it('updates when a flag changes', async() => {
        const {rerender} = render(<DiscussionBadges discussion={makeDiscussion({pinned: true})} />);
        await screen.findByText('Pinned');

        rerender(<DiscussionBadges discussion={makeDiscussion({locked: true})} />);

        expect(screen.queryByText('Pinned')).not.toBeInTheDocument();
        expect(screen.getByText('Locked')).toBeInTheDocument();
    });
});

describe('getTimedState', () => {
    it.each([
        ['not timed', {istimed: false, visible: true}, {start: 0, end: 0}, null],
        ['unknown to the user', {istimed: null, visible: null}, {start: now - day, end: now + day}, null],
        ['visible with an end date', {istimed: true, visible: true}, {start: now - day, end: now + day}, 'visibleuntil'],
        ['visible with only a start date', {istimed: true, visible: true}, {start: now - day, end: 0}, null],
        ['hidden before it starts', {istimed: true, visible: false}, {start: now + day, end: now + 2 * day}, 'hiddenuntil'],
        ['hidden after it ends', {istimed: true, visible: false}, {start: now - 2 * day, end: now - day}, 'hiddensince'],
        ['hidden with only an end date', {istimed: true, visible: false}, {start: 0, end: now + day}, 'hiddensince'],
        ['hidden with only a start date', {istimed: true, visible: false}, {start: now - day, end: 0}, 'hiddenuntil'],
        ['hidden before it starts, read by a browser clock ahead of the server', {istimed: true, visible: false},
            {start: now - 60, end: now + day}, 'hiddenuntil'],
        ['hidden after it ends, read by a browser clock behind the server', {istimed: true, visible: false},
            {start: now - day, end: now + 60}, 'hiddensince'],
    ] as const)('is right for a discussion %s', (_, timed, range, expected) => {
        const discussion = makeDiscussion({timed, times: {modified: 0, locked: 0, ...range}});

        expect(getTimedState(discussion, now)).toBe(expected);
    });
});

describe('isTimedHidden', () => {
    it.each([
        [{istimed: true, visible: false}, true],
        [{istimed: true, visible: true}, false],
        [{istimed: false, visible: true}, false],
        [{istimed: null, visible: null}, false],
    ] as const)('is right for %p', (timed, expected) => {
        expect(isTimedHidden(makeDiscussion({timed}))).toBe(expected);
    });
});
