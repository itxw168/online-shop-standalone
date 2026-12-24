/**
 * 全局鼠标滚轮横向滚动支持
 *
 * 后台表格、列表等横向内容超出容器时，默认只能拖动底部滚动条。
 * 这里统一监听鼠标滚轮：
 * - 普通滚轮：保持浏览器原生纵向滚动，不会把页面/表格强行滚到最右侧；
 * - 鼠标位于容器底部横向滚动条区域时：普通滚轮直接横向滚动该容器；
 * - Shift + 滚轮：在鼠标所在的横向滚动容器内左右滚动；
 * - 触摸板横向滑动（deltaX）：同样支持左右滚动；
 * - 同时保留纵向滚动容器、文本输入框、Ctrl+缩放等原生行为。
 */

let initialized = false;

function isEditableTarget(target: EventTarget | null): boolean {
  if (!(target instanceof Element)) return false;
  return !!target.closest(
    'input, textarea, select, [contenteditable="true"], [contenteditable=""], [contenteditable="plaintext-only"]',
  );
}

function overflowAllowsScroll(value: string): boolean {
  return value === 'auto' || value === 'scroll' || value === 'overlay';
}

function canScrollX(el: HTMLElement): boolean {
  if (el.scrollWidth <= el.clientWidth + 1) return false;
  const style = window.getComputedStyle(el);
  return overflowAllowsScroll(style.overflowX);
}

function canMoveX(el: HTMLElement, deltaX: number): boolean {
  if (deltaX > 0) {
    return el.scrollLeft + el.clientWidth < el.scrollWidth - 1;
  }
  if (deltaX < 0) {
    return el.scrollLeft > 0;
  }
  return false;
}

/** 判断鼠标坐标是否位于元素底部的横向滚动条区域 */
function isPointOnHorizontalScrollbar(
  el: HTMLElement,
  clientX: number,
  clientY: number,
): boolean {
  if (!canScrollX(el)) return false;
  const rect = el.getBoundingClientRect();
  if (
    clientX < rect.left ||
    clientX > rect.right ||
    clientY < rect.top ||
    clientY > rect.bottom
  ) {
    return false;
  }
  const style = window.getComputedStyle(el);
  const borderTop = Number.parseFloat(style.borderTopWidth) || 0;
  const borderBottom = Number.parseFloat(style.borderBottomWidth) || 0;
  const borderLeft = Number.parseFloat(style.borderLeftWidth) || 0;
  const borderRight = Number.parseFloat(style.borderRightWidth) || 0;
  // 原生水平滚动条高度 = 元素可见高度 - 上下边框 - clientHeight（不含滚动条和边框）
  const scrollbarHeight =
    rect.height - borderTop - borderBottom - el.clientHeight;
  if (scrollbarHeight <= 0.5) return false;
  const barTop = rect.top + borderTop + el.clientHeight;
  const barBottom = rect.bottom - borderBottom;
  return (
    clientX >= rect.left + borderLeft &&
    clientX <= rect.right - borderRight &&
    clientY >= barTop - 1 &&
    clientY <= barBottom + 1
  );
}

/** 从事件目标向上查找鼠标所在的横向滚动条所属元素 */
function findHorizontalScrollbarOwner(
  target: EventTarget | null,
  clientX: number,
  clientY: number,
): HTMLElement | null {
  if (!(target instanceof Element)) return null;
  let node: HTMLElement | null =
    target instanceof HTMLElement ? target : target.parentElement;
  while (node && node !== document.body && node !== document.documentElement) {
    if (isPointOnHorizontalScrollbar(node, clientX, clientY)) return node;
    node = node.parentElement;
  }
  return null;
}

function normalizeDelta(
  delta: number,
  mode: number,
  el: HTMLElement,
  axis: 'x' | 'y',
): number {
  if (mode === 1) {
    // 行模式
    return delta * 18;
  }
  if (mode === 2) {
    // 页模式
    return delta * (axis === 'x' ? el.clientWidth : el.clientHeight);
  }
  return delta;
}

function handleWheel(event: WheelEvent) {
  if (event.defaultPrevented || event.ctrlKey || event.metaKey) return;
  if (!event.deltaX && !event.deltaY) return;
  if (isEditableTarget(event.target)) return;

  const isShiftWheel = event.shiftKey;
  const isTrackpadHorizontal =
    !isShiftWheel &&
    Math.abs(event.deltaX) > Math.abs(event.deltaY) &&
    event.deltaX !== 0;

  // 普通纵向滚轮：完全交给浏览器原生处理，避免影响页面上下滚动
  if (!isShiftWheel && !isTrackpadHorizontal) {
    // 鼠标悬停在底部横向滚动条区域时，允许普通滚轮直接横向滚动该容器
    if (event.deltaY) {
      const barOwner = findHorizontalScrollbarOwner(
        event.target,
        event.clientX,
        event.clientY,
      );
      if (barOwner) {
        const delta = normalizeDelta(event.deltaY, event.deltaMode, barOwner, 'x');
        if (delta && canMoveX(barOwner, delta)) {
          const before = barOwner.scrollLeft;
          barOwner.scrollLeft += delta;
          if (barOwner.scrollLeft !== before) {
            event.preventDefault();
            return;
          }
        }
      }
    }

    const root = document.scrollingElement as HTMLElement | null;
    // 仅当页面本身只有横向溢出、没有纵向滚动时，才让普通滚轮横向滚动
    if (
      event.deltaY &&
      root &&
      root.scrollWidth > root.clientWidth + 1 &&
      root.scrollHeight <= root.clientHeight + 1
    ) {
      const delta = normalizeDelta(event.deltaY, event.deltaMode, root, 'x');
      if (delta && canMoveX(root, delta)) {
        const before = root.scrollLeft;
        root.scrollLeft += delta;
        if (root.scrollLeft !== before) {
          event.preventDefault();
        }
      }
    }
    return;
  }

  const startNode =
    event.target instanceof Element
      ? event.target
      : (event.target as Node | null)?.parentElement;
  if (!startNode) return;

  // Shift + 滚轮或触摸板横向滑动：在最近的横向滚动容器内左右滚动
  const rawHorizontalDelta = isShiftWheel
    ? (Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY)
    : event.deltaX;

  let node: HTMLElement | null =
    startNode instanceof HTMLElement ? startNode : startNode.parentElement;

  while (node && node !== document.body && node !== document.documentElement) {
    if (canScrollX(node)) {
      const delta = normalizeDelta(rawHorizontalDelta, event.deltaMode, node, 'x');
      if (delta && canMoveX(node, delta)) {
        const before = node.scrollLeft;
        node.scrollLeft += delta;
        if (node.scrollLeft !== before) {
          event.preventDefault();
        }
        return;
      }
      // 当前容器横向已到边界，不拦截，继续尝试外层或交给浏览器
    }
    node = node.parentElement;
  }

  // 页面本身支持横向滚动时，也响应 Shift + 滚轮 / 横向滑动
  const root = document.scrollingElement as HTMLElement | null;
  if (root && root.scrollWidth > root.clientWidth + 1) {
    const delta = normalizeDelta(rawHorizontalDelta, event.deltaMode, root, 'x');
    if (delta && canMoveX(root, delta)) {
      const before = root.scrollLeft;
      root.scrollLeft += delta;
      if (root.scrollLeft !== before) {
        event.preventDefault();
      }
    }
  }
}

export function initGlobalWheelScroll() {
  if (initialized || typeof window === 'undefined') return;
  initialized = true;
  document.addEventListener('wheel', handleWheel, { passive: false });
}
