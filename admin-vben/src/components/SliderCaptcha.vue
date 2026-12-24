<script lang="ts" setup>
import { onMounted, ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { getAuthCaptchaApi } from '#/api';

defineOptions({ name: 'SliderCaptcha' });

const props = withDefaults(
  defineProps<{
    modelValue?: string;
  }>(),
  {
    modelValue: '',
  },
);

const emit = defineEmits<{ 'update:modelValue': [string] }>();

const image = ref('');
const challengeToken = ref('');
const loading = ref(true);
const errorMsg = ref('');
const code = ref('');

function updateCode(value: string) {
  const next = String(value || '')
    .replace(/[^a-zA-Z0-9]/g, '')
    .toUpperCase()
    .slice(0, 4);
  code.value = next;
  emit('update:modelValue', next);
}

function onInput(event: Event) {
  updateCode((event.target as HTMLInputElement).value);
}

async function refresh() {
  loading.value = true;
  errorMsg.value = '';
  image.value = '';
  challengeToken.value = '';
  updateCode('');
  try {
    const res = await getAuthCaptchaApi();
    challengeToken.value = String(res?.token || '');
    image.value = String(res?.image || '');
    if (!challengeToken.value || !image.value) {
      throw new Error('empty captcha');
    }
  } catch {
    challengeToken.value = '';
    image.value = '';
    errorMsg.value = '验证码加载失败，点击重试';
  } finally {
    loading.value = false;
  }
}

defineExpose({
  refresh,
  token: challengeToken,
});

onMounted(() => {
  refresh();
});

// 保持对 props 的引用，避免未使用告警
void props;
</script>

<template>
  <div class="w-full select-none">
    <div class="flex items-center gap-2">
      <button
        class="flex h-11 w-[140px] shrink-0 items-center justify-center overflow-hidden rounded-lg border border-border bg-muted/30 p-0 transition hover:border-primary/40"
        title="点击刷新验证码"
        type="button"
        @click="refresh"
      >
        <img
          v-if="image"
          :src="image"
          alt="图形验证码"
          class="h-full w-full select-none object-cover"
          draggable="false"
        />
        <span v-else-if="loading" class="text-xs text-muted-foreground">
          加载中...
        </span>
        <span v-else class="px-2 text-center text-xs text-muted-foreground">
          {{ errorMsg || '点击重试' }}
        </span>
      </button>
      <div class="min-w-0 flex-1">
        <input
          :value="code"
          autocomplete="off"
          class="h-11 w-full rounded-lg border border-border bg-background px-3 text-sm uppercase outline-none transition placeholder:normal-case focus:border-primary focus:ring-2 focus:ring-primary/20"
          maxlength="4"
          placeholder="请输入图形验证码"
          type="text"
          @input="onInput"
        />
      </div>
      <button
        class="flex size-11 shrink-0 items-center justify-center rounded-lg border border-border bg-background text-muted-foreground transition hover:bg-accent hover:text-foreground"
        title="刷新验证码"
        type="button"
        @click="refresh"
      >
        <IconifyIcon
          class="size-4"
          :class="{ 'animate-spin': loading }"
          icon="lucide:refresh-cw"
        />
      </button>
    </div>
  </div>
</template>
