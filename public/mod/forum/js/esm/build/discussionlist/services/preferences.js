import{withPending as s}from"./pending";import{fetchOne as o}from"@moodle/lms/core/ajax";/**
 * Discussion list preference services.
 *
 * @module     mod_forum/discussionlist/services/preferences
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const c={lastpost:{desc:1,asc:2},created:{desc:3,asc:4},replies:{desc:5,asc:6},discussion:{desc:7,asc:8},starter:{desc:9,asc:10},group:{desc:11,asc:12}},n=async(e,r)=>s("mod_forum/discussionlist/services/preferences:saveSortPreference",async()=>{await o({methodname:"core_user_update_user_preferences",args:{preferences:[{type:"forum_discussionlistsortorder",value:String(c[e][r])}]}})});export{n as saveSortPreference};
