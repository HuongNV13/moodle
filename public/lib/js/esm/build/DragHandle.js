import{Button as i}from"@moodlehq/design-system";import{jsx as t}from"react/jsx-runtime";/**
 * A handle to drag an item, rendered with the design system Button component.
 *
 * The component only renders the handle. The drag and drop behaviour belongs to the parent, which decides
 * how the handle is used (for example, only starting a drag from it) and can pass any button attribute
 * through, like data-action, to make the handle trigger other actions as well.
 *
 * @module     core/DragHandle
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function l({label:a,className:r,...e}){return t(i,{...e,variant:"ghost",size:"sm",className:["btn-drag-handle",r].filter(Boolean).join(" "),"aria-label":a,startIcon:t("i",{className:"fa-solid fa-grip-vertical fa-fw","aria-hidden":"true"})})}export{l as default};
