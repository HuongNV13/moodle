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
 * Course index cm component.
 *
 * This component is used to control specific course modules interactions like drag and drop
 * in both course index and course content.
 *
 * @module     core_courseformat/local/courseeditor/dndcmitem
 * @class      core_courseformat/local/courseeditor/dndcmitem
 * @copyright  2021 Ferran Recio <ferran@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {BaseComponent, DragDrop} from 'core/reactive';

export default class extends BaseComponent {

    /**
     * Configure the component drag and drop.
     *
     * @param {number} cmid course module id
     */
    configDragDrop(cmid) {

        this.id = cmid;

        // Drag and drop is only available for components compatible course formats.
        if (this.reactive.isEditing && this.reactive.supportComponents) {
            // Components with a drag handle are only draggable while the handle is pressed.
            if (this.getDragHandle()) {
                this.draggable = false;
            }
            // Init element drag and drop.
            this.dragdrop = new DragDrop(this);
            // Save dropzone classes.
            this.classes = this.dragdrop.getClasses();
            this._configDragHandle();
        }
    }

    /**
     * Get the drag handle of this component, if any.
     *
     * Components with a drag handle can only be dragged from it. Child classes can override this method
     * to return their handle. It must not return the handle of a nested component.
     *
     * @returns {HTMLElement|null} the drag handle element or null if the component has no handle
     */
    getDragHandle() {
        return null;
    }

    /**
     * Make the component draggable only while the drag handle is pressed.
     */
    _configDragHandle() {
        const handle = this.getDragHandle();
        if (!handle) {
            return;
        }
        this.setDraggable(true);
        this.addEventListener(handle, 'pointerdown', this._handlePressed);
    }

    /**
     * Enable dragging while the pointer is pressed on the drag handle.
     */
    _handlePressed() {
        if (!this.draggableEnabled) {
            return;
        }
        this.dragdrop.setDraggable(true);
        // A press without dragging never reaches dragEnd.
        document.addEventListener('pointerup', () => this._handleReleased(), {once: true});
    }

    /**
     * Disable dragging when the drag handle is released.
     */
    _handleReleased() {
        if (this.getDragHandle()) {
            this.dragdrop?.setDraggable(false);
        }
    }

    /**
     * Remove all subcomponents dependencies.
     */
    destroy() {
        if (this.dragdrop !== undefined) {
            this.dragdrop.unregister();
        }
    }

    /**
     * Lock or unlock an element.
     *
     * The base method sets draggable back to true when unlocking, which would make the whole card
     * draggable again. With a drag handle, the card is only draggable while the handle is pressed.
     *
     * @param {Element} target the event target
     * @param {boolean} locked the new locked value
     */
    setElementLocked(target, locked) {
        super.setElementLocked(target, locked);
        if (target === this.element && this.dragdrop !== undefined && this.getDragHandle()) {
            target.setAttribute('draggable', false);
        }
    }

    /**
     * Enable or disable the draggable property.
     *
     * @param {bool} value the new draggable value
     */
    setDraggable(value) {
        this.draggableEnabled = value;
        // With a drag handle, the element is only draggable while the handle is pressed.
        this.dragdrop?.setDraggable(value && !this.getDragHandle());
    }

    // Drag and drop methods.

    /**
     * The element drop start hook.
     *
     * @param {Object} dropdata the dropdata
     */
    dragStart(dropdata) {
        this.reactive.dispatch('cmDrag', [dropdata.id], true);
    }

    /**
     * The element drop end hook.
     *
     * @param {Object} dropdata the dropdata
     */
    dragEnd(dropdata) {
        this._handleReleased();
        this.reactive.dispatch('cmDrag', [dropdata.id], false);
    }

    /**
     * Get the draggable data of this component.
     *
     * @returns {Object} exported course module drop data
     */
    getDraggableData() {
        const exporter = this.reactive.getExporter();
        return exporter.cmDraggableData(this.reactive.state, this.id);
    }

    /**
     * Validate if the drop data can be dropped over the component.
     *
     * @param {Object} dropdata the exported drop data.
     * @returns {boolean}
     */
    validateDropData(dropdata) {
        if (dropdata?.type !== 'cm') {
            return false;
        }
        // Prevent delegated sections loops.
        if (dropdata?.hasdelegatedsection === true) {
            const mycminfo = this.reactive.get('cm', this.id);
            const mysection = this.reactive.get('section', mycminfo.sectionid);
            if (mysection?.component !== null) {
                return false;
            }
        }
        return true;
    }

    /**
     * Display the component dropzone.
     *
     * @param {Object} dropdata the accepted drop data
     */
    showDropZone(dropdata) {
        // If we are the next cmid of the dragged element we accept the drop because otherwise it
        // will get captured by the section. However, we won't trigger any mutation.
        if (dropdata.nextcmid != this.id && dropdata.id != this.id) {
            this.element.classList.add(this.classes.DROPUP);
        }
    }

    /**
     * Hide the component dropzone.
     */
    hideDropZone() {
        this.element.classList.remove(this.classes.DROPUP);
    }

    /**
     * Drop event handler.
     *
     * @param {Object} dropdata the accepted drop data
     * @param {Event} event the drop event
     */
    drop(dropdata, event) {
        // Call the move mutation if necessary.
        if (dropdata.id != this.id && dropdata.nextcmid != this.id) {
            const mutation = (event.altKey) ? 'cmDuplicate' : 'cmMove';
            this.reactive.dispatch(mutation, [dropdata.id], null, this.id);
        }
    }

}
