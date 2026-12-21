import{useEffect as m,useState as c}from"react";import{Tag as a}from"@moodlehq/design-system";import{getString as o}from"@moodle/lms/core/stringUtils";import{jsx as p}from"react/jsx-runtime";/**
 * The unread post count of a discussion card, as a link to the first unread post.
 *
 * @module     mod_forum/discussionlist/components/DiscussionUnread
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function d({unread:n,tracked:s,href:u}){const[e,i]=c(null),t=s&&n>0;return m(()=>{if(!t)return;let r=!1;return Promise.all([o("unreadcount","mod_forum",n),n===1?o("unreadpostsone","mod_forum"):o("unreadpostsnumber","mod_forum",n)]).then(([l,f])=>{r||i({count:n,content:l,name:f})}),()=>{r=!0}},[t,n]),!t||e?.count!==n?null:p(a,{type:"link",href:u,content:e.content,"aria-label":e.name})}export{d as default};
