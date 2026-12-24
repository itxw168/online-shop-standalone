<script lang="ts" setup>
import { nextTick, onMounted, ref, watch } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { hasRichHtmlTags, sanitizeRichHtml } from '#/utils/html';
import {
  looksLikeMarkdown,
  markdownToRichHtml,
  richHtmlToMarkdown,
} from '#/utils/markdown';

defineOptions({ name: 'RichTextEditor' });

const props = withDefaults(
  defineProps<{
    minHeight?: string;
    modelValue?: string;
    placeholder?: string;
  }>(),
  {
    minHeight: '160px',
    modelValue: '',
    placeholder: '请输入内容...',
  },
);

const emit = defineEmits<{ 'update:modelValue': [string] }>();

const editorRef = ref<HTMLDivElement | null>(null);
const markdownRef = ref<HTMLTextAreaElement | null>(null);
const mode = ref<'markdown' | 'rich'>('rich');
const markdownSource = ref('');
let lastEmitted = '';

function syncFromModel() {
  const value = String(props.modelValue || '');
  if (mode.value === 'markdown') {
    if (value === lastEmitted) return;
    markdownSource.value = richHtmlToMarkdown(value);
    return;
  }
  const el = editorRef.value;
  if (!el) return;
  if (document.activeElement === el && value === lastEmitted) return;
  const normalized = normalizeHtml(value);
  if (el.innerHTML !== normalized) {
    el.innerHTML = normalized;
  }
}

function normalizeHtml(value: string) {
  const v = value || '';
  if (!v) return '';
  // 纯文本内容转为段落，便于富文本编辑器展示
  if (!hasRichHtmlTags(v)) {
    return sanitizeRichHtml(v
      .split(/\r?\n/)
      .map((line) => `<p>${escapeHtml(line) || '<br>'}</p>`)
      .join(''));
  }
  return sanitizeRichHtml(v);
}

function escapeHtml(text: string) {
  return text
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;');
}

function onInput() {
  const html = editorRef.value?.innerHTML || '';
  const sanitized = sanitizeRichHtml(html);
  const cleaned = sanitized === '<br>' ? '' : sanitized;
  lastEmitted = cleaned;
  emit('update:modelValue', cleaned);
}

function onBlur() {
  const el = editorRef.value;
  if (!el) return;
  const sanitized = sanitizeRichHtml(el.innerHTML);
  if (el.innerHTML !== sanitized) {
    el.innerHTML = sanitized;
  }
}

function onPaste(event: ClipboardEvent) {
  const clipboard = event.clipboardData;
  if (!clipboard) return;
  const html = clipboard.getData('text/html') || '';
  const text = clipboard.getData('text/plain') || '';
  let clean = '';
  // 来源同时带 text/html 和 text/plain 时，优先识别剪贴板里的 Markdown 源文。
  // 例如从 Markdown 回复或代码块复制，text/html 往往只是带样式 <span>/<pre>。
  if (looksLikeMarkdown(text)) {
    clean = markdownToRichHtml(text);
  }
  if (!clean.trim() && html) {
    clean = sanitizeRichHtml(html);
  }
  if (!clean.trim()) {
    if (!text) return;
    clean = escapeHtml(text).replace(/\r\n|\r|\n/g, '<br>');
  }
  event.preventDefault();
  document.execCommand('insertHTML', false, clean);
  const el = editorRef.value;
  if (el) {
    // execCommand 在标题内部插入整段富文本时可能留下 <h3><p>…</p></h3>。
    // 清洗器会拆掉这类无效嵌套，此时重建一次 DOM，避免编辑器继续沿用坏结构。
    const normalized = sanitizeRichHtml(el.innerHTML);
    if (normalized !== el.innerHTML) {
      el.innerHTML = normalized;
      const range = document.createRange();
      range.selectNodeContents(el);
      range.collapse(false);
      const selection = window.getSelection();
      if (selection) {
        selection.removeAllRanges();
        selection.addRange(range);
      }
    }
  }
  onInput();
}

function switchToMarkdown() {
  if (mode.value === 'markdown') return;
  const el = editorRef.value;
  const html = sanitizeRichHtml(el ? el.innerHTML : String(props.modelValue || ''));
  markdownSource.value = richHtmlToMarkdown(html);
  mode.value = 'markdown';
  nextTick(() => {
    const textarea = markdownRef.value;
    textarea?.focus();
    textarea?.setSelectionRange(textarea.value.length, textarea.value.length);
  });
}

function switchToRich() {
  if (mode.value === 'rich') return;
  mode.value = 'rich';
  nextTick(syncFromModel);
}

function onMarkdownInput(event: Event) {
  markdownSource.value = (event.target as HTMLTextAreaElement).value;
  const html = markdownToRichHtml(markdownSource.value);
  lastEmitted = html;
  emit('update:modelValue', html);
}

function onDrop(event: DragEvent) {
  const transfer = event.dataTransfer;
  if (!transfer) return;
  event.preventDefault();
  const text = transfer.getData('text/plain') || '';
  if (!text) return;
  const caretRangeFromPoint = (document as any).caretRangeFromPoint;
  if (typeof caretRangeFromPoint === 'function') {
    const range = caretRangeFromPoint.call(document, event.clientX, event.clientY);
    const selection = window.getSelection();
    if (range && selection) {
      selection.removeAllRanges();
      selection.addRange(range);
    }
  }
  document.execCommand('insertText', false, text);
  onInput();
}

function exec(command: string, value?: string) {
  const el = editorRef.value;
  if (!el) return;
  el.focus();
  try {
    // 尽量让浏览器输出 <strong>/<em>/<h3> 等语义标签，而不是内联 style。
    document.execCommand('styleWithCSS', false, 'false');
  } catch {
    // 旧浏览器不支持时忽略。
  }
  document.execCommand(command, false, value);
  onInput();
}

function formatBlock(tag: string) {
  exec('formatBlock', tag);
}

function insertLink() {
  const url = window.prompt('请输入链接地址（https:// 开头）');
  if (!url) return;
  exec('createLink', url);
}

function clearFormat() {
  const el = editorRef.value;
  if (!el) return;
  el.focus();
  document.execCommand('removeFormat');
  formatBlock('p');
  onInput();
}

const tools = [
  { icon: 'lucide:bold', title: '加粗', run: () => exec('bold') },
  { icon: 'lucide:italic', title: '斜体', run: () => exec('italic') },
  { icon: 'lucide:underline', title: '下划线', run: () => exec('underline') },
  { icon: 'lucide:heading-2', title: '小标题', run: () => formatBlock('h3') },
  { icon: 'lucide:list', title: '无序列表', run: () => exec('insertUnorderedList') },
  { icon: 'lucide:list-ordered', title: '有序列表', run: () => exec('insertOrderedList') },
  { icon: 'lucide:link', title: '插入链接', run: () => insertLink() },
  { icon: 'lucide:eraser', title: '清除格式', run: () => clearFormat() },
];

onMounted(syncFromModel);
watch(() => props.modelValue, syncFromModel);
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-border bg-background focus-within:border-primary">
    <div class="flex flex-wrap items-center gap-0.5 border-b border-border bg-muted/40 px-2 py-1.5">
      <template v-if="mode === 'rich'">
      <button
        v-for="tool in tools"
        :key="tool.title"
        class="inline-flex size-7 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground"
        :title="tool.title"
        type="button"
        @mousedown.prevent
        @click="tool.run"
      >
        <IconifyIcon class="size-3.5" :icon="tool.icon" />
      </button>
      </template>
      <span v-else class="px-1.5 text-xs text-muted-foreground">支持标题、加粗、列表、引用、链接、代码、表格</span>
      <div class="ml-auto inline-flex shrink-0 items-center rounded-md border border-border bg-background p-0.5">
        <button
          class="inline-flex h-6 items-center rounded px-2 text-[11px] font-medium transition"
          :class="mode === 'rich' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
          type="button"
          @mousedown.prevent
          @click="switchToRich"
        >富文本</button>
        <button
          class="inline-flex h-6 items-center rounded px-2 text-[11px] font-medium transition"
          :class="mode === 'markdown' ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:text-foreground'"
          title="支持 Markdown，输入后自动转换"
          type="button"
          @mousedown.prevent
          @click="switchToMarkdown"
        >Markdown</button>
      </div>
    </div>
    <div
      v-if="mode === 'rich'"
      ref="editorRef"
      class="rich-editor prose-sm max-w-none px-3 py-2.5 text-sm leading-6 outline-none"
      :data-placeholder="placeholder"
      contenteditable="true"
      :style="{ minHeight }"
      @input="onInput"
      @blur="onBlur"
      @paste="onPaste"
      @drop="onDrop"
    ></div>
    <textarea
      v-else
      ref="markdownRef"
      v-model="markdownSource"
      class="block w-full resize-y border-0 bg-transparent px-3 py-2.5 font-mono text-sm leading-6 outline-none"
      :placeholder="placeholder"
      rows="6"
      spellcheck="false"
      :style="{ minHeight }"
      @input="onMarkdownInput"
    ></textarea>
  </div>
</template>

<style scoped>
.rich-editor:empty::before {
  content: attr(data-placeholder);
  color: hsl(var(--muted-foreground, 215 16% 47%));
  pointer-events: none;
}
.rich-editor :deep(p) {
  margin: 0 0 0.4em;
}
.rich-editor :deep(p:last-child) {
  margin-bottom: 0;
}
.rich-editor :deep(h1),
.rich-editor :deep(h2),
.rich-editor :deep(h3),
.rich-editor :deep(h4),
.rich-editor :deep(h5),
.rich-editor :deep(h6) {
  margin: 0.4em 0;
  font-size: 1.05em;
  font-weight: 600;
  line-height: 1.45;
}
.rich-editor :deep(ul),
.rich-editor :deep(ol) {
  margin: 0.3em 0;
  padding-left: 1.4em;
  list-style: revert;
}
.rich-editor :deep(a) {
  color: hsl(var(--primary, 221 83% 53%));
  text-decoration: underline;
}
.rich-editor :deep(blockquote) {
  margin: 0.4em 0;
  padding-left: 0.75em;
  border-left: 3px solid hsl(var(--border, 240 6% 90%));
  color: hsl(var(--muted-foreground, 215 16% 47%));
}
.rich-editor :deep(hr) {
  margin: 0.75em 0;
  border: 0;
  border-top: 1px solid hsl(var(--border, 240 6% 90%));
}
.rich-editor :deep(code) {
  padding: 0.1em 0.3em;
  border-radius: 0.25em;
  background: hsl(var(--muted, 210 40% 96%));
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 0.9em;
}
.rich-editor :deep(pre) {
  margin: 0.5em 0;
  padding: 0.65em 0.8em;
  overflow: auto;
  border-radius: 0.4em;
  background: hsl(var(--muted, 210 40% 96%));
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
  font-size: 0.9em;
  white-space: pre-wrap;
}
.rich-editor :deep(pre code) {
  padding: 0;
  background: transparent;
  font-size: inherit;
}
.rich-editor :deep(table) {
  width: 100%;
  margin: 0.5em 0;
  border-collapse: collapse;
  font-size: 0.95em;
}
.rich-editor :deep(th),
.rich-editor :deep(td) {
  padding: 0.3em 0.45em;
  border: 1px solid hsl(var(--border, 240 6% 90%));
  text-align: left;
}
.rich-editor :deep(img) {
  max-width: 100%;
  height: auto;
  margin: 0.3em 0;
  border-radius: 0.4em;
}
</style>
