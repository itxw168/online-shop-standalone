<script lang="ts" setup>
import { computed } from 'vue';

import { AuthPageLayout } from '@vben/layouts';
import { preferences } from '@vben/preferences';

import { useBrandingStore } from '#/store';

const brandingStore = useBrandingStore();

const appName = computed(
  () => brandingStore.data.app_name || preferences.app.name,
);
const logo = computed(
  () => brandingStore.data.logo_url || preferences.logo.source,
);
const logoDark = computed(() => logo.value);
const pageTitle = computed(
  () => brandingStore.data.login_panel_title || '小魏综合服务站',
);
const pageDescription = computed(
  () =>
    brandingStore.data.login_panel_desc || '简洁、高效、稳定的网站管理后台',
);
const sloganImage = computed(() => brandingStore.data.login_image_url || '');
</script>

<template>
  <AuthPageLayout
    :app-name="appName"
    :logo="logo"
    :logo-dark="logoDark"
    :page-description="pageDescription"
    :page-title="pageTitle"
    :slogan-image="sloganImage"
  >
    <!-- 自定义工具栏 -->
    <!-- <template #toolbar></template> -->
  </AuthPageLayout>
</template>
