<script lang="ts" setup>
import type { VbenFormSchema } from '@vben/common-ui';

import { computed, onMounted, ref } from 'vue';

import { AuthenticationLogin, z } from '@vben/common-ui';

import { message } from 'ant-design-vue';

import { getAuthPublicConfigApi } from '#/api';
import SliderCaptcha from '#/components/SliderCaptcha.vue';
import { useAuthStore, useBrandingStore } from '#/store';

defineOptions({ name: 'Login' });

const authStore = useAuthStore();
const brandingStore = useBrandingStore();
const loginTitle = computed(
  () => brandingStore.data.login_title || '欢迎登录',
);
const loginSubtitle = computed(
  () => brandingStore.data.login_subtitle || '请输入管理员账号和密码',
);

const captchaEnabled = ref(false);
const captchaCode = ref('');
const sliderRef = ref<InstanceType<typeof SliderCaptcha> | null>(null);

const twoFactorRequired = ref(false);
const challengeToken = ref('');

const pageTitle = computed(() =>
  twoFactorRequired.value ? '两步验证' : loginTitle.value,
);
const pageSubtitle = computed(() =>
  twoFactorRequired.value
    ? '请输入认证器中的 6 位动态验证码，或填写一次性备用恢复码'
    : loginSubtitle.value,
);

const loginSchema: VbenFormSchema[] = [
  {
    component: 'VbenInput',
    componentProps: {
      placeholder: '请输入管理员账号',
    },
    fieldName: 'username',
    label: '账号',
    rules: z.string().min(1, { message: '请输入账号' }),
  },
  {
    component: 'VbenInputPassword',
    componentProps: {
      placeholder: '请输入密码',
    },
    fieldName: 'password',
    label: '密码',
    rules: z.string().min(1, { message: '请输入密码' }),
  },
];

const twoFactorSchema = computed((): VbenFormSchema[] => [
  {
    component: 'VbenInput',
    componentProps: {
      autocomplete: 'one-time-code',
      placeholder: '6 位动态验证码或备用恢复码',
    },
    fieldName: 'code',
    label: '2FA 验证码',
    rules: z.string().min(1, { message: '请输入 2FA 验证码或备用恢复码' }),
  },
]);

const formSchema = computed<VbenFormSchema[]>(() =>
  twoFactorRequired.value ? twoFactorSchema.value : loginSchema,
);

async function handleLogin(values: Record<string, any>) {
  if (captchaEnabled.value && captchaCode.value.trim().length < 4) {
    message.warning('请输入4位图形验证码');
    return;
  }
  try {
    const res = await authStore.authLogin({
      ...values,
      captcha: captchaCode.value.trim().toUpperCase(),
      captcha_token: sliderRef.value?.token || '',
    });
    if (res?.twoFactorRequired) {
      challengeToken.value = res.challengeToken;
      twoFactorRequired.value = true;
    }
  } catch {
    if (captchaEnabled.value) {
      sliderRef.value?.refresh();
    }
  }
}

async function handleVerify2fa(values: Record<string, any>) {
  const code = String(values?.code ?? '').trim();
  if (!code) {
    message.warning('请输入 2FA 验证码或备用恢复码');
    return;
  }
  try {
    await authStore.verifyTwoFactor(challengeToken.value, code);
  } catch {
    // 统一错误提示
  }
}

function handleSubmit(values: Record<string, any>) {
  if (twoFactorRequired.value) {
    return handleVerify2fa(values);
  }
  return handleLogin(values);
}

function backToLogin() {
  twoFactorRequired.value = false;
  challengeToken.value = '';
  captchaCode.value = '';
  if (captchaEnabled.value) sliderRef.value?.refresh();
}

onMounted(async () => {
  try {
    const cfg = await getAuthPublicConfigApi();
    captchaEnabled.value = Boolean(cfg?.captcha_enabled);
  } catch {
    captchaEnabled.value = false;
  }
});
</script>

<template>
  <div>
    <AuthenticationLogin
      :key="twoFactorRequired ? '2fa' : 'login'"
      :form-schema="formSchema"
      :loading="authStore.loginLoading"
      :show-code-login="false"
      :show-forget-password="false"
      :show-qrcode-login="false"
      :show-register="false"
      :show-remember-me="!twoFactorRequired"
      :show-third-party-login="false"
      :submit-button-text="twoFactorRequired ? '验证并登录' : '登录'"
      :sub-title="pageSubtitle"
      :title="pageTitle"
      @submit="handleSubmit"
    >
      <template v-if="!twoFactorRequired" #captcha>
        <div v-if="captchaEnabled" class="mb-3">
          <SliderCaptcha ref="sliderRef" v-model="captchaCode" />
        </div>
      </template>
      <template #to-register>
        <div v-if="twoFactorRequired" class="mt-3 text-center text-sm">
          <span
            class="vben-link cursor-pointer text-sm font-normal"
            @click="backToLogin"
          >
            返回重新登录
          </span>
        </div>
      </template>
    </AuthenticationLogin>
  </div>
</template>
