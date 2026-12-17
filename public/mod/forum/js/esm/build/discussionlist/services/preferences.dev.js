var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Discussion list preference services.
 *
 * @module     mod_forum/discussionlist/services/preferences
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import { withPending } from "./pending";
import { fetchOne } from "@moodle/lms/core/ajax";
const SORT_PREFERENCES = {
  lastpost: { desc: 1, asc: 2 },
  created: { desc: 3, asc: 4 },
  replies: { desc: 5, asc: 6 },
  discussion: { desc: 7, asc: 8 },
  starter: { desc: 9, asc: 10 },
  group: { desc: 11, asc: 12 }
};
const saveSortPreference = /* @__PURE__ */ __name(async (sortOrder, sortDirection) => withPending(
  "mod_forum/discussionlist/services/preferences:saveSortPreference",
  async () => {
    await fetchOne({
      methodname: "core_user_update_user_preferences",
      args: {
        preferences: [{
          type: "forum_discussionlistsortorder",
          value: String(SORT_PREFERENCES[sortOrder][sortDirection])
        }]
      }
    });
  }
), "saveSortPreference");
export {
  saveSortPreference
};
//# sourceMappingURL=preferences.dev.js.map
