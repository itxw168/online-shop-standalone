import type { Recordable, UserInfo } from '@vben/types';

import { ref } from 'vue';
import { useRouter } from 'vue-router';

import { LOGIN_PATH } from '@vben/constants';
import { preferences } from '@vben/preferences';
import { resetAllStores, useAccessStore, useUserStore } from '@vben/stores';

import { notification } from 'ant-design-vue';
import { defineStore } from 'pinia';

import {
  getAccessCodesApi,
  getUserInfoApi,
  login2faApi,
  loginApi,
  logoutApi,
} from '#/api';
import { $t } from '#/locales';

export const useAuthStore = defineStore('auth', () => {
  const accessStore = useAccessStore();
  const userStore = useUserStore();
  const router = useRouter();

  const loginLoading = ref(false);

  /** 登录态建立后的公共收尾流程（获取用户信息、权限码、跳转） */
  async function finishLogin(
    accessToken: string,
    csrfToken?: string,
    onSuccess?: () => Promise<void> | void,
  ) {
    let userInfo: null | UserInfo = null;
    accessStore.setAccessToken(accessToken);
    if (csrfToken) {
      localStorage.setItem('vben_csrf', csrfToken);
    }
    const [fetchUserInfoResult, accessCodes] = await Promise.all([
      fetchUserInfo(),
      getAccessCodesApi(),
    ]);
    userInfo = fetchUserInfoResult;
    userStore.setUserInfo(userInfo);
    accessStore.setAccessCodes(accessCodes);

    if (accessStore.loginExpired) {
      accessStore.setLoginExpired(false);
      accessStore.setIsAccessChecked(false);
      window.location.reload();
    } else {
      onSuccess
        ? await onSuccess?.()
        : await router.push(
            userInfo.homePath || preferences.app.defaultHomePath,
          );
    }

    if (userInfo?.realName) {
      notification.success({
        description: `${$t('authentication.loginSuccessDesc')}:${userInfo?.realName}`,
        duration: 3,
        message: $t('authentication.loginSuccess'),
      });
    }
    return userInfo;
  }

  /**
   * 异步处理登录操作
   * Asynchronously handle the login process
   * @param params 登录表单数据
   */
  async function authLogin(
    params: Recordable<any>,
    onSuccess?: () => Promise<void> | void,
  ) {
    let userInfo: null | UserInfo = null;
    let twoFactorRequired = false;
    let challengeToken = '';
    let expiresIn = 300;
    try {
      loginLoading.value = true;
      const res = await loginApi(params);
      if (res?.two_factor_required) {
        twoFactorRequired = true;
        challengeToken = String(res.challenge_token || '');
        expiresIn = Number(res.expires_in || 300);
        return { challengeToken, expiresIn, twoFactorRequired, userInfo };
      }
      if (res?.accessToken) {
        userInfo = await finishLogin(res.accessToken, res.csrfToken, onSuccess);
      }
    } finally {
      loginLoading.value = false;
    }

    return {
      challengeToken,
      expiresIn,
      twoFactorRequired,
      userInfo,
    };
  }

  /** 登录第二步：提交 2FA 验证码或备用恢复码完成登录 */
  async function verifyTwoFactor(
    challengeToken: string,
    code: string,
    onSuccess?: () => Promise<void> | void,
  ) {
    let userInfo: null | UserInfo = null;
    try {
      loginLoading.value = true;
      const res = await login2faApi({ challenge_token: challengeToken, code });
      if (res?.accessToken) {
        userInfo = await finishLogin(res.accessToken, res.csrfToken, onSuccess);
      }
    } finally {
      loginLoading.value = false;
    }
    return { userInfo };
  }

  async function logout(redirect: boolean = true) {
    try {
      await logoutApi();
    } catch {
      // 不做任何处理
    }
    resetAllStores();
    localStorage.removeItem('vben_csrf');
    accessStore.setLoginExpired(false);

    // 回登录页带上当前路由地址
    await router.replace({
      path: LOGIN_PATH,
      query: redirect
        ? {
            redirect: encodeURIComponent(router.currentRoute.value.fullPath),
          }
        : {},
    });
  }

  async function fetchUserInfo() {
    const userInfo = await getUserInfoApi();
    // 同步当前会话的最新 CSRF Token，避免旧会话/缓存导致保存操作提示 CSRF 校验失败
    const csrfToken = (userInfo as UserInfo & { csrfToken?: string })?.csrfToken;
    if (csrfToken) {
      localStorage.setItem('vben_csrf', String(csrfToken));
    }
    userStore.setUserInfo(userInfo);
    return userInfo;
  }

  function $reset() {
    loginLoading.value = false;
  }

  return {
    $reset,
    authLogin,
    fetchUserInfo,
    loginLoading,
    logout,
    verifyTwoFactor,
  };
});
