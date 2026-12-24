<script lang="ts" setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';

import { IconifyIcon } from '@vben/icons';

export interface AdminDetailField {
  badge?: { bg?: string; color?: string; label?: string };
  copy?: boolean;
  full?: boolean;
  highlight?: { bg?: string; bold?: boolean; color?: string };
  label: string;
  value?: any;
}

defineOptions({ name: 'AdminDetailModal' });

const props = withDefaults(
  defineProps<{
    copyAllLabel?: string;
    fields?: AdminDetailField[];
    maximizable?: boolean;
    open?: boolean;
    title?: string;
    wide?: boolean;
  }>(),
  {
    copyAllLabel: '',
    fields: () => [],
    maximizable: false,
    open: false,
    title: '查看详情',
    wide: false,
  },
);

const maximized = ref(false);

watch(
  () => props.open,
  (value) => {
    if (value) maximized.value = false;
  },
);

const dialogClass = computed(() => {
  const base =
    'flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl transition-all duration-200';
  if (maximized.value) {
    return [base, 'h-[94vh] max-h-[95vh] w-[96vw] max-w-none'];
  }
  if (props.wide) {
    return [base, 'max-h-[90vh] w-[95vw] max-w-5xl'];
  }
  return [base, 'max-h-[88vh] w-full max-w-xl'];
});

const emit = defineEmits<{
  'update:open': [value: boolean];
}>();

const copiedKey = ref('');
let copiedTimer: ReturnType<typeof setTimeout> | undefined;

function close() {
  emit('update:open', false);
}

function display(value: any): string {
  if (value === null || value === undefined || value === '') {
    return '-';
  }
  if (typeof value === 'boolean') {
    return value ? '是' : '否';
  }
  return String(value);
}

function highlightStyle(field: AdminDetailField): Record<string, string> {
  const style: Record<string, string> = {};
  if (!field.highlight) {
    return style;
  }
  if (field.highlight.bold) {
    style['font-weight'] = '700';
  }
  if (field.highlight.color) {
    style.color = field.highlight.color;
  }
  if (field.highlight.bg) {
    style.background = field.highlight.bg;
  }
  return style;
}

function legacyCopy(text: string): boolean {
  try {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.top = '-9999px';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();
    const ok = document.execCommand('copy');
    document.body.removeChild(textarea);
    return ok;
  } catch {
    return false;
  }
}

function markCopied(key: string) {
  copiedKey.value = key;
  if (copiedTimer) {
    clearTimeout(copiedTimer);
  }
  copiedTimer = setTimeout(() => {
    copiedKey.value = '';
  }, 1500);
}

function copyText(text: string, key: string) {
  if (!text) {
    return;
  }
  if (navigator.clipboard && window.isSecureContext) {
    navigator.clipboard
      .writeText(text)
      .then(() => markCopied(key))
      .catch(() => {
        if (legacyCopy(text)) {
          markCopied(key);
        }
      });
    return;
  }
  if (legacyCopy(text)) {
    markCopied(key);
  }
}

function copyField(field: AdminDetailField, index: number) {
  const value = display(field.value);
  if (value === '-') {
    return;
  }
  copyText(value, `field-${index}`);
}

function copyAll() {
  const lines = props.fields.map((field) => {
    const value = field.badge?.label || display(field.value);
    return `${field.label}：${value}`;
  });
  copyText(lines.join('\n'), '__all__');
}

onBeforeUnmount(() => {
  if (copiedTimer) {
    clearTimeout(copiedTimer);
  }
});
</script>

<template>
  <Teleport to="body">
    <div
      v-if="props.open"
      class="fixed inset-0 z-[1100] flex items-center justify-center bg-black/45 p-4"
      @click.self="close"
    >
      <div :class="dialogClass">
        <div
          class="flex shrink-0 items-center justify-between border-b border-border px-5 py-4"
        >
          <div class="text-base font-semibold text-foreground">
            {{ props.title }}
          </div>
          <div class="flex items-center gap-1">
            <button
              v-if="props.maximizable"
              class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground"
              :title="maximized ? '缩小窗口' : '放大窗口'"
              type="button"
              @click="maximized = !maximized"
            >
              <IconifyIcon
                class="size-4"
                :icon="maximized ? 'lucide:minimize-2' : 'lucide:maximize-2'"
              />
            </button>
            <button
              class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground"
              type="button"
              @click="close"
            >
              <IconifyIcon class="size-4" icon="lucide:x" />
            </button>
          </div>
        </div>
        <div class="itxw-modal-scroll flex-1 overflow-y-auto px-5 py-4">
          <dl :class="props.wide ? 'grid grid-cols-1 gap-x-6 sm:grid-cols-2' : 'divide-y divide-border/70'">
            <div
              v-for="(field, index) in props.fields"
              :key="index"
              class="grid grid-cols-[96px_minmax(0,1fr)] gap-3 py-2.5 text-sm"
              :class="[
                props.wide ? 'border-b border-border/60' : '',
                field.full ? 'sm:col-span-2' : '',
              ]"
            >
              <dt class="text-muted-foreground">{{ field.label }}</dt>
              <dd class="min-w-0 break-words text-foreground">
                <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                  <span
                    v-if="field.badge"
                    class="inline-block rounded px-2 py-0.5 text-xs font-medium"
                    :style="{
                      color: field.badge.color || undefined,
                      background: field.badge.bg || undefined,
                    }"
                  >
                    {{ field.badge.label || display(field.value) }}
                  </span>
                  <span
                    v-else
                    class="whitespace-pre-wrap break-words"
                    :class="
                      field.highlight?.bg
                        ? 'inline-block rounded px-2 py-0.5'
                        : ''
                    "
                    :style="highlightStyle(field)"
                  >
                    {{ display(field.value) }}
                  </span>
                  <button
                    v-if="field.copy"
                    class="inline-flex h-6 shrink-0 items-center gap-1 rounded border border-border bg-background px-2 text-xs font-medium text-primary transition hover:bg-accent"
                    type="button"
                    @click="copyField(field, index)"
                  >
                    <IconifyIcon
                      class="size-3"
                      :icon="
                        copiedKey === `field-${index}`
                          ? 'lucide:check'
                          : 'lucide:copy'
                      "
                    />
                    {{
                      copiedKey === `field-${index}` ? '已复制' : '复制'
                    }}
                  </button>
                </div>
              </dd>
            </div>
          </dl>
        </div>
        <div
          class="flex shrink-0 items-center justify-between gap-3 border-t border-border px-5 py-4"
        >
          <button
            v-if="props.copyAllLabel"
            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-primary/30 bg-primary/5 px-4 text-sm font-medium text-primary transition hover:bg-primary/10"
            type="button"
            @click="copyAll"
          >
            <IconifyIcon
              class="size-4"
              :icon="
                copiedKey === '__all__' ? 'lucide:check' : 'lucide:copy'
              "
            />
            {{
              copiedKey === '__all__'
                ? '已复制全部信息'
                : props.copyAllLabel
            }}
          </button>
          <button
            class="ml-auto inline-flex h-9 items-center justify-center rounded-md border border-border bg-background px-5 text-sm font-medium text-foreground transition hover:bg-accent"
            type="button"
            @click="close"
          >
            关闭
          </button>
        </div>
      </div>
    </div>
  </Teleport>
</template>
