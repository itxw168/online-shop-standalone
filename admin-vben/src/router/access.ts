import type { RouteRecordRaw } from 'vue-router';

import type {
  ComponentRecordType,
  GenerateMenuAndRoutesOptions,
} from '@vben/types';

import { generateAccessible } from '@vben/access';
import { preferences } from '@vben/preferences';
import { useAccessStore } from '@vben/stores';

import { message } from 'ant-design-vue';

import { getAllMenusApi } from '#/api';
import { BasicLayout, IFrameView } from '#/layouts';
import { $t } from '#/locales';

const forbiddenComponent = () => import('#/views/_core/fallback/forbidden.vue');

function hasModuleAccess(permission: string | undefined, codes: string[]) {
  if (!permission) return true;
  if (codes.includes('*')) return true;
  return [
    `${permission}:view`,
    `${permission}:edit`,
    `${permission}:delete`,
    `${permission}:manage`,
  ].some((code) => codes.includes(code));
}

function filterRoutesByPermission(
  routes: RouteRecordRaw[],
  codes: string[],
  roles: string[] = [],
): RouteRecordRaw[] {
  // 管理员与超级管理员始终可进入「账户与安全性」维护自己的密码与 2FA 绑定
  const isAdminRole =
    roles.includes('super_admin') ||
    roles.includes('superadmin') ||
    roles.includes('admin');
  const result: RouteRecordRaw[] = [];
  for (const route of routes) {
    const meta = route.meta as Record<string, any> | undefined;
    const permission = meta?.permission as string | undefined;
    const permissionAny = meta?.permissionAny as string[] | undefined;
    const adminSelfSecurity =
      isAdminRole &&
      (permission === 'security' ||
        (Array.isArray(permissionAny) && permissionAny.includes('security')));
    if (!adminSelfSecurity && !hasModuleAccess(permission, codes)) continue;
    if (
      !adminSelfSecurity &&
      Array.isArray(permissionAny) &&
      permissionAny.length > 0 &&
      !permissionAny.some((p) => hasModuleAccess(p, codes))
    ) {
      continue;
    }
    const next = { ...route } as RouteRecordRaw;
    if (Array.isArray(route.children) && route.children.length > 0) {
      const children = filterRoutesByPermission(route.children, codes, roles);
      if (children.length === 0) continue;
      next.children = children;
    }
    result.push(next);
  }
  return result;
}

async function generateAccess(options: GenerateMenuAndRoutesOptions) {
  const pageMap: ComponentRecordType = import.meta.glob(['../views/shop/*.vue', '../views/profile/*.vue']);

  const layoutMap: ComponentRecordType = {
    BasicLayout,
    IFrameView,
  };

  const accessStore = useAccessStore();
  const routes = filterRoutesByPermission(
    options.routes,
    accessStore.accessCodes || [],
    options.roles || [],
  );

  return await generateAccessible(preferences.app.accessMode, {
    ...options,
    routes,
    fetchMenuListAsync: async () => {
      message.loading({
        content: `${$t('common.loadingMenu')}...`,
        duration: 1.5,
      });
      return await getAllMenusApi();
    },
    // 可以指定没有权限跳转403页面
    forbiddenComponent,
    // 如果 route.meta.menuVisibleWithForbidden = true
    layoutMap,
    pageMap,
  });
}

export { generateAccess };
