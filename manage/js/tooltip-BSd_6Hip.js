var e=`vben-global-tooltip`,t=null,n=null,r=null;function i(){if(document.getElementById(`${e}-style`))return;let t=document.createElement(`style`);t.id=`${e}-style`,t.textContent=`
    #${e} {
      position: fixed;
      z-index: 2147483000;
      max-width: 360px;
      padding: 8px 12px;
      border-radius: 10px;
      font-size: 12.5px;
      line-height: 1.6;
      font-weight: 400;
      letter-spacing: 0.01em;
      color: #1e293b;
      background: linear-gradient(180deg, #eef2f6 0%, #e2e8f0 100%);
      border: 1px solid rgba(100, 116, 139, 0.28);
      box-shadow: 0 12px 28px -12px rgba(15, 23, 42, 0.38), 0 2px 6px rgba(15, 23, 42, 0.08);
      backdrop-filter: blur(8px);
      -webkit-backdrop-filter: blur(8px);
      pointer-events: none;
      opacity: 0;
      transform: translateY(4px) scale(0.98);
      transition: opacity 0.14s ease, transform 0.14s ease;
      white-space: pre-wrap;
      word-break: break-word;
      overflow-wrap: anywhere;
      text-align: left;
      font-family: inherit;
    }
    html.dark #${e} {
      color: #e2e8f0;
      background: linear-gradient(180deg, rgba(51, 65, 85, 0.97) 0%, rgba(30, 41, 59, 0.97) 100%);
      border-color: rgba(148, 163, 184, 0.26);
      box-shadow: 0 14px 30px -10px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(15, 23, 42, 0.35);
    }
    #${e}.is-visible {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  `,document.head.appendChild(t)}function a(){return i(),t||(t=document.createElement(`div`),t.id=e,t.setAttribute(`role`,`tooltip`),document.body.appendChild(t)),t}function o(){if(r&&(clearTimeout(r),r=null),t&&t.classList.remove(`is-visible`),n){let e=n.dataset.vbenTitle;e!==void 0&&!n.hasAttribute(`title`)&&n.setAttribute(`title`,e),delete n.dataset.vbenTitle,n=null}}function s(e,t){let n=t.getBoundingClientRect();e.style.left=`0px`,e.style.top=`0px`;let r=e.getBoundingClientRect(),i=n.left+n.width/2-r.width/2;i=Math.max(8,Math.min(i,window.innerWidth-r.width-8));let a=n.bottom+8;a+r.height>window.innerHeight-8&&(a=n.top-r.height-8),a<8&&(a=8),e.style.left=`${Math.round(i)}px`,e.style.top=`${Math.round(a)}px`}function c(e,t){let r=a();r.textContent=t,r.style.left=`-9999px`,r.style.top=`-9999px`,r.classList.add(`is-visible`),requestAnimationFrame(()=>{n===e&&s(r,e)})}function l(e){let t=e.target;return!t||typeof t.closest!=`function`?null:t.closest(`[title]`)}function u(e){if(e.hasAttribute(`data-tip-truncate`))return!0;let t=typeof e.className==`string`?e.className:e.getAttribute(`class`)||``;return/(^|\s)truncate(\s|$)/.test(t)||/(^|\s)line-clamp-\d+(\s|$)/.test(t)}function d(e){if(e.clientWidth===0&&e.clientHeight===0)return!0;let t=window.getComputedStyle(e),n=t.getPropertyValue(`-webkit-line-clamp`);if(n&&n!==`none`)return e.scrollHeight>e.clientHeight+1;let r=t.overflowX===`hidden`||t.overflowX===`clip`,i=t.overflowY===`hidden`||t.overflowY===`clip`;return r&&e.scrollWidth>e.clientWidth+1||i&&e.scrollHeight>e.clientHeight+1}function f(e){let t=l(e);if(!t||t===n)return;let i=t.getAttribute(`title`)||``;i.trim()&&(n&&o(),n=t,t.dataset.vbenTitle=i,t.removeAttribute(`title`),(!u(t)||d(t))&&(r&&clearTimeout(r),r=setTimeout(()=>{r=null,n===t&&t.isConnected&&c(t,i)},120)))}function p(e){if(!n)return;let t=e.relatedTarget;t&&n.contains(t)||o()}function m(){typeof document<`u`&&(window.__vbenTooltipInited||(window.__vbenTooltipInited=!0,i(),document.addEventListener(`mouseover`,f,!0),document.addEventListener(`mouseout`,p,!0),document.addEventListener(`mousedown`,o,!0),document.addEventListener(`touchstart`,o,!0),window.addEventListener(`scroll`,o,!0),window.addEventListener(`blur`,o)))}export{m as initGlobalTooltip};