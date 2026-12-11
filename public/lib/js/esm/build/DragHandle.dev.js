var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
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
import { Button } from "@moodlehq/design-system";
function DragHandle({ label, className, ...props }) {
  return /* @__PURE__ */ jsxDEV(
    Button,
    {
      ...props,
      variant: "ghost",
      size: "sm",
      className: ["btn-drag-handle", className].filter(Boolean).join(" "),
      "aria-label": label,
      startIcon: /* @__PURE__ */ jsxDEV("i", { className: "fa-solid fa-grip-vertical fa-fw", "aria-hidden": "true" }, void 0, false, {
        fileName: "public/lib/js/esm/src/DragHandle.tsx",
        lineNumber: 50,
        columnNumber: 24
      }, this)
    },
    void 0,
    false,
    {
      fileName: "public/lib/js/esm/src/DragHandle.tsx",
      lineNumber: 44,
      columnNumber: 9
    },
    this
  );
}
__name(DragHandle, "DragHandle");
export {
  DragHandle as default
};
//# sourceMappingURL=DragHandle.dev.js.map
