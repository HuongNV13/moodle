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
 * Toggle button to subscribe or unsubscribe, with an optional visible label.
 *
 * The component only displays the state. The caller handles the click and passes translated strings.
 *
 * The state is announced through aria-pressed, so the label and the accessible name must stay the same
 * in both states, for example "Subscribe". Do not change them to "Unsubscribe" when selected.
 *
 * @module     mod_forum/SubscribeButton
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {ComponentPropsWithRef, ReactNode} from 'react';

/** The button is named either by its visible label or by aria-label. */
type NameProps = {
    /** The visible text next to the icon. */
    label: string;
    /** A longer accessible name, which must contain the visible label. */
    'aria-label'?: string;
} | {
    label?: undefined;
    /** The accessible name of the icon only button. It must not change with the state. */
    'aria-label': string;
};

export type SubscribeButtonProps =
    Omit<ComponentPropsWithRef<'button'>, 'type' | 'children' | 'aria-label' | 'aria-pressed'>
    & NameProps
    & {
        /** Whether the user is subscribed. */
        selected?: boolean;
        /** The icon shown when not selected. Defaults to an outlined bell. */
        icon?: ReactNode;
        /** The icon shown when selected. Defaults to the custom icon, or else a filled bell. */
        selectedIcon?: ReactNode;
        /** Where the icon sits relative to the visible label. */
        iconPosition?: 'start' | 'end';
    };

/**
 * Render the subscribe toggle button.
 *
 * @param props Component props.
 * @returns The button element.
 */
export default function SubscribeButton({
    selected = false,
    icon,
    selectedIcon,
    iconPosition = 'start',
    label,
    className,
    ...props
}: SubscribeButtonProps) {
    const classes = [
        'mds-favourite-button',
        selected ? 'mds-favourite-button--selected' : null,
        'mod_forum-subscribebutton',
        label === undefined ? null : 'mod_forum-subscribebutton--labelled',
        className,
    ].filter(Boolean).join(' ');
    const currentIcon = selected
        ? selectedIcon ?? icon ?? <i className='fa-solid fa-bell' />
        : icon ?? <i className='fa-regular fa-bell' />;
    const iconElement = <span className='mod_forum-subscribebutton__icon' aria-hidden='true'>{currentIcon}</span>;

    return (
        <button {...props} type='button' className={classes} aria-pressed={selected}>
            {iconPosition === 'start' ? iconElement : null}
            {label}
            {iconPosition === 'end' ? iconElement : null}
        </button>
    );
}
