var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The unread post count of a discussion card, as a link to the first unread post.
 *
 * @module     mod_forum/discussionlist/components/DiscussionUnread
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useState } from "react";
import { Tag } from "@moodlehq/design-system";
import { getString } from "@moodle/lms/core/stringUtils";
function DiscussionUnread({ unread, tracked, href }) {
  const [labels, setLabels] = useState(null);
  const show = tracked && unread > 0;
  useEffect(() => {
    if (!show) {
      return void 0;
    }
    let cancelled = false;
    void Promise.all([
      getString("unreadcount", "mod_forum", unread),
      unread === 1 ? getString("unreadpostsone", "mod_forum") : getString("unreadpostsnumber", "mod_forum", unread)
    ]).then(([content, name]) => {
      if (!cancelled) {
        setLabels({ count: unread, content, name });
      }
      return void 0;
    });
    return () => {
      cancelled = true;
    };
  }, [show, unread]);
  if (!show || labels?.count !== unread) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV(Tag, { type: "link", href, content: labels.content, "aria-label": labels.name }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionUnread.tsx",
    lineNumber: 80,
    columnNumber: 12
  }, this);
}
__name(DiscussionUnread, "DiscussionUnread");
export {
  DiscussionUnread as default
};
//# sourceMappingURL=DiscussionUnread.dev.js.map
