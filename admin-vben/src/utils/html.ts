function escapeHtmlText(text: string) {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

export function hasRichHtmlTags(value: any): boolean {
  return /<\/?[a-z][^>]*>/i.test(String(value ?? ''));
}

const RICH_ALLOWED_TAGS = new Set([
  'p',
  'div',
  'br',
  'strong',
  'b',
  'em',
  'i',
  'u',
  's',
  'del',
  'ul',
  'ol',
  'li',
  'h1',
  'h2',
  'h3',
  'h4',
  'h5',
  'h6',
  'blockquote',
  'a',
  'hr',
  'code',
  'pre',
  'table',
  'thead',
  'tbody',
  'tfoot',
  'tr',
  'th',
  'td',
  'img',
]);

const RICH_BLOCK_SELECTOR =
  'p,div,ul,ol,li,h1,h2,h3,h4,h5,h6,blockquote,pre,table,hr';

const RICH_INLINE_CONTAINERS = new Set([
  'p',
  'h1',
  'h2',
  'h3',
  'h4',
  'h5',
  'h6',
  'strong',
  'b',
  'em',
  'i',
  'u',
  's',
  'del',
]);

// 没有可保留正文语义的危险节点连同子树一起丢弃。
const RICH_DROP_TAGS = new Set([
  'script',
  'style',
  'iframe',
  'object',
  'embed',
  'svg',
  'math',
  'template',
  'noscript',
  'link',
  'meta',
  'base',
  'title',
  'head',
  'frame',
  'frameset',
  'applet',
]);

function isSafeRichHref(raw: string): boolean {
  const href = raw.trim();
  if (!href) return false;
  const probe = href
    .replace(/[\u0000-\u0020\u007f]+/g, '')
    .replace(/\\/g, '/');
  if (!probe || probe.startsWith('//')) return false;
  if (/^(?:https?:\/\/|mailto:)/i.test(probe)) return true;
  // 其它带协议头的地址（javascript:、data:、vbscript: 等）全部拒绝。
  if (/^[a-z][a-z0-9+.-]*:/i.test(probe)) return false;
  // 不带协议的站内相对地址。
  return true;
}

function isSafeRichImageSrc(raw: string): boolean {
  return !/^mailto:/i.test(raw.trim()) && isSafeRichHref(raw);
}

function appendSanitizedChildren(source: Node, target: Node, doc: Document) {
  for (const child of Array.from(source.childNodes)) {
    appendSanitizedNode(child, target, doc);
  }
}

function appendSanitizedNode(source: Node, target: Node, doc: Document) {
  if (source.nodeType === 3) {
    target.appendChild(doc.createTextNode(source.nodeValue ?? ''));
    return;
  }
  if (source.nodeType !== 1) return;

  const element = source as Element;
  const tag = element.tagName.toLowerCase();
  if (RICH_DROP_TAGS.has(tag)) return;

  if (tag === 'img') {
    const src = (element.getAttribute('src') ?? '').trim();
    if (!isSafeRichImageSrc(src)) return;
    const image = doc.createElement('img');
    image.setAttribute('src', src.replace(/[\u0000-\u001f\u007f]+/g, ''));
    image.setAttribute('alt', (element.getAttribute('alt') ?? '').replace(/\s+/g, ' ').trim().slice(0, 200));
    image.setAttribute('loading', 'lazy');
    image.setAttribute('referrerpolicy', 'no-referrer');
    target.appendChild(image);
    return;
  }
  if (tag === 'hr') {
    target.appendChild(doc.createElement('hr'));
    return;
  }

  if (tag === 'a') {
    const href = (element.getAttribute('href') ?? '').trim();
    if (!isSafeRichHref(href)) {
      appendSanitizedChildren(element, target, doc);
      return;
    }
    const anchor = doc.createElement('a');
    anchor.setAttribute('href', href.replace(/[\u0000-\u001f\u007f]+/g, ''));
    anchor.setAttribute('target', '_blank');
    anchor.setAttribute('rel', 'noopener noreferrer nofollow');
    appendSanitizedChildren(element, anchor, doc);
    target.appendChild(anchor);
    return;
  }

  if (!RICH_ALLOWED_TAGS.has(tag)) {
    // span 等未知/仅用于携带样式的标签只保留正文。
    appendSanitizedChildren(element, target, doc);
    return;
  }

  const clean = doc.createElement(tag);
  if (tag !== 'br') {
    appendSanitizedChildren(element, clean, doc);
    // 浏览器从 contenteditable 删除/替换标题整段内容时，可能形成
    // <h3><p>…</p></h3> 或 <p><strong><div>…</div></strong></p>
    // 这样的无效嵌套。去掉外层装饰，把已清洗的子节点提升到外层。
    if (
      RICH_INLINE_CONTAINERS.has(tag) &&
      clean.querySelector(RICH_BLOCK_SELECTOR)
    ) {
      while (clean.firstChild) {
        target.appendChild(clean.firstChild);
      }
      return;
    }
  }
  if (
    ['div', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p'].includes(tag) &&
    !clean.textContent?.trim() &&
    clean.children.length === 0 &&
    !clean.querySelector('br')
  ) {
    return;
  }
  target.appendChild(clean);
}

/**
 * 富文本白名单清洗：只保留语义标签，去掉全部 style/class/on* 、
 * 外部图片、脚本和危险链接。粘贴与回填编辑器模型前都必须经过这里。
 */
export function sanitizeRichHtml(value: any): string {
  const html = String(value ?? '');
  if (!html.trim()) return '';
  if (typeof DOMParser === 'undefined' || typeof document === 'undefined') {
    return escapeHtmlText(html);
  }
  const parsed = new DOMParser().parseFromString(html, 'text/html');
  // 使用解析得到的惰性文档构建节点，避免在过滤不可信 img 时提前发起网络请求。
  const holder = parsed.createElement('div');
  appendSanitizedChildren(parsed.body, holder, parsed);
  return holder.innerHTML;
}

/** 将数组或纯文本内容转换为适合富文本编辑器展示的 HTML */
export function toRichHtml(value: any): string {
  if (Array.isArray(value)) {
    return value
      .map((line) => `<p>${escapeHtmlText(String(line ?? '')) || '<br>'}</p>`)
      .join('');
  }
  const text = String(value ?? '');
  if (!text.trim()) return '';
  if (hasRichHtmlTags(text)) {
    return sanitizeRichHtml(text);
  }
  return text
    .split(/\r?\n/)
    .map((line) => `<p>${escapeHtmlText(line) || '<br>'}</p>`)
    .join('');
}

/** 将富文本 HTML 转为单行纯文本，用于列表预览、搜索与详情文本展示 */
export function stripHtml(value: any): string {
  const html = String(value ?? '');
  if (!html) return '';
  const withBreaks = html
    .replace(/<\s*br\s*\/?\s*>/gi, '\n')
    .replace(/<\s*\/\s*(p|div|li|h[1-4]|blockquote)\s*>/gi, '\n');
  const text = withBreaks.replace(/<[^>]+>/g, '');
  return text
    .replace(/&nbsp;/gi, ' ')
    .replace(/&amp;/gi, '&')
    .replace(/&lt;/gi, '<')
    .replace(/&gt;/gi, '>')
    .replace(/&quot;/gi, '"')
    .replace(/&#39;/gi, "'")
    .replace(/\s+/g, ' ')
    .trim();
}
