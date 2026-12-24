<script lang="ts" setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';

import { AuthenticationLoginExpiredModal } from '@vben/common-ui';
import { BasicLayout, LockScreen, UserDropdown } from '@vben/layouts';
import { preferences } from '@vben/preferences';
import { notification } from 'ant-design-vue';
import { useAccessStore, useUserStore } from '@vben/stores';

import AdminNotificationBell from '#/components/AdminNotificationBell.vue';
import { getAuthPublicConfigApi } from '#/api';
import { useAuthStore, useBrandingStore } from '#/store';
import LoginForm from '#/views/_core/authentication/login.vue';

const userStore = useUserStore();
const authStore = useAuthStore();
const brandingStore = useBrandingStore();
const accessStore = useAccessStore();
const router = useRouter();
const legalFooterLinks = ref<Array<{ doc: string; href: string; title: string }>>([]);
const footerTarget = ref<HTMLElement | null>(null);

async function loadLegalFooter() {
  try {
    const cfg = await getAuthPublicConfigApi();
    legalFooterLinks.value = Array.isArray(cfg?.legal_footer) ? cfg.legal_footer : [];
  } catch {
    // 页脚协议链接加载失败不影响后台业务操作
  }
}
const onLegalFooterUpdated = () => loadLegalFooter();

let footerPoller: number | undefined;

function syncFooterTarget() {
  const footer = document.querySelector('footer');
  if (footer && footer !== footerTarget.value) footerTarget.value = footer;
}

function attachFooterTarget() {
  syncFooterTarget();
  // 登录路由切换到主布局时 footer 会重新创建；持续同步 Teleport 目标，避免挂在旧节点上。
  footerPoller = window.setInterval(syncFooterTarget, 300);
}

const userMenus = [
  {
    handler: () => router.push('/profile'),
    icon: 'lucide:user-round',
    text: '个人中心',
  },
];

const avatar = computed(() => {
  return (
    userStore.userInfo?.avatar ||
    brandingStore.data.avatar_url ||
    preferences.app.defaultAvatar
  );
});

const displayName = computed(
  () =>
    userStore.userInfo?.realName || userStore.userInfo?.username || '管理员',
);


function checkDefaultCredentials() {
  const mustChange = Boolean((userStore.userInfo as any)?.must_change_default_credentials);
  if (mustChange) {
    if (router.currentRoute.value.path !== '/profile') {
      router.replace('/profile');
    }
    notification.warning({
      key: 'shop-default-credentials',
      message: '当前仍在使用默认账号密码',
      description: '修改密码前后台业务接口会保持锁定。请在「个人中心」设置强密码后再继续使用。',
      duration: 0,
    });
  } else {
    notification.close('shop-default-credentials');
  }
}
onMounted(() => {
  checkDefaultCredentials();
  loadLegalFooter();
  window.addEventListener('shop-legal-footer-updated', onLegalFooterUpdated);
  attachFooterTarget();
});
onBeforeUnmount(() => {
  window.removeEventListener('shop-legal-footer-updated', onLegalFooterUpdated);
  if (footerPoller) window.clearInterval(footerPoller);
});
watch(() => (userStore.userInfo as any)?.must_change_default_credentials, checkDefaultCredentials);

async function handleLogout() {
  await authStore.logout(false);
}
</script>

<template>
  <BasicLayout @clear-preferences-and-logout="handleLogout">
    <template #lock-screen>
      <LockScreen :avatar="avatar" :name="displayName" @to-login="handleLogout" />
    </template>
    <template #notification>
      <AdminNotificationBell />
    </template>
    <template #user-dropdown>
      <UserDropdown
        :avatar="avatar"
        :menus="userMenus"
        :text="displayName"
        :description="userStore.userInfo?.username || ''"
        @logout="handleLogout"
        @clear-preferences-and-logout="handleLogout"
      />
    </template>
    <template #extra>
      <AuthenticationLoginExpiredModal
        v-model:open="accessStore.loginExpired"
        :avatar="avatar"
      >
        <LoginForm />
      </AuthenticationLoginExpiredModal>
    </template>
  </BasicLayout>
  <Teleport v-if="footerTarget" :to="footerTarget">
    <div v-if="legalFooterLinks.length" class="ml-2 flex items-center gap-2">
      <span aria-hidden="true" class="opacity-50">|</span>
      <template v-for="(item, index) in legalFooterLinks" :key="item.doc">
        <a
          class="hover:text-primary hover:underline"
          :href="item.href"
          rel="noopener"
          target="_blank"
        >{{ item.title }}</a>
        <span v-if="index < legalFooterLinks.length - 1" aria-hidden="true">·</span>
      </template>
    </div>
  </Teleport>
</template>
