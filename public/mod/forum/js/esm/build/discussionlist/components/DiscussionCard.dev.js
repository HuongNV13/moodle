var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * A single discussion in the forum discussion list.
 *
 * @module     mod_forum/discussionlist/components/DiscussionCard
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useId } from "react";
import { Card } from "@moodle/lms/mod_forum/local/mds/Card";
import DiscussionBadges, { isTimedHidden } from "@moodle/lms/mod_forum/discussionlist/components/DiscussionBadges";
import DiscussionUnread from "@moodle/lms/mod_forum/discussionlist/components/DiscussionUnread";
function DiscussionCard({ summary, tracked }) {
  const titleId = useId();
  const { discussion } = summary;
  const classes = ["mod_forum-discussioncard"];
  if (isTimedHidden(discussion)) {
    classes.push("mod_forum-discussioncard-timedhidden");
  }
  return /* @__PURE__ */ jsxDEV("article", { className: classes.join(" "), "aria-labelledby": titleId, children: /* @__PURE__ */ jsxDEV(Card, { children: [
    /* @__PURE__ */ jsxDEV(DiscussionBadges, { discussion }, void 0, false, {
      fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
      lineNumber: 62,
      columnNumber: 17
    }, this),
    /* @__PURE__ */ jsxDEV("h2", { className: "mod_forum-discussioncard-title", children: /* @__PURE__ */ jsxDEV("a", { id: titleId, href: discussion.urls.view, dangerouslySetInnerHTML: { __html: discussion.name } }, void 0, false, {
      fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
      lineNumber: 65,
      columnNumber: 21
    }, this) }, void 0, false, {
      fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
      lineNumber: 63,
      columnNumber: 17
    }, this),
    /* @__PURE__ */ jsxDEV("div", { className: "mod_forum-discussioncard-footer", children: /* @__PURE__ */ jsxDEV(
      DiscussionUnread,
      {
        unread: summary.unread,
        tracked,
        href: discussion.urls.viewfirstunread ?? discussion.urls.view
      },
      void 0,
      false,
      {
        fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
        lineNumber: 68,
        columnNumber: 21
      },
      this
    ) }, void 0, false, {
      fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
      lineNumber: 67,
      columnNumber: 17
    }, this)
  ] }, void 0, true, {
    fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
    lineNumber: 61,
    columnNumber: 13
  }, this) }, void 0, false, {
    fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionCard.tsx",
    lineNumber: 60,
    columnNumber: 9
  }, this);
}
__name(DiscussionCard, "DiscussionCard");
export {
  DiscussionCard as default
};
//# sourceMappingURL=DiscussionCard.dev.js.map
