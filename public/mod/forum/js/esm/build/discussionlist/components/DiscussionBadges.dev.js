var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
import { jsxDEV } from "react/jsx-dev-runtime";
/**
 * The status badges of a discussion card: Pinned, Locked and Timed.
 *
 * @module     mod_forum/discussionlist/components/DiscussionBadges
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { useEffect, useState } from "react";
import { Badge } from "@moodlehq/design-system";
import { requireAsync } from "@moodle/lms/core/amd";
import Pending from "@moodle/lms/core/pending";
import { getString } from "@moodle/lms/core/stringUtils";
let dateQueue = [];
const formatQueuedDates = /* @__PURE__ */ __name(() => {
  const batch = dateQueue;
  dateQueue = [];
  void Promise.all([
    requireAsync("core/user_date"),
    getString("strftimedateshort", "langconfig")
  ]).then(async ([userDate, format]) => userDate.get(batch.map(({ timestamp }) => ({ timestamp, format })))).then((dates) => {
    for (const [index, { resolve }] of batch.entries()) {
      resolve(dates[index]);
    }
    return void 0;
  }).catch((error) => {
    for (const { reject } of batch) {
      reject(error);
    }
    void requireAsync("core/notification").then((notification) => {
      notification.exception(error);
      return void 0;
    });
  });
}, "formatQueuedDates");
const formatDate = /* @__PURE__ */ __name(async (timestamp) => new Promise((resolve, reject) => {
  if (dateQueue.length === 0) {
    setTimeout(formatQueuedDates, 0);
  }
  dateQueue.push({ timestamp, resolve, reject });
}), "formatDate");
function getTimedState({ timed, times }, now = Date.now() / 1e3) {
  if (timed.istimed !== true) {
    return null;
  }
  if (timed.visible === false) {
    if (times.end === 0) {
      return "hiddenuntil";
    }
    if (times.start === 0) {
      return "hiddensince";
    }
    return now < (times.start + times.end) / 2 ? "hiddenuntil" : "hiddensince";
  }
  return times.end > 0 ? "visibleuntil" : null;
}
__name(getTimedState, "getTimedState");
const isTimedHidden = /* @__PURE__ */ __name(({ timed }) => timed.istimed === true && timed.visible === false, "isTimedHidden");
const timedVariants = {
  visibleuntil: "success",
  hiddenuntil: "warning",
  hiddensince: "secondary"
};
const getTimedTimestamp = /* @__PURE__ */ __name((state, { start, end }) => state === "visibleuntil" || state === "hiddensince" ? end : start, "getTimedTimestamp");
function DiscussionBadges({ discussion }) {
  const [labels, setLabels] = useState(null);
  const [timed, setTimed] = useState(null);
  const { pinned, locked } = discussion;
  const timedState = getTimedState(discussion);
  const timedTimestamp = timedState === null ? 0 : getTimedTimestamp(timedState, discussion.times);
  const dimmed = isTimedHidden(discussion);
  const timedKey = `${timedState}:${timedTimestamp}`;
  const timedLabel = timed?.key === timedKey ? timed.label : null;
  const needsLabels = pinned || locked;
  useEffect(() => {
    if (!needsLabels) {
      return void 0;
    }
    let cancelled = false;
    void Promise.all([
      getString("discussionpinned", "mod_forum"),
      getString("locked", "mod_forum")
    ]).then(([pinnedLabel, lockedLabel]) => {
      if (!cancelled) {
        setLabels({ pinned: pinnedLabel, locked: lockedLabel });
      }
      return void 0;
    });
    return () => {
      cancelled = true;
    };
  }, [needsLabels]);
  useEffect(() => {
    if (timedState === null) {
      return void 0;
    }
    let cancelled = false;
    const pending = new Pending("mod_forum/discussionlist/components/DiscussionBadges:timed");
    void formatDate(timedTimestamp).then(async (date) => getString(`timed${timedState}`, "mod_forum", date)).catch(async () => getString("timed", "mod_forum")).then((label) => {
      if (!cancelled) {
        setTimed({ key: `${timedState}:${timedTimestamp}`, label });
      }
      return void 0;
    }).finally(() => {
      pending.resolve();
    });
    return () => {
      cancelled = true;
    };
  }, [timedState, timedTimestamp]);
  const hasLabels = labels !== null && (pinned || locked);
  if (!hasLabels && (timedState === null || timedLabel === null)) {
    return null;
  }
  return /* @__PURE__ */ jsxDEV("div", { className: "mod_forum-discussionbadges", children: [
    pinned && labels !== null && /* @__PURE__ */ jsxDEV(
      Badge,
      {
        label: labels.pinned,
        variant: dimmed ? "secondary" : "info",
        subtle: true,
        pill: true,
        startIcon: /* @__PURE__ */ jsxDEV("i", { className: "fa-solid fa-thumbtack", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
          lineNumber: 253,
          columnNumber: 32
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
        lineNumber: 248,
        columnNumber: 17
      },
      this
    ),
    locked && labels !== null && /* @__PURE__ */ jsxDEV(
      Badge,
      {
        label: labels.locked,
        variant: dimmed ? "secondary" : "danger",
        subtle: true,
        pill: true,
        startIcon: /* @__PURE__ */ jsxDEV("i", { className: "fa-solid fa-lock", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
          lineNumber: 262,
          columnNumber: 32
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
        lineNumber: 257,
        columnNumber: 17
      },
      this
    ),
    timedState !== null && timedLabel !== null && /* @__PURE__ */ jsxDEV(
      Badge,
      {
        label: timedLabel,
        variant: timedVariants[timedState],
        subtle: true,
        pill: true,
        startIcon: /* @__PURE__ */ jsxDEV("i", { className: "fa-solid fa-eye", "aria-hidden": "true" }, void 0, false, {
          fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
          lineNumber: 271,
          columnNumber: 32
        }, this)
      },
      void 0,
      false,
      {
        fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
        lineNumber: 266,
        columnNumber: 17
      },
      this
    )
  ] }, void 0, true, {
    fileName: "public/mod/forum/js/esm/src/discussionlist/components/DiscussionBadges.tsx",
    lineNumber: 246,
    columnNumber: 9
  }, this);
}
__name(DiscussionBadges, "DiscussionBadges");
export {
  DiscussionBadges as default,
  formatDate,
  getTimedState,
  isTimedHidden
};
//# sourceMappingURL=DiscussionBadges.dev.js.map
