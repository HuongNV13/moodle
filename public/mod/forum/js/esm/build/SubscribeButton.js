import{jsx as t,jsxs as c}from"react/jsx-runtime";/**
 * Toggle button to subscribe or unsubscribe, with an optional visible label.
 *
 * The component only displays the state. The caller handles the click and passes translated strings.
 *
 * The state is announced through aria-pressed, so the label and the accessible name must stay the same
 * in both states, for example "Subscribe". Do not change them to "Unsubscribe" when selected.
 *
 * @module     mod_forum/SubscribeButton
 * @copyright  2026 Huong Nguyen <huongnv13@gmail.com>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */function b({selected:e=!1,icon:o,selectedIcon:s,iconPosition:n="start",label:a,className:l,...u}){const i=["mds-favourite-button",e?"mds-favourite-button--selected":null,"mod_forum-subscribebutton",a===void 0?null:"mod_forum-subscribebutton--labelled",l].filter(Boolean).join(" "),r=t("span",{className:"mod_forum-subscribebutton__icon","aria-hidden":"true",children:e?s??o??t("i",{className:"fa-solid fa-bell"}):o??t("i",{className:"fa-regular fa-bell"})});return c("button",{...u,type:"button",className:i,"aria-pressed":e,children:[n==="start"?r:null,a,n==="end"?r:null]})}export{b as default};
