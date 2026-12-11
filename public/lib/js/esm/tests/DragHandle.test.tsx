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
 * Tests for core/DragHandle.
 *
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {fireEvent, render, screen} from '@testing-library/react';
import DragHandle from '@moodle/lms/core/DragHandle';

// @moodlehq/design-system is ESM only, so Jest cannot resolve it from a CommonJS test bundle.
jest.mock('@moodlehq/design-system', () => ({
    Button: ({startIcon, label, ...rest}: {startIcon?: unknown; label?: string; [key: string]: unknown}) => (
        <button type="button" {...rest}>{startIcon as never}</button>
    ),
}), {virtual: true});

describe('core/DragHandle', () => {
    it('renders a button with the given accessible name', () => {
        render(<DragHandle label="Move Assignment 1" />);
        expect(screen.getByRole('button', {name: 'Move Assignment 1'})).toBeTruthy();
    });

    it('passes the extra attributes and handlers to the button', () => {
        const onClick = jest.fn();
        render(<DragHandle label="Move" data-action="moveCm" data-id="42" className="extra" onClick={onClick} />);
        const button = screen.getByRole('button');
        expect(button.getAttribute('data-action')).toBe('moveCm');
        expect(button.getAttribute('data-id')).toBe('42');
        expect(button.className).toBe('btn-drag-handle extra');
        fireEvent.click(button);
        expect(onClick).toHaveBeenCalledTimes(1);
    });

    it('hides the grip icon from assistive technology', () => {
        const {container} = render(<DragHandle label="Move" />);
        expect(container.querySelector('i.fa-grip-vertical')?.getAttribute('aria-hidden')).toBe('true');
    });
});
