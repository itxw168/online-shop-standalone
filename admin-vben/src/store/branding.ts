import type { BusinessApi } from '#/api';

import { ref } from 'vue';

import { updatePreferences } from '@vben/preferences';

import { defineStore } from 'pinia';

import { getPublicBrandingApi } from '#/api';

const defaultLogo = '/manage/logo.png';
const defaultFavicon = '/manage/favicon.ico';
const defaultAvatar = '/manage/logo.png';

export const brandingFallback: BusinessApi.HomeBranding = {
  app_name: '',
  avatar_url: defaultAvatar,
  favicon_url: defaultFavicon,
  login_image_url: '',
  login_panel_desc: '在线商城 · 独立服务站管理后台',
  login_panel_title: '在线商城',
  login_subtitle: '请输入管理员账号和密码',
  login_title: '欢迎登录',
  logo_url: defaultLogo,
  updated_at: '',
};

const defaultAppName = import.meta.env.VITE_APP_TITLE || '在线商城后台';

function applyDocumentFavicon(url: string, updatedAt: string) {
  if (!url || typeof document === 'undefined') return;
  document
    .querySelectorAll(
      'link[rel="icon"], link[rel="shortcut icon"], link[rel="apple-touch-icon"]',
    )
    .forEach((el) => el.remove());
  const link = document.createElement('link');
  link.rel = 'icon';
  const clean = url.split('?')[0]?.toLowerCase() || '';
  if (clean.endsWith('.svg')) link.type = 'image/svg+xml';
  else if (clean.endsWith('.png')) link.type = 'image/png';
  else if (clean.endsWith('.ico')) link.type = 'image/x-icon';
  const version = encodeURIComponent(updatedAt || '1');
  link.href = url + (url.includes('?') ? '' : `?v=${version}`);
  document.head.appendChild(link);
}

export const useBrandingStore = defineStore('branding', () => {
  const data = ref<BusinessApi.HomeBranding>({ ...brandingFallback });
  const loaded = ref(false);
  let loadingPromise: Promise<void> | null = null;

  function apply() {
    const brand = data.value;
    const logo = brand.logo_url || defaultLogo;
    const avatar = brand.avatar_url || defaultAvatar;
    const favicon = brand.favicon_url || defaultFavicon;
    const appName = brand.app_name || defaultAppName;
    updatePreferences({
      app: { defaultAvatar: avatar, name: appName },
      logo: { source: logo, sourceDark: logo },
      copyright: {
        companyName: '在线商城 · 小魏技术服务',
        companySiteLink: 'https://github.com/itxw168/online-shop-standalone',
      },
    });
    if (favicon) {
      applyDocumentFavicon(favicon, brand.updated_at || '');
    }
  }

  async function load(force = false) {
    if (loaded.value && !force) return;
    if (loadingPromise && !force) return loadingPromise;
    loadingPromise = (async () => {
      try {
        const res = await getPublicBrandingApi();
        data.value = { ...brandingFallback, ...(res || {}) };
        loaded.value = true;
      } catch {
        data.value = { ...brandingFallback };
      } finally {
        loadingPromise = null;
      }
      apply();
    })();
    return loadingPromise;
  }

  return { apply, data, load, loaded };
});
