/**
 * 全局只读模式：
 * 当非超级管理员账号仅拥有当前模块的「查看」权限时，页面内容整体进入只读状态。
 * - 输入框、下拉框、开关、富文本等控件灰显并禁止交互；
 * - 编辑/新增/删除/保存/清理等操作按钮拦截并灰显；
 * - 保留搜索、筛选、刷新、查看、预览、分页、切换标签等只读交互。
 * 后端同时进行权限校验与敏感数据脱敏，此脚本仅负责前端交互与视觉提示。
 */
const BLOCK_BUTTON_RE =
  /保存|新增|添加|编辑|修改|删除|移除|清理|清空|提交|确认|确定|启用|停用|禁用|开启|发布|上传|测试|恢复|重置|下线|解除|处理|通过|驳回|收录|设为|批量|全选|分配|导入|导出|下载|备份|生成|写入|执行|允许|拒绝|撤销|上架|下架|置顶|标记|取消订单|取消审批|取消收录|取消展示|取消置顶|取消发布|取消启用|应用|上移|下移|重命名|新建|创建|复制|同步/;

const FORM_SELECTOR = [
  'input',
  'textarea',
  'select',
  '[contenteditable="true"]',
  '.ProseMirror',
  '.cm-editor',
  '.admin-select',
  '.admin-select__control',
  '[role="switch"]',
  'button[role="switch"]',
].join(',');

function buttonLabel(el: Element): string {
  return [
    (el as HTMLElement).innerText || el.textContent || '',
    el.getAttribute('title') || '',
    el.getAttribute('aria-label') || '',
  ]
    .join(' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function isReadonlyActive(): boolean {
  return document.body.classList.contains('itxw-readonly-mode');
}

function inReadonlyScope(target: EventTarget | null): HTMLElement | null {
  if (!(target instanceof Element)) return null;
  return target.closest('.itxw-readonly-scope') as HTMLElement | null;
}

function shouldBlockClick(target: EventTarget | null): boolean {
  if (!isReadonlyActive()) return false;
  const scope = inReadonlyScope(target);
  if (!scope || !(target instanceof Element)) return false;
  // 账号自身安全设置（如 2FA 绑定/关闭）属于只读例外，通过 data-readonly-allow 放行
  if (target.closest('[data-readonly-allow]')) return false;

  const formEl = target.closest(FORM_SELECTOR);
  if (formEl && scope.contains(formEl)) return true;

  const label = target.closest('label');
  if (label && scope.contains(label) && label.querySelector('input, textarea, select')) {
    return true;
  }

  const btn = target.closest('button, [role="button"]');
  if (btn && scope.contains(btn)) {
    if (btn.hasAttribute('data-readonly-block')) return true;
    const text = buttonLabel(btn);
    if (text && BLOCK_BUTTON_RE.test(text)) return true;
  }
  return false;
}

export function initReadonlyMode() {
  if (document.getElementById('itxw-readonly-style')) return;

  const style = document.createElement('style');
  style.id = 'itxw-readonly-style';
  style.textContent = `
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
  `;
  document.head.appendChild(style);

  const blockEvent = (event: Event) => {
    event.preventDefault();
    event.stopPropagation();
    if (typeof event.stopImmediatePropagation === 'function') {
      event.stopImmediatePropagation();
    }
  };

  document.addEventListener(
    'click',
    (event) => {
      if (shouldBlockClick(event.target)) blockEvent(event);
    },
    true,
  );

  const blockFormEvent = (event: Event) => {
    if (!isReadonlyActive()) return;
    const target = event.target;
    if (!(target instanceof Element)) return;
    const scope = inReadonlyScope(target);
    if (!scope) return;
    if (target.closest(FORM_SELECTOR) && scope.contains(target)) {
      blockEvent(event);
    }
  };
  document.addEventListener('beforeinput', blockFormEvent, true);
  document.addEventListener('input', blockFormEvent, true);
  document.addEventListener('change', blockFormEvent, true);
  document.addEventListener('paste', blockFormEvent, true);
  document.addEventListener('drop', blockFormEvent, true);

  document.addEventListener(
    'keydown',
    (event) => {
      if (!isReadonlyActive()) return;
      const target = event.target;
      if (!(target instanceof Element)) return;
      const scope = inReadonlyScope(target);
      if (!scope) return;
      if (target.closest(FORM_SELECTOR) && scope.contains(target)) {
        blockEvent(event);
        return;
      }
      if (event.key === 'Enter' || event.key === ' ') {
        const btn = target.closest('button, [role="button"]');
        if (
          btn &&
          scope.contains(btn) &&
          !btn.closest('[data-readonly-allow]') &&
          (btn.hasAttribute('data-readonly-block') || BLOCK_BUTTON_RE.test(buttonLabel(btn)))
        ) {
          blockEvent(event);
        }
      }
    },
    true,
  );

  document.addEventListener(
    'focusin',
    (event) => {
      if (!isReadonlyActive()) return;
      const target = event.target;
      if (!(target instanceof HTMLElement)) return;
      const scope = inReadonlyScope(target);
      if (!scope) return;
      if (target.closest(FORM_SELECTOR) && scope.contains(target)) {
        target.blur();
      }
    },
    true,
  );

  let scanTimer: null | number = null;
  const scanButtons = () => {
    scanTimer = null;
    const active = isReadonlyActive();
    document
      .querySelectorAll(
        '.itxw-readonly-scope button, .itxw-readonly-scope [role="button"], .itxw-readonly-scope .admin-select__control',
      )
      .forEach((el) => {
        const allowed = Boolean(el.closest('[data-readonly-allow]'));
        const blocked =
          active &&
          !allowed &&
          (el.hasAttribute('data-readonly-block') || BLOCK_BUTTON_RE.test(buttonLabel(el)));
        el.classList.toggle('itxw-readonly-blocked', blocked);
        if (blocked) {
          el.setAttribute('aria-disabled', 'true');
        } else {
          el.removeAttribute('aria-disabled');
        }
      });
  };
  const scheduleScan = () => {
    if (scanTimer !== null) return;
    scanTimer = window.setTimeout(scanButtons, 30);
  };
  const observer = new MutationObserver(scheduleScan);
  observer.observe(document.body, {
    attributes: true,
    attributeFilter: ['class'],
    characterData: true,
    childList: true,
    subtree: true,
  });
  scheduleScan();
}
