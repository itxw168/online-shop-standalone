<script lang="ts" setup>
import { computed, ref, watch } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

defineOptions({ name: 'CodeEditor' });

const props = withDefaults(
  defineProps<{
    language?: string;
    minHeight?: string;
    modelValue?: string;
    readonly?: boolean;
  }>(),
  {
    language: 'json',
    minHeight: '220px',
    modelValue: '',
    readonly: false,
  },
);

const emit = defineEmits<{ 'update:modelValue': [string] }>();

const textareaRef = ref<HTMLTextAreaElement | null>(null);
const gutterRef = ref<HTMLPreElement | null>(null);

const lineCount = computed(() => String(props.modelValue || '').split('\n').length);
const lineNumbers = computed(() =>
  Array.from({ length: lineCount.value }, (_, i) => i + 1).join('\n'),
);

function onInput(event: Event) {
  const value = (event.target as HTMLTextAreaElement).value;
  emit('update:modelValue', value);
}

function syncScroll() {
  const ta = textareaRef.value;
  if (ta && gutterRef.value) {
    gutterRef.value.scrollTop = ta.scrollTop;
  }
}

async function copyCode() {
  const text = String(props.modelValue || '');
  try {
    await navigator.clipboard.writeText(text);
    message.success('已复制代码内容');
  } catch {
    const ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
      message.success('已复制代码内容');
    } catch {
      message.warning('复制失败，请手动选择复制');
    }
    ta.remove();
  }
}

function formatJson() {
  if (props.language !== 'json') return;
  try {
    const pretty = JSON.stringify(JSON.parse(String(props.modelValue || '{}')), null, 2);
    emit('update:modelValue', pretty);
    message.success('已格式化 JSON');
  } catch {
    message.warning('当前内容不是有效的 JSON');
  }
}

watch(
  () => props.language,
  () => {
    requestAnimationFrame(syncScroll);
  },
);
</script>

<template>
  <div class="overflow-hidden rounded-lg border border-border bg-[#0b1220] shadow-sm">
    <div class="flex items-center justify-between border-b border-white/10 bg-white/5 px-3 py-2">
      <div class="flex items-center gap-1.5 text-xs font-medium text-slate-300">
        <IconifyIcon class="size-3.5 text-sky-400" icon="lucide:code-2" />
        {{ language.toUpperCase() }}
        <span class="text-slate-500">· {{ lineCount }} 行</span>
      </div>
      <div class="flex items-center gap-1">
        <button
          v-if="language === 'json' && !readonly"
          class="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs text-slate-300 transition hover:bg-white/10"
          title="格式化 JSON"
          type="button"
          @click="formatJson"
        >
          <IconifyIcon class="size-3.5" icon="lucide:braces" />
          格式化
        </button>
        <button
          class="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs text-slate-300 transition hover:bg-white/10"
          title="复制全部内容"
          type="button"
          @click="copyCode"
        >
          <IconifyIcon class="size-3.5" icon="lucide:copy" />
          复制
        </button>
      </div>
    </div>
    <div class="flex" :style="{ minHeight }">
      <pre
        ref="gutterRef"
        class="select-none overflow-hidden border-r border-white/10 bg-white/[0.02] px-2.5 py-3 text-right font-mono text-xs leading-6 text-slate-500"
        aria-hidden="true"
      >{{ lineNumbers }}</pre>
      <textarea
        ref="textareaRef"
        class="flex-1 resize-none overflow-auto bg-transparent px-3 py-3 font-mono text-xs leading-6 text-slate-100 outline-none"
        :readonly="readonly"
        :style="{ minHeight }"
        spellcheck="false"
        :value="modelValue"
        wrap="off"
        @input="onInput"
        @scroll="syncScroll"
      ></textarea>
    </div>
  </div>
</template>
