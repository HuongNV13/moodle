var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Discussion list action services.
 *
 * The web services behind these actions do not export a full discussion: only the fields named in each
 * response type are reliable, so a consumer should merge just those fields into its row state.
 *
 * @module     mod_forum/discussionlist/services/actions
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { withPending } from "./pending";
import { fetchOne } from "@moodle/lms/core/ajax";
import Fetch from "@moodle/lms/core/fetch";
const setDiscussionSubscriptionState = /* @__PURE__ */ __name(async (forumId, discussionId, targetState) => withPending(
  "mod_forum/discussionlist/services/actions:setDiscussionSubscriptionState",
  async () => fetchOne({
    methodname: "mod_forum_set_subscription_state",
    args: {
      forumid: forumId,
      discussionid: discussionId,
      targetstate: targetState
    }
  })
), "setDiscussionSubscriptionState");
const setFavouriteDiscussionState = /* @__PURE__ */ __name(async (discussionId, targetState) => withPending(
  "mod_forum/discussionlist/services/actions:setFavouriteDiscussionState",
  async () => fetchOne({
    methodname: "mod_forum_toggle_favourite_state",
    args: {
      discussionid: discussionId,
      targetstate: targetState
    }
  })
), "setFavouriteDiscussionState");
const setPinDiscussionState = /* @__PURE__ */ __name(async (discussionId, targetState) => withPending(
  "mod_forum/discussionlist/services/actions:setPinDiscussionState",
  async () => fetchOne({
    methodname: "mod_forum_set_pin_state",
    args: {
      discussionid: discussionId,
      // The service declares targetstate as PARAM_INT, which rejects a JSON false.
      targetstate: targetState ? 1 : 0
    }
  })
), "setPinDiscussionState");
const setDiscussionLockState = /* @__PURE__ */ __name(async (forumId, discussionId, currentLockTime) => withPending(
  "mod_forum/discussionlist/services/actions:setDiscussionLockState",
  async () => fetchOne({
    methodname: "mod_forum_set_lock_state",
    args: {
      forumid: forumId,
      discussionid: discussionId,
      targetstate: currentLockTime
    }
  })
), "setDiscussionLockState");
const markDiscussionRead = /* @__PURE__ */ __name(async (discussionId) => withPending(
  "mod_forum/discussionlist/services/actions:markDiscussionRead",
  async () => {
    const response = await Fetch.performPatch("mod_forum", `/discussions/${discussionId}`, {
      body: { read: true }
    });
    return await response.json();
  }
), "markDiscussionRead");
export {
  markDiscussionRead,
  setDiscussionLockState,
  setDiscussionSubscriptionState,
  setFavouriteDiscussionState,
  setPinDiscussionState
};
//# sourceMappingURL=actions.dev.js.map
