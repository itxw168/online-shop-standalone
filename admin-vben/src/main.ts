import { initPreferences } from '@vben/preferences';
import { unmountGlobalLoading } from '@vben/utils';

import { overridesPreferences, preferencesExtension } from './preferences';

/**
 * 应用初始化完成之后再进行页面加载渲染
 */
async function initApplication() {
  // name用于指定项目唯一标识
  // 用于区分不同项目的偏好设置以及存储数据的key前缀以及其他一些需要隔离的数据
  const env = import.meta.env.PROD ? 'prod' : 'dev';
  const appVersion = import.meta.env.VITE_APP_VERSION;
  const namespace = `${import.meta.env.VITE_APP_NAMESPACE}-${appVersion}-${env}`;

  // 偏好设置缓存版本：默认偏好调整后递增，清理旧缓存让新默认值生效
  const preferencesCacheVersion = '3';
  const cacheVersionKey = `${namespace}-preferences-cache-version`;
  try {
    if (localStorage.getItem(cacheVersionKey) !== preferencesCacheVersion) {
      for (const key of [
        'preferences',
        'preferences-custom',
        'preferences-locale',
        'preferences-theme',
      ]) {
        localStorage.removeItem(`${namespace}-${key}`);
      }
      localStorage.setItem(cacheVersionKey, preferencesCacheVersion);
    }
    // 一次性迁移：旧版本默认把底栏固定在底部（与仅查看提示重叠），升级后默认改为不固定
    const footerMigrationKey = `${namespace}-footer-fixed-default-off`;
    if (!localStorage.getItem(footerMigrationKey)) {
      const rawPrefs = localStorage.getItem(`${namespace}-preferences`);
      if (rawPrefs) {
        try {
          const parsed = JSON.parse(rawPrefs);
          const prefsValue =
            parsed && typeof parsed === 'object' && 'value' in parsed
              ? parsed.value
              : parsed;
          if (prefsValue?.footer?.fixed === true) {
            prefsValue.footer.fixed = false;
            localStorage.setItem(
              `${namespace}-preferences`,
              JSON.stringify(parsed),
            );
          }
        } catch {
          // 忽略损坏的本地缓存
        }
      }
      localStorage.setItem(footerMigrationKey, '1');
    }
  } catch {
    // 浏览器禁用本地存储时忽略
  }

  // app偏好设置初始化
  await initPreferences({
    extension: preferencesExtension,
    namespace,
    overrides: overridesPreferences,
  });

  // 启动应用并挂载
  // vue应用主要逻辑及视图
  const { bootstrap } = await import('./bootstrap');
  await bootstrap(namespace);

  // 移除并销毁loading
  unmountGlobalLoading();
}

initApplication();
