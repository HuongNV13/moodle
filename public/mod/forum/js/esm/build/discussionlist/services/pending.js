import r from"@moodle/lms/core/pending";/**
 * Pending helper shared by the discussion list services.
 *
 * @module     mod_forum/discussionlist/services/pending
 * @copyright  2026 Phung Vo Anh <phung.voanh@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */const o=async(n,e)=>{const i=new r(n);try{return await e()}finally{i.resolve()}};export{o as withPending};
