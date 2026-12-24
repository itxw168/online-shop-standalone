<script lang="ts" setup>
import type { RouteLocationNormalizedLoadedGeneric } from 'vue-router';

import { computed, onBeforeUnmount, unref, watchEffect } from 'vue';
import { RouterView, useRoute } from 'vue-router';

import { usePreferences } from '@vben/preferences';
import {
  getTabKey,
  storeToRefs,
  useAccessStore,
  useTabbarStore,
} from '@vben/stores';

import { transformComponent, useLayoutHook } from '../../hooks';
import { IFrameRouterView } from '../../iframe';
import { RouteCachedPage, RouteCachedView } from '../../route-cached';

defineOptions({ name: 'LayoutContent' });

const tabbarStore = useTabbarStore();
const accessStore = useAccessStore();
const route = useRoute();
const { keepAlive } = usePreferences();

/**
 * 当前页面是否处于只读模式：
 * 非超级管理员且对当前路由对应模块没有编辑/管理权限时，整页进入只读状态。
 */
const readonlyScope = computed(() => {
  const codes = accessStore.accessCodes || [];
  if (codes.includes('*')) return false;
  const meta = (route.meta || {}) as Record<string, any>;
  const canEdit = (module: string) =>
    codes.includes(`${module}:edit`) || codes.includes(`${module}:manage`);
  const permission = meta.permission as string | undefined;
  if (permission) return !canEdit(permission);
  const permissionAny = meta.permissionAny as string[] | undefined;
  if (Array.isArray(permissionAny) && permissionAny.length > 0) {
    return !permissionAny.some((p) => canEdit(p));
  }
  // 个人中心：账号没有任何编辑权限（纯查看/访客）时同样只读
  if (route.path === '/profile') {
    return !codes.some(
      (code) => code.endsWith(':edit') || code.endsWith(':manage'),
    );
  }
  return false;
});

watchEffect(() => {
  document.body.classList.toggle('itxw-readonly-mode', readonlyScope.value);
});

onBeforeUnmount(() => {
  document.body.classList.remove('itxw-readonly-mode');
});

const { getCachedTabs, getExcludeCachedTabs, renderRouteView } =
  storeToRefs(tabbarStore);

const { getEnabledTransition, getTransitionName } = useLayoutHook();

/**
 * 是否显示component
 * @param route
 */
const showComponent = (route: RouteLocationNormalizedLoadedGeneric) => {
  return !route.meta.domCached && unref(renderRouteView);
};
</script>

<template>
  <div class="relative h-full" :class="{ 'itxw-readonly-scope': readonlyScope }">
    <Teleport to="body">
      <div
        v-if="readonlyScope"
        class="pointer-events-none fixed bottom-5 left-1/2 z-[2000] w-max max-w-[94vw] -translate-x-1/2 rounded-full border border-amber-300 bg-amber-50/95 px-4 py-2 text-center text-xs font-medium leading-5 text-amber-800 shadow-lg dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-200"
      >
        仅查看模式 · 当前账号没有编辑权限，页面内容不可修改
      </div>
    </Teleport>
    <IFrameRouterView />
    <RouteCachedView />
    <RouterView v-slot="{ Component, route }">
      <RouteCachedPage
        :component="Component"
        :route="route"
        v-if="route.meta.domCached"
      />
      <Transition
        v-if="getEnabledTransition"
        :name="getTransitionName(route)"
        appear
        mode="out-in"
      >
        <KeepAlive
          v-if="keepAlive"
          :exclude="getExcludeCachedTabs"
          :include="getCachedTabs"
        >
          <component
            :is="transformComponent(Component, route)"
            v-if="showComponent(route)"
            v-show="!route.meta.iframeSrc"
            :key="getTabKey(route)"
          />
        </KeepAlive>
        <component
          :is="Component"
          v-else-if="showComponent(route)"
          :key="getTabKey(route)"
        />
      </Transition>
      <template v-else>
        <KeepAlive
          v-if="keepAlive"
          :exclude="getExcludeCachedTabs"
          :include="getCachedTabs"
        >
          <component
            :is="transformComponent(Component, route)"
            v-if="showComponent(route)"
            v-show="!route.meta.iframeSrc"
            :key="getTabKey(route)"
          />
        </KeepAlive>
        <component
          :is="Component"
          v-else-if="showComponent(route)"
          :key="getTabKey(route)"
        />
      </template>
    </RouterView>
  </div>
</template>
