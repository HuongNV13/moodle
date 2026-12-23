var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The notices shown above the forum discussion list.
 *
 * Renders the notices array of the discussion list route response (cut-off, throttling, group, Q&A and
 * each-user notices) with the MDS Alert component.
 *
 * @module     mod_forum/discussionlist/components/Notices
 * @copyright  2026 Aya Saad <aya.saad@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { Alert } from "@moodlehq/design-system";
function Notices({ notices }) {
  if (notices.length === 0) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "mod_forum-discussionlist-notices", children: notices.map((notice) => /* @__PURE__ */ jsxDEV(
    Alert,
    {
      className: `mod_forum-discussionlist-notice-${notice.kind}`,
      type: notice.type,
      message: notice.message,
      isDismissible: false
    },
    notice.kind,
    false,
    {
      fileName: "public/mod/forum/js/esm/src/discussionlist/components/Notices.tsx",
      lineNumber: 52,
      columnNumber: 17
    },
    this
  )) }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/discussionlist/components/Notices.tsx",
    lineNumber: 50,
    columnNumber: 9
  }, this);
}
__name(Notices, "Notices");
export {
  Notices as default
};
//# sourceMappingURL=Notices.dev.js.map
