<script setup lang="ts">
import { computed, reactive, ref } from 'vue';

import { LockKeyhole } from '@vben/icons';
import { $t, useI18n } from '@vben/locales';
import { storeToRefs, useAccessStore } from '@vben/stores';

import { useScrollLock } from '@vben-core/composables';
import { useVbenForm, z } from '@vben-core/form-ui';
import { VbenAvatar, VbenButton } from '@vben-core/shadcn-ui';

import { useDateFormat, useNow } from '@vueuse/core';

interface Props {
  avatar?: string;
  name?: string;
}

defineOptions({
  name: 'LockScreen',
});

const props = withDefaults(defineProps<Props>(), {
  avatar: '',
  name: '',
});

defineEmits<{ toLogin: [] }>();

const { locale } = useI18n();
const accessStore = useAccessStore();

const now = useNow();
const hour = useDateFormat(now, 'HH');
const minute = useDateFormat(now, 'mm');
const dateText = useDateFormat(now, 'YYYY年M月D日', { locales: locale.value });
const weekdayText = useDateFormat(now, 'dddd', { locales: locale.value });

const displayName = computed(() => props.name);

const showUnlockForm = ref(false);
const { lockScreenPassword } = storeToRefs(accessStore);

const [Form, { form, validate, getFieldComponentRef }] = useVbenForm(
  reactive({
    commonConfig: {
      hideLabel: true,
      hideRequiredMark: true,
    },
    schema: computed(() => [
      {
        component: 'VbenInputPassword' as const,
        componentProps: {
          placeholder: $t('ui.widgets.lockScreen.placeholder'),
        },
        fieldName: 'password',
        label: $t('authentication.password'),
        rules: z.string().min(1, { message: $t('authentication.passwordTip') }),
      },
    ]),
    showDefaultActions: false,
  }),
);

const validPass = computed(
  () => lockScreenPassword?.value === form?.values?.password,
);

async function handleSubmit() {
  const { valid } = await validate();
  if (valid) {
    if (validPass.value) {
      accessStore.unlockScreen();
    } else {
      form.setFieldError('password', $t('authentication.passwordErrorTip'));
    }
  }
}

function toggleUnlockForm() {
  showUnlockForm.value = !showUnlockForm.value;
  if (showUnlockForm.value) {
    requestAnimationFrame(() => {
      getFieldComponentRef('password')
        ?.$el?.querySelector('[name="password"]')
        ?.focus();
    });
  }
}

useScrollLock();
</script>

<template>
  <div
    class="lock-screen-root fixed inset-0 z-2000 size-full overflow-hidden select-none"
  >
    <!-- 背景装饰光晕 -->
    <div class="pointer-events-none absolute inset-0 overflow-hidden">
      <span class="lock-blob lock-blob-1"></span>
      <span class="lock-blob lock-blob-2"></span>
      <span class="lock-blob lock-blob-3"></span>
      <div class="lock-grid"></div>
    </div>

    <!-- 顶部日期与星期 -->
    <header class="lock-header">
      <div class="lock-date-pill">
        <span>{{ dateText }}</span>
        <span class="lock-date-sep"></span>
        <span>{{ weekdayText }}</span>
      </div>
    </header>

    <!-- 锁屏主界面：时间居中，解锁按钮位于时间下方 -->
    <transition name="slide-left">
      <section v-show="!showUnlockForm" class="lock-stage">
        <div class="lock-time" :aria-label="`${hour}:${minute}`">
          <span>{{ hour }}</span>
          <span class="lock-colon">:</span>
          <span>{{ minute }}</span>
        </div>
        <button
          class="lock-unlock-btn"
          type="button"
          @click="toggleUnlockForm"
        >
          <LockKeyhole class="size-4" />
          <span>{{ $t('ui.widgets.lockScreen.unlock') }}</span>
        </button>
      </section>
    </transition>

    <!-- 解锁密码表单 -->
    <transition name="slide-right">
      <section
        v-if="showUnlockForm"
        class="lock-stage"
        @keydown.enter.prevent="handleSubmit"
      >
        <div class="lock-card">
          <div class="lock-avatar-ring">
            <VbenAvatar :src="avatar" class="size-20" />
          </div>
          <div v-if="displayName" class="lock-user-name">
            {{ displayName }}
          </div>
          <p class="lock-card-tip">屏幕已锁定，请输入锁屏密码继续使用</p>
          <div class="lock-form mt-4 w-full">
            <Form />
          </div>
          <VbenButton
            class="lock-primary-btn mt-3 w-full"
            @click="handleSubmit"
          >
            {{ $t('ui.widgets.lockScreen.entry') }}
          </VbenButton>
          <div class="mt-2 flex w-full gap-2">
            <VbenButton
              class="lock-secondary-btn flex-1"
              variant="outline"
              @click="$emit('toLogin')"
            >
              {{ $t('ui.widgets.lockScreen.backToLogin') }}
            </VbenButton>
            <VbenButton
              class="lock-secondary-btn flex-1"
              variant="outline"
              @click="toggleUnlockForm"
            >
              {{ $t('common.back') }}
            </VbenButton>
          </div>
        </div>
      </section>
    </transition>
  </div>
</template>

<style scoped>
.lock-screen-root {
  --ls-text: #0f172a;
  --ls-text-soft: #64748b;
  --ls-pill-bg: rgb(255 255 255 / 55%);
  --ls-pill-border: rgb(255 255 255 / 78%);
  --ls-card-bg: rgb(255 255 255 / 72%);
  --ls-card-border: rgb(255 255 255 / 85%);
  --ls-time-grad: linear-gradient(135deg, #0f172a 0%, #1d4ed8 55%, #0891b2 100%);
  --ls-unlock-shadow: 0 16px 36px rgb(37 99 235 / 32%);
  --ls-blob-opacity: 0.45;
  --ls-grid-dot: rgb(30 64 175 / 12%);
  --ls-input-bg: rgb(255 255 255 / 78%);
  --ls-input-border: rgb(148 163 184 / 35%);
  --ls-secondary-bg: rgb(255 255 255 / 72%);
  --ls-secondary-border: rgb(148 163 184 / 38%);
  color: var(--ls-text);
  background:
    radial-gradient(circle at 12% 18%, #dbeafe 0%, transparent 42%),
    radial-gradient(circle at 86% 14%, #cffafe 0%, transparent 40%),
    radial-gradient(circle at 76% 86%, #ede9fe 0%, transparent 45%),
    linear-gradient(135deg, #f0f6ff 0%, #e8f1ff 45%, #f4f1ff 100%);
}

:global(html.dark .lock-screen-root) {
  --ls-text: #f8fafc;
  --ls-text-soft: #94a3b8;
  --ls-pill-bg: rgb(15 23 42 / 52%);
  --ls-pill-border: rgb(148 163 184 / 20%);
  --ls-card-bg: rgb(15 23 42 / 68%);
  --ls-card-border: rgb(148 163 184 / 20%);
  --ls-time-grad: linear-gradient(135deg, #ffffff 0%, #bfdbfe 60%, #67e8f9 100%);
  --ls-unlock-shadow: 0 16px 36px rgb(8 145 178 / 28%);
  --ls-blob-opacity: 0.3;
  --ls-grid-dot: rgb(148 163 184 / 16%);
  --ls-input-bg: rgb(15 23 42 / 60%);
  --ls-input-border: rgb(148 163 184 / 22%);
  --ls-secondary-bg: rgb(30 41 59 / 55%);
  --ls-secondary-border: rgb(148 163 184 / 26%);
  background:
    radial-gradient(circle at 12% 18%, rgb(37 99 235 / 28%) 0%, transparent 42%),
    radial-gradient(circle at 86% 14%, rgb(6 182 212 / 18%) 0%, transparent 40%),
    radial-gradient(circle at 76% 86%, rgb(124 58 237 / 22%) 0%, transparent 45%),
    linear-gradient(135deg, #060d1f 0%, #0a1730 48%, #111633 100%);
}

.lock-blob {
  position: absolute;
  border-radius: 9999px;
  opacity: var(--ls-blob-opacity);
  filter: blur(70px);
  animation: lock-float 14s ease-in-out infinite alternate;
}

.lock-blob-1 {
  top: -110px;
  left: -90px;
  width: 380px;
  height: 380px;
  background: radial-gradient(circle, #60a5fa, transparent 70%);
}

.lock-blob-2 {
  top: 8%;
  right: -130px;
  width: 420px;
  height: 420px;
  background: radial-gradient(circle, #22d3ee, transparent 70%);
  animation-delay: -4s;
}

.lock-blob-3 {
  right: 18%;
  bottom: -150px;
  width: 380px;
  height: 380px;
  background: radial-gradient(circle, #a78bfa, transparent 70%);
  animation-delay: -8s;
}

.lock-grid {
  position: absolute;
  inset: 0;
  background-image: radial-gradient(var(--ls-grid-dot) 1px, transparent 1px);
  background-size: 28px 28px;
  -webkit-mask-image: radial-gradient(circle at 50% 45%, black 0%, transparent 75%);
  mask-image: radial-gradient(circle at 50% 45%, black 0%, transparent 75%);
}

.lock-header {
  position: absolute;
  top: 0;
  left: 0;
  z-index: 10;
  display: flex;
  width: 100%;
  justify-content: center;
  padding: 2.25rem 1.25rem 0;
}

@media (min-width: 640px) {
  .lock-header {
    padding-top: 3rem;
  }
}

.lock-date-pill {
  display: inline-flex;
  gap: 0.65rem;
  align-items: center;
  padding: 0.55rem 1.35rem;
  font-size: 0.95rem;
  font-weight: 500;
  color: var(--ls-text);
  letter-spacing: 0.08em;
  background: var(--ls-pill-bg);
  border: 1px solid var(--ls-pill-border);
  border-radius: 9999px;
  box-shadow: 0 10px 30px rgb(15 23 42 / 8%);
  backdrop-filter: blur(18px);
  -webkit-backdrop-filter: blur(18px);
}

.lock-date-sep {
  width: 4px;
  height: 4px;
  background: currentcolor;
  border-radius: 9999px;
  opacity: 0.45;
}

.lock-stage {
  position: relative;
  z-index: 10;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  width: 100%;
  height: 100%;
  padding: 5.5rem 1.5rem 2rem;
}

.lock-time {
  display: flex;
  align-items: baseline;
  justify-content: center;
  font-size: clamp(4.5rem, 15vw, 10.5rem);
  font-weight: 300;
  font-variant-numeric: tabular-nums;
  line-height: 0.95;
  color: transparent;
  letter-spacing: -0.04em;
  background: var(--ls-time-grad);
  -webkit-background-clip: text;
  background-clip: text;
  filter: drop-shadow(0 8px 24px rgb(37 99 235 / 12%));
}

.lock-colon {
  margin: 0 0.05em;
  animation: lock-colon-blink 2s ease-in-out infinite;
}

.lock-unlock-btn {
  display: inline-flex;
  gap: 0.55rem;
  align-items: center;
  padding: 0.8rem 2.2rem;
  margin-top: clamp(2rem, 4vw, 3rem);
  font-size: 1rem;
  font-weight: 600;
  color: #fff;
  letter-spacing: 0.08em;
  cursor: pointer;
  background: linear-gradient(135deg, #2563eb 0%, #0ea5e9 55%, #06b6d4 100%);
  border: none;
  border-radius: 9999px;
  box-shadow: var(--ls-unlock-shadow);
  transition:
    transform 0.2s ease,
    box-shadow 0.2s ease,
    filter 0.2s ease;
}

.lock-unlock-btn:hover {
  filter: brightness(1.06);
  box-shadow: 0 20px 42px rgb(37 99 235 / 40%);
  transform: translateY(-2px);
}

.lock-unlock-btn:active {
  transform: translateY(0);
}

.lock-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  width: 100%;
  max-width: 23rem;
  padding: 2.2rem 1.9rem 1.8rem;
  background: var(--ls-card-bg);
  border: 1px solid var(--ls-card-border);
  border-radius: 1.6rem;
  box-shadow: 0 28px 70px rgb(15 23 42 / 18%);
  backdrop-filter: blur(22px);
  -webkit-backdrop-filter: blur(22px);
}

.lock-avatar-ring {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 5px;
  background: linear-gradient(135deg, rgb(37 99 235 / 85%), rgb(6 182 212 / 85%));
  border-radius: 9999px;
  box-shadow: 0 12px 30px rgb(37 99 235 / 25%);
}

.lock-user-name {
  margin-top: 0.9rem;
  font-size: 1.2rem;
  font-weight: 600;
  color: var(--ls-text);
}

.lock-card-tip {
  margin-top: 0.4rem;
  font-size: 0.85rem;
  color: var(--ls-text-soft);
  text-align: center;
}

.lock-form :deep(input) {
  height: 2.75rem;
  background: var(--ls-input-bg);
  border-color: var(--ls-input-border);
  border-radius: 0.85rem;
}

.lock-primary-btn {
  height: 2.75rem;
  font-weight: 600;
  border-radius: 0.85rem;
}

.lock-secondary-btn {
  height: 2.75rem;
  font-weight: 500;
  color: var(--ls-text);
  background: var(--ls-secondary-bg);
  border: 1px solid var(--ls-secondary-border);
  border-radius: 0.85rem;
  transition:
    background 0.2s ease,
    border-color 0.2s ease;
}

.lock-secondary-btn:hover {
  background: var(--ls-input-bg);
  border-color: rgb(37 99 235 / 45%);
}

@keyframes lock-colon-blink {
  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.35;
  }
}

@keyframes lock-float {
  0% {
    transform: translate3d(0, 0, 0) scale(1);
  }

  100% {
    transform: translate3d(0, 24px, 0) scale(1.08);
  }
}

@media (prefers-reduced-motion: reduce) {
  .lock-blob,
  .lock-colon {
    animation: none;
  }
}
</style>
