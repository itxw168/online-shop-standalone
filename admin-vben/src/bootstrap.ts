import { createApp, watchEffect } from 'vue';

import { registerAccessDirective } from '@vben/access';
import { registerLoadingDirective } from '@vben/common-ui/es/loading';
import { preferences } from '@vben/preferences';
import { initStores } from '@vben/stores';
import '@vben/styles';
import '@vben/styles/antd';

import { useTitle } from '@vueuse/core';

import { Modal } from 'ant-design-vue';

import { $t, setupI18n } from '#/locales';
import { useBrandingStore } from '#/store';

import { initComponentAdapter } from './adapter/component';
import { initSetupVbenForm } from './adapter/form';
import App from './app.vue';
import { router } from './router';

/** 全局让 Modal.confirm 等确认弹窗默认屏幕居中 */
function patchModalCentered() {
  const modal = Modal as typeof Modal & { __centeredPatched?: boolean };
  if (modal.__centeredPatched) return;
  const originalConfirm = Modal.confirm;
  Modal.confirm = ((config: any) =>
    originalConfirm({ centered: true, ...config })) as typeof Modal.confirm;
  modal.__centeredPatched = true;
}

async function bootstrap(namespace: string) {
  patchModalCentered();

  // 全局自定义悬浮提示（替换原生 title 黑色提示框）
  const { initGlobalTooltip } = await import('#/utils/tooltip');
  initGlobalTooltip();

  // 全局鼠标滚轮横向滚动（表格/列表等横向超出时可滚轮左右滑动）
  const { initGlobalWheelScroll } = await import('#/utils/wheelScroll');
  initGlobalWheelScroll();

  // 全局只读模式：仅查看权限账号不可编辑/操作任何页面控件
  const { initReadonlyMode } = await import('#/utils/readonlyMode');
  initReadonlyMode();

  // 初始化组件适配器
  await initComponentAdapter();

  // 初始化表单组件
  await initSetupVbenForm();

  // // 设置弹窗的默认配置
  // setDefaultModalProps({
  //   fullscreenButton: false,
  // });
  // // 设置抽屉的默认配置
  // setDefaultDrawerProps({
  //   zIndex: 1020,
  // });

  const app = createApp(App);

  // 注册v-loading指令
  registerLoadingDirective(app, {
    loading: 'loading', // 在这里可以自定义指令名称，也可以明确提供false表示不注册这个指令
    spinning: 'spinning',
  });

  // 国际化 i18n 配置
  await setupI18n(app);

  // 配置 pinia-tore
  await initStores(app, { namespace });

  // 加载网站品牌配置（Logo、Favicon、默认头像与登录页外观）
  try {
    await useBrandingStore().load();
  } catch {
    // 品牌配置加载失败时保持系统默认展示
  }

  // 安装权限指令
  registerAccessDirective(app);

  // 初始化 tippy
  const { initTippy } = await import('@vben/common-ui/es/tippy');
  initTippy(app);

  // 配置路由及路由守卫
  app.use(router);

  // 配置Motion插件
  const { MotionPlugin } = await import('@vben/plugins/motion');
  app.use(MotionPlugin);

  // 动态更新标题
  watchEffect(() => {
    if (preferences.app.dynamicTitle) {
      const routeTitle = router.currentRoute.value.meta?.title;
      const pageTitle =
        (routeTitle ? `${$t(routeTitle)} - ` : '') + preferences.app.name;
      useTitle(pageTitle);
    }
  });

  app.mount('#app');
}

export { bootstrap };
