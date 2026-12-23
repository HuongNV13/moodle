import{Alert as o}from"@moodlehq/design-system";import{jsx as e}from"react/jsx-runtime";/**
 * The notices shown above the forum discussion list.
 *
 * Renders the notices array of the discussion list route response (cut-off, throttling, group, Q&A and
 * each-user notices) with the MDS Alert component.
 *
 * @module     mod_forum/discussionlist/components/Notices
 * @copyright  2026 Aya Saad <aya.saad@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function t({notices:i}){return i.length===0?null:e("div",{className:"mod_forum-discussionlist-notices",children:i.map(s=>e(o,{className:`mod_forum-discussionlist-notice-${s.kind}`,type:s.type,message:s.message,isDismissible:!1},s.kind))})}export{t as default};
