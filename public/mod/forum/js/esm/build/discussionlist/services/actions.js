import{withPending as o}from"./pending";import{fetchOne as t}from"@moodle/lms/core/ajax";import n from"@moodle/lms/core/fetch";/**
 * Discussion list action services.
 *
 * The web services behind these actions do not export a full discussion: only the fields named in each
 * response type are reliable, so a consumer should merge just those fields into its row state.
 *
 * @module     mod_forum/discussionlist/services/actions
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const u=async(s,e,i)=>o("mod_forum/discussionlist/services/actions:setDiscussionSubscriptionState",async()=>t({methodname:"mod_forum_set_subscription_state",args:{forumid:s,discussionid:e,targetstate:i}})),m=async(s,e)=>o("mod_forum/discussionlist/services/actions:setFavouriteDiscussionState",async()=>t({methodname:"mod_forum_toggle_favourite_state",args:{discussionid:s,targetstate:e}})),d=async(s,e)=>o("mod_forum/discussionlist/services/actions:setPinDiscussionState",async()=>t({methodname:"mod_forum_set_pin_state",args:{discussionid:s,targetstate:e?1:0}})),p=async(s,e,i)=>o("mod_forum/discussionlist/services/actions:setDiscussionLockState",async()=>t({methodname:"mod_forum_set_lock_state",args:{forumid:s,discussionid:e,targetstate:i}})),S=async s=>o("mod_forum/discussionlist/services/actions:markDiscussionRead",async()=>await(await n.performPatch("mod_forum",`/discussions/${s}`,{body:{read:!0}})).json());export{S as markDiscussionRead,p as setDiscussionLockState,u as setDiscussionSubscriptionState,m as setFavouriteDiscussionState,d as setPinDiscussionState};
