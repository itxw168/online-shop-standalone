var e=/保存|新增|添加|编辑|修改|删除|移除|清理|清空|提交|确认|确定|启用|停用|禁用|开启|发布|上传|测试|恢复|重置|下线|解除|处理|通过|驳回|收录|设为|批量|全选|分配|导入|导出|下载|备份|生成|写入|执行|允许|拒绝|撤销|上架|下架|置顶|标记|取消订单|取消审批|取消收录|取消展示|取消置顶|取消发布|取消启用|应用|上移|下移|重命名|新建|创建|复制|同步/,t=`input,textarea,select,[contenteditable="true"],.ProseMirror,.cm-editor,.admin-select,.admin-select__control,[role="switch"],button[role="switch"]`;function n(e){return[e.innerText||e.textContent||``,e.getAttribute(`title`)||``,e.getAttribute(`aria-label`)||``].join(` `).replace(/\s+/g,` `).trim()}function r(){return document.body.classList.contains(`itxw-readonly-mode`)}function i(e){return e instanceof Element?e.closest(`.itxw-readonly-scope`):null}function a(a){if(!r())return!1;let o=i(a);if(!o||!(a instanceof Element)||a.closest(`[data-readonly-allow]`))return!1;let s=a.closest(t);if(s&&o.contains(s))return!0;let c=a.closest(`label`);if(c&&o.contains(c)&&c.querySelector(`input, textarea, select`))return!0;let l=a.closest(`button, [role="button"]`);if(l&&o.contains(l)){if(l.hasAttribute(`data-readonly-block`))return!0;let t=n(l);if(t&&e.test(t))return!0}return!1}function o(){if(document.getElementById(`itxw-readonly-style`))return;let o=document.createElement(`style`);o.id=`itxw-readonly-style`,o.textContent=`
    body.itxw-readonly-mode .itxw-readonly-scope input,
    body.itxw-readonly-mode .itxw-readonly-scope textarea,
    body.itxw-readonly-mode .itxw-readonly-scope select,
    body.itxw-readonly-mode .itxw-readonly-scope [contenteditable="true"],
    body.itxw-readonly-mode .itxw-readonly-scope .ProseMirror,
    body.itxw-readonly-mode .itxw-readonly-scope .cm-editor,
    body.itxw-readonly-mode .itxw-readonly-scope .admin-select,
    body.itxw-readonly-mode .itxw-readonly-scope .admin-select__control,
    body.itxw-readonly-mode .itxw-readonly-scope [role="switch"] {
      pointer-events: none !important;
      cursor: not-allowed !important;
      opacity: 0.62 !important;
      filter: grayscale(0.25);
    }
    body.itxw-readonly-mode .itxw-readonly-scope input,
    body.itxw-readonly-mode .itxw-readonly-scope textarea,
    body.itxw-readonly-mode .itxw-readonly-scope select {
      background-color: hsl(var(--muted, 240 4.8% 95.9%)) !important;
      color: hsl(var(--muted-foreground, 240 3.8% 46.1%)) !important;
    }
    body.itxw-readonly-mode .itxw-readonly-scope .itxw-readonly-blocked {
      pointer-events: none !important;
      opacity: 0.48 !important;
      filter: grayscale(0.4);
      cursor: not-allowed !important;
    }
    body.itxw-readonly-mode .itxw-readonly-hide {
      display: none !important;
    }
  `,document.head.appendChild(o);let s=e=>{e.preventDefault(),e.stopPropagation(),typeof e.stopImmediatePropagation==`function`&&e.stopImmediatePropagation()};document.addEventListener(`click`,e=>{a(e.target)&&s(e)},!0);let c=e=>{if(!r())return;let n=e.target;if(!(n instanceof Element))return;let a=i(n);a&&n.closest(t)&&a.contains(n)&&s(e)};document.addEventListener(`beforeinput`,c,!0),document.addEventListener(`input`,c,!0),document.addEventListener(`change`,c,!0),document.addEventListener(`paste`,c,!0),document.addEventListener(`drop`,c,!0),document.addEventListener(`keydown`,a=>{if(!r())return;let o=a.target;if(!(o instanceof Element))return;let c=i(o);if(c){if(o.closest(t)&&c.contains(o))s(a);else if(a.key===`Enter`||a.key===` `){let t=o.closest(`button, [role="button"]`);t&&c.contains(t)&&!t.closest(`[data-readonly-allow]`)&&(t.hasAttribute(`data-readonly-block`)||e.test(n(t)))&&s(a)}}},!0),document.addEventListener(`focusin`,e=>{if(!r())return;let n=e.target;if(!(n instanceof HTMLElement))return;let a=i(n);a&&n.closest(t)&&a.contains(n)&&n.blur()},!0);let l=null,u=()=>{l=null;let t=r();document.querySelectorAll(`.itxw-readonly-scope button, .itxw-readonly-scope [role="button"], .itxw-readonly-scope .admin-select__control`).forEach(r=>{let i=!!r.closest(`[data-readonly-allow]`),a=t&&!i&&(r.hasAttribute(`data-readonly-block`)||e.test(n(r)));r.classList.toggle(`itxw-readonly-blocked`,a),a?r.setAttribute(`aria-disabled`,`true`):r.removeAttribute(`aria-disabled`)})},d=()=>{l===null&&(l=window.setTimeout(u,30))};new MutationObserver(d).observe(document.body,{attributes:!0,attributeFilter:[`class`],characterData:!0,childList:!0,subtree:!0}),d()}export{o as initReadonlyMode};