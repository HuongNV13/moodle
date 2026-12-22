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
 * Tests for mod_forum/SubscribeButton.
 *
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {createRef} from 'react';
import {fireEvent, render, screen} from '@testing-library/react';
import SubscribeButton from '@moodle/lms/mod_forum/SubscribeButton';

describe('mod_forum/SubscribeButton', () => {
    it('is a native button which is not pressed by default', () => {
        render(<SubscribeButton aria-label='Subscribe' />);

        const button = screen.getByRole('button', {name: 'Subscribe'});
        expect(button.tagName).toBe('BUTTON');
        expect(button).toHaveAttribute('type', 'button');
        expect(button).toHaveAttribute('aria-pressed', 'false');
        expect(button).toHaveClass('mds-favourite-button');
        expect(button).not.toHaveClass('mds-favourite-button--selected');
    });

    it('exposes the selected state', () => {
        render(<SubscribeButton selected aria-label='Subscribe' />);

        const button = screen.getByRole('button', {name: 'Subscribe', pressed: true});
        expect(button).toHaveClass('mds-favourite-button', 'mds-favourite-button--selected');
    });

    it('shows an outlined bell when not selected and a filled bell when selected', () => {
        const {container, rerender} = render(<SubscribeButton aria-label='Subscribe' />);
        expect(container.querySelector('.fa-bell')).toHaveClass('fa-regular');

        rerender(<SubscribeButton selected aria-label='Subscribe' />);
        expect(container.querySelector('.fa-bell')).toHaveClass('fa-solid');
    });

    it('hides the icon from assistive technology', () => {
        const {container} = render(<SubscribeButton aria-label='Subscribe' />);

        expect(container.querySelector('.mod_forum-subscribebutton__icon')).toHaveAttribute('aria-hidden', 'true');
    });

    it('accepts custom icons for both states', () => {
        const icons = {icon: <i data-testid='off' />, selectedIcon: <i data-testid='on' />};
        const {rerender} = render(<SubscribeButton {...icons} aria-label='Subscribe' />);
        expect(screen.getByTestId('off')).toBeInTheDocument();
        expect(screen.queryByTestId('on')).not.toBeInTheDocument();

        rerender(<SubscribeButton {...icons} selected aria-label='Subscribe' />);
        expect(screen.getByTestId('on')).toBeInTheDocument();
        expect(screen.queryByTestId('off')).not.toBeInTheDocument();
    });

    it('uses a custom icon for both states when no selected icon is given', () => {
        render(<SubscribeButton selected icon={<i data-testid='custom' />} aria-label='Subscribe' />);

        expect(screen.getByTestId('custom')).toBeInTheDocument();
    });

    it('shows a visible label which names the button', () => {
        render(<SubscribeButton label='Subscribe' />);

        const button = screen.getByRole('button', {name: 'Subscribe'});
        expect(button).toHaveTextContent('Subscribe');
        expect(button).not.toHaveAttribute('aria-label');
        expect(button).toHaveClass('mod_forum-subscribebutton--labelled');
    });

    it('allows a longer accessible name than the visible label', () => {
        render(<SubscribeButton label='Subscribe' aria-label='Subscribe to News' />);

        const button = screen.getByRole('button', {name: 'Subscribe to News'});
        expect(button).toHaveTextContent('Subscribe');
    });

    it('places the icon before the label by default and after it when iconPosition is end', () => {
        const {rerender} = render(<SubscribeButton label='Subscribe' />);
        const button = screen.getByRole('button', {name: 'Subscribe'});
        const icon = () => button.querySelector('.mod_forum-subscribebutton__icon');
        expect(button.firstChild).toBe(icon());

        rerender(<SubscribeButton label='Subscribe' iconPosition='end' />);
        expect(button.lastChild).toBe(icon());
        expect(button.firstChild).toHaveTextContent('Subscribe');
        expect(button).not.toHaveAttribute('iconPosition');
    });

    it('renders no text when icon only', () => {
        render(<SubscribeButton aria-label='Subscribe to News' />);

        const button = screen.getByRole('button', {name: 'Subscribe to News'});
        expect(button).toHaveTextContent('');
        expect(button).not.toHaveClass('mod_forum-subscribebutton--labelled');
    });

    it('passes native button attributes, class names and the ref to the button', () => {
        const onClick = jest.fn();
        const ref = createRef<HTMLButtonElement>();
        render(
            <SubscribeButton ref={ref} aria-label='Subscribe' className='extra' data-id='7' onClick={onClick} />
        );

        const button = screen.getByRole('button');
        fireEvent.click(button);

        expect(onClick).toHaveBeenCalledTimes(1);
        expect(button).toHaveClass('mds-favourite-button', 'extra');
        expect(button).toHaveAttribute('data-id', '7');
        expect(ref.current).toBe(button);
    });

    it('does not respond when disabled', () => {
        const onClick = jest.fn();
        render(<SubscribeButton disabled aria-label='Subscribe' onClick={onClick} />);

        const button = screen.getByRole('button');
        fireEvent.click(button);

        expect(button).toBeDisabled();
        expect(onClick).not.toHaveBeenCalled();
    });
});
