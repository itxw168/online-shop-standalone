/**
 * 全局自定义悬浮提示
 * 接管所有原生 title 属性，使用与后台风格一致的圆角提示框，
 * 避免浏览器默认的黑色长方形提示过于生硬。
 * 对于被截断的文本（truncate / line-clamp），仅在内容确实被裁剪时才显示完整内容。
 */

const TIP_ID = 'vben-global-tooltip';
let tipEl: HTMLDivElement | null = null;
let currentTarget: HTMLElement | null = null;
let showTimer: ReturnType<typeof setTimeout> | null = null;

function ensureStyle() {
  if (document.getElementById(`${TIP_ID}-style`)) return;
  const style = document.createElement('style');
  style.id = `${TIP_ID}-style`;
  style.textContent = `
    #${TIP_ID} {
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
    html.dark #${TIP_ID} {
      color: #e2e8f0;
      background: linear-gradient(180deg, rgba(51, 65, 85, 0.97) 0%, rgba(30, 41, 59, 0.97) 100%);
      border-color: rgba(148, 163, 184, 0.26);
      box-shadow: 0 14px 30px -10px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(15, 23, 42, 0.35);
    }
    #${TIP_ID}.is-visible {
      opacity: 1;
      transform: translateY(0) scale(1);
    }
  `;
  document.head.appendChild(style);
}

function ensureTip() {
  ensureStyle();
  if (!tipEl) {
    tipEl = document.createElement('div');
    tipEl.id = TIP_ID;
    tipEl.setAttribute('role', 'tooltip');
    document.body.appendChild(tipEl);
  }
  return tipEl;
}

function hideTip() {
  if (showTimer) {
    clearTimeout(showTimer);
    showTimer = null;
  }
  if (tipEl) {
    tipEl.classList.remove('is-visible');
  }
  if (currentTarget) {
    const original = currentTarget.dataset.vbenTitle;
    if (original !== undefined && !currentTarget.hasAttribute('title')) {
      currentTarget.setAttribute('title', original);
    }
    delete currentTarget.dataset.vbenTitle;
    currentTarget = null;
  }
}

function positionTip(el: HTMLElement, target: HTMLElement) {
  const rect = target.getBoundingClientRect();
  const pad = 8;
  el.style.left = '0px';
  el.style.top = '0px';
  const tipRect = el.getBoundingClientRect();
  let left = rect.left + rect.width / 2 - tipRect.width / 2;
  left = Math.max(pad, Math.min(left, window.innerWidth - tipRect.width - pad));
  let top = rect.bottom + 8;
  if (top + tipRect.height > window.innerHeight - pad) {
    top = rect.top - tipRect.height - 8;
  }
  if (top < pad) top = pad;
  el.style.left = `${Math.round(left)}px`;
  el.style.top = `${Math.round(top)}px`;
}

function showTip(target: HTMLElement, text: string) {
  const el = ensureTip();
  el.textContent = text;
  el.style.left = '-9999px';
  el.style.top = '-9999px';
  el.classList.add('is-visible');
  requestAnimationFrame(() => {
    if (currentTarget === target) {
      positionTip(el, target);
    }
  });
}

function findTitleTarget(event: Event): HTMLElement | null {
  const start = event.target as HTMLElement | null;
  if (!start || typeof start.closest !== 'function') return null;
  return start.closest<HTMLElement>('[title]');
}

/** 是否为可能被截断的文本元素（单行省略 / 多行省略 / 显式标记） */
function isClampTarget(el: HTMLElement) {
  if (el.hasAttribute('data-tip-truncate')) return true;
  const cls =
    typeof el.className === 'string' ? el.className : el.getAttribute('class') || '';
  return (
    /(^|\s)truncate(\s|$)/.test(cls) || /(^|\s)line-clamp-\d+(\s|$)/.test(cls)
  );
}

/** 内容是否确实被裁剪（过长被阻断） */
function isTruncated(el: HTMLElement) {
  // 行内元素或不可测量元素无法通过尺寸判断，保持显示避免误伤
  if (el.clientWidth === 0 && el.clientHeight === 0) return true;
  const style = window.getComputedStyle(el);
  const clamp = style.getPropertyValue('-webkit-line-clamp');
  if (clamp && clamp !== 'none') {
    return el.scrollHeight > el.clientHeight + 1;
  }
  const clipX = style.overflowX === 'hidden' || style.overflowX === 'clip';
  const clipY = style.overflowY === 'hidden' || style.overflowY === 'clip';
  return (
    (clipX && el.scrollWidth > el.clientWidth + 1) ||
    (clipY && el.scrollHeight > el.clientHeight + 1)
  );
}

function onMouseOver(event: Event) {
  const target = findTitleTarget(event);
  if (!target || target === currentTarget) return;
  const text = target.getAttribute('title') || '';
  if (!text.trim()) return;
  if (currentTarget) {
    hideTip();
  }
  currentTarget = target;
  target.dataset.vbenTitle = text;
  target.removeAttribute('title');
  // 被截断的文本列只有在内容确实超出被裁剪时才显示完整内容预览
  if (isClampTarget(target) && !isTruncated(target)) {
    return;
  }
  if (showTimer) clearTimeout(showTimer);
  showTimer = setTimeout(() => {
    showTimer = null;
    if (currentTarget === target && target.isConnected) {
      showTip(target, text);
    }
  }, 120);
}

function onMouseOut(event: Event) {
  if (!currentTarget) return;
  const related = (event as MouseEvent).relatedTarget as Node | null;
  if (related && currentTarget.contains(related)) return;
  hideTip();
}

export function initGlobalTooltip() {
  if (typeof document === 'undefined') return;
  if ((window as any).__vbenTooltipInited) return;
  (window as any).__vbenTooltipInited = true;
  ensureStyle();
  document.addEventListener('mouseover', onMouseOver, true);
  document.addEventListener('mouseout', onMouseOut, true);
  document.addEventListener('mousedown', hideTip, true);
  document.addEventListener('touchstart', hideTip, true);
  window.addEventListener('scroll', hideTip, true);
  window.addEventListener('blur', hideTip);
}
