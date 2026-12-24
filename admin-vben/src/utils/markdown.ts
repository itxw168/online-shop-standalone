import TurndownService from '#/vendor/turndown.browser.es.js';
import { gfm } from '#/vendor/turndown-plugin-gfm.browser.es.js';
import { marked } from '#/vendor/marked.esm.js';

import { sanitizeRichHtml } from './html';

let turndownService: null | TurndownService = null;

function getTurndown(): TurndownService {
  if (!turndownService) {
    turndownService = new TurndownService({
      bulletListMarker: '-',
      codeBlockStyle: 'fenced',
      emDelimiter: '*',
      headingStyle: 'atx',
      hr: '---',
      strongDelimiter: '**',
    });
    gfm(turndownService);
  }
  return turndownService;
}

/**
 * Markdown -> 白名单富文本 HTML。
 * Marked 的结果不会被直接插入页面，必须先走 sanitizeRichHtml。
 */
export function markdownToRichHtml(value: any): string {
  const source = String(value ?? '');
  if (!source.trim()) return '';
  try {
    const html = marked.parse(source, {
      async: false,
      breaks: true,
      gfm: true,
    });
    if (typeof html !== 'string') return '';
    return sanitizeRichHtml(html);
  } catch {
    return '';
  }
}

/**
 * 已清洗富文本 -> Markdown，用于切换 Markdown 编辑模式时展示。
 * 转换结果只作为编辑器内部草稿，保存前仍会重新解析并经过白名单清洗。
 */
export function richHtmlToMarkdown(value: any): string {
  const safeHtml = sanitizeRichHtml(value);
  if (!safeHtml) return '';
  try {
    return getTurndown().turndown(safeHtml);
  } catch {
    return '';
  }
}

/**
 * 仅用于判断纯文本剪贴内容是否带有 Markdown 结构，避免把普通段落误当 Markdown。
 * 真正的转换与安全过滤始终由 markdownToRichHtml() 完成。
 */
export function looksLikeMarkdown(value: any): boolean {
  const text = String(value ?? '');
  if (!text.trim()) return false;
  return [
    /^#{1,6}\s+\S/m,
    /^[ \t]{0,3}[-*+]\s+\S/m,
    /^[ \t]{0,3}\d+[.)]\s+\S/m,
    /^[ \t]{0,3}>\s?/m,
    /```|~~~/,
    /!?\[[^\]]+\]\([^\s)]+(?:\s+"[^"]*")?\)/,
    /\*\*[^*\n]+\*\*|__[^_\n]+__/,
    /(^|[^*])\*[^*\s][^*\n]*\*(?!\*)/,
    /`[^`\n]+`/,
    /^[ \t]*\|.+\|[ \t]*$/m,
  ].some((pattern) => pattern.test(text));
}
