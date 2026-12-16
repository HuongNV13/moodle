var __defProp = Object.defineProperty;
var __name = (target, value) => __defProp(target, "name", { value, configurable: true });
/**
 * Pending helper shared by the discussion list services.
 *
 * @module     mod_forum/discussionlist/services/pending
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
import Pending from "@moodle/lms/core/pending";
const withPending = /* @__PURE__ */ __name(async (pendingKey, request) => {
  const pending = new Pending(pendingKey);
  try {
    return await request();
  } finally {
    pending.resolve();
  }
}, "withPending");
export {
  withPending
};
//# sourceMappingURL=pending.dev.js.map
