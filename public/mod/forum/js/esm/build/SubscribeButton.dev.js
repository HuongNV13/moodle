var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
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
function SubscribeButton({
  selected = false,
  icon,
  selectedIcon,
  iconPosition = "start",
  label,
  className,
  ...props
}) {
  const classes = [
    "mds-favourite-button",
    selected ? "mds-favourite-button--selected" : null,
    "mod_forum-subscribebutton",
    label === void 0 ? null : "mod_forum-subscribebutton--labelled",
    className
  ].filter(Boolean).join(" ");
  const currentIcon = selected ? selectedIcon ?? icon ?? /* @__PURE__ */ jsxDEV("i", { className: "fa-solid fa-bell" }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/SubscribeButton.tsx",
    lineNumber: 80,
    columnNumber: 35
  }, this) : icon ?? /* @__PURE__ */ jsxDEV("i", { className: "fa-regular fa-bell" }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/SubscribeButton.tsx",
    lineNumber: 81,
    columnNumber: 19
  }, this);
  const iconElement = /* @__PURE__ */ jsxDEV("span", { className: "mod_forum-subscribebutton__icon", "aria-hidden": "true", children: currentIcon }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/SubscribeButton.tsx",
    lineNumber: 82,
    columnNumber: 25
  }, this);
  return /* @__PURE__ */ jsxDEV("button", { ...props, type: "button", className: classes, "aria-pressed": selected, children: [
    iconPosition === "start" ? iconElement : null,
    label,
    iconPosition === "end" ? iconElement : null
  ] }, void 0, true, {
    fileName: "public/mod/forum/js/esm/src/SubscribeButton.tsx",
    lineNumber: 85,
    columnNumber: 9
  }, this);
}
__name(SubscribeButton, "SubscribeButton");
export {
  SubscribeButton as default
};
//# sourceMappingURL=SubscribeButton.dev.js.map
