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
 * A handle to drag an item, rendered with the design system Button component.
 *
 * The component only renders the handle. The drag and drop behaviour belongs to the parent, which decides
 * how the handle is used (for example, only starting a drag from it) and can pass any button attribute
 * through, like data-action, to make the handle trigger other actions as well.
 *
 * @module     core/DragHandle
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import type {ButtonHTMLAttributes} from 'react';
import {Button} from '@moodlehq/design-system';

export type DragHandleProps = Omit<ButtonHTMLAttributes<HTMLButtonElement>, 'children' | 'aria-label'> & {
    /** The translated accessible name of the handle, for example "Move Assignment 1". */
    label: string;
};

/**
 * Render the drag handle.
 *
 * @param props Component props. Any other property is passed to the button.
 * @returns The rendered handle.
 */
export default function DragHandle({label, className, ...props}: DragHandleProps) {
    return (
        <Button
            {...props}
            variant='ghost'
            size='sm'
            className={['btn-drag-handle', className].filter(Boolean).join(' ')}
            aria-label={label}
            startIcon={<i className='fa-solid fa-grip-vertical fa-fw' aria-hidden='true' />}
        />
    );
}
