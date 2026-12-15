import{useId as a}from"react";import{Card as n}from"@moodle/lms/mod_forum/local/mds/Card";import u,{isTimedHidden as c}from"@moodle/lms/mod_forum/discussionlist/components/DiscussionBadges";import m from"@moodle/lms/mod_forum/discussionlist/components/DiscussionUnread";import{jsx as i,jsxs as l}from"react/jsx-runtime";/**
 * A single discussion in the forum discussion list.
 *
 * @module     mod_forum/discussionlist/components/DiscussionCard
 * @copyright  2026 Muhammad Arnaldo <muhammad.arnaldo@moodle.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function t({summary:r,tracked:e}){const o=a(),{discussion:s}=r,d=["mod_forum-discussioncard"];return c(s)&&d.push("mod_forum-discussioncard-timedhidden"),i("article",{className:d.join(" "),"aria-labelledby":o,children:l(n,{children:[i(u,{discussion:s}),i("h2",{className:"mod_forum-discussioncard-title",children:i("a",{id:o,href:s.urls.view,dangerouslySetInnerHTML:{__html:s.name}})}),i("div",{className:"mod_forum-discussioncard-footer",children:i(m,{unread:r.unread,tracked:e,href:s.urls.viewfirstunread??s.urls.view})})]})})}export{t as default};
