import {
  defineOverridesPreferences,
  definePreferencesExtension,
} from '@vben/preferences';

interface WebAntdPreferencesExtension {
  defaultTableSize: number;
  enableFormFullscreen: boolean;
  reportTitle: string;
  tenantMode: 'multi' | 'single';
}

/**
 * @description 项目配置：深色侧边栏 + 浅色内容区，固定风格
 */
export const overridesPreferences = defineOverridesPreferences({
  app: {
    name: import.meta.env.VITE_APP_TITLE,
    defaultHomePath: '/shop/tutorial',
    accessMode: 'frontend',
    enableRefreshToken: false,
    locale: 'zh-CN',
    layout: 'sidebar-nav',
    enablePreferences: true,
    preferencesButtonPosition: 'user-dropdown',
    enableCheckUpdates: false,
    enableCopyPreferences: false,
    defaultAvatar: '/manage/logo.png',
  },
  breadcrumb: {
    enable: true,
    hideOnlyOne: false,
    showHome: true,
    showIcon: true,
    styleType: 'normal',
  },
  theme: {
    mode: 'light',
    colorPrimary: 'hsl(221 83% 53%)',
    colorSuccess: 'hsl(142 71% 45%)',
    colorWarning: 'hsl(38 92% 50%)',
    colorDestructive: 'hsl(0 72% 51%)',
    radius: '0.5',
    fontSize: 14,
    semiDarkSidebar: true,
    semiDarkSidebarSub: false,
    semiDarkHeader: false,
  },
  sidebar: {
    width: 232,
    collapseWidth: 64,
    collapsedShowTitle: false,
    draggable: true,
  },
  header: {
    height: 54,
  },
  tabbar: {
    enable: false,
    keepAlive: true,
    persist: true,
    showIcon: true,
  },
  footer: {
    enable: true,
    fixed: false,
  },
  copyright: {
    companyName: '在线商城 · 小魏技术服务',
    companySiteLink: 'https://github.com/itxw168/online-shop-standalone',
    date: '2026',
    enable: true,
  },
  logo: {
    enable: true,
    source: '/manage/logo.png',
    sourceDark: '/manage/logo.png',
  },
  navigation: {
    accordion: true,
    split: true,
    styleType: 'rounded',
  },
  widget: {
    fullscreen: true,
    refresh: true,
    sidebarToggle: true,
    globalSearch: true,
    languageToggle: false,
    themeToggle: true,
    notification: true,
    lockScreen: true,
    timezone: false,
  },
});

export const preferencesExtension =
  definePreferencesExtension<WebAntdPreferencesExtension>({
    tabLabel: 'preferences.antd.tabLabel',
    title: 'preferences.antd.title',
    fields: [
      {
        component: 'switch',
        defaultValue: true,
        key: 'enableFormFullscreen',
        label: 'preferences.antd.fields.enableFormFullscreen.label',
        tip: 'preferences.antd.fields.enableFormFullscreen.tip',
      },
      {
        component: 'select',
        defaultValue: 'single',
        key: 'tenantMode',
        label: 'preferences.antd.fields.tenantMode.label',
        options: [
          {
            label: 'preferences.antd.fields.tenantMode.options.single.label',
            value: 'single',
          },
          {
            label: 'preferences.antd.fields.tenantMode.options.multi.label',
            value: 'multi',
          },
        ],
      },
      {
        component: 'number',
        componentProps: {
          max: 200,
          min: 10,
          step: 10,
        },
        defaultValue: 20,
        key: 'defaultTableSize',
        label: 'preferences.antd.fields.defaultTableSize.label',
      },
      {
        component: 'input',
        defaultValue: '',
        key: 'reportTitle',
        label: 'preferences.antd.fields.reportTitle.label',
        placeholder: 'preferences.antd.fields.reportTitle.placeholder',
      },
    ],
  });
