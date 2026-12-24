/**
 * 该文件可自行根据业务逻辑进行调整
 */
import type { RequestClientOptions } from '@vben/request';

import { useAppConfig } from '@vben/hooks';
import { preferences } from '@vben/preferences';
import {
  authenticateResponseInterceptor,
  defaultResponseInterceptor,
  errorMessageResponseInterceptor,
  RequestClient,
} from '@vben/request';
import { useAccessStore } from '@vben/stores';

import { message } from 'ant-design-vue';

import { useAuthStore } from '#/store';

import { refreshTokenApi } from './core';

const { apiURL } = useAppConfig(import.meta.env, import.meta.env.PROD);

/**
 * 敏感操作二次确认弹窗：输入当前账号密码后继续执行原请求
 * 与后台风格一致的轻量模态框，不依赖 Vue 上下文
 */
function askSensitivePassword(options: {
  hint: string;
  needPassword: boolean;
  needTotp: boolean;
}): Promise<null | { password: string; totp: string }> {
  const { hint, needPassword, needTotp } = options;
  return new Promise((resolve) => {
    const isDark = document.documentElement.classList.contains('dark');
    const overlay = document.createElement('div');
    overlay.style.cssText =
      'position:fixed;inset:0;z-index:100000;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.45);backdrop-filter:blur(2px);';
    const card = document.createElement('div');
    card.style.cssText = `width:min(400px,100%);border-radius:14px;padding:22px;box-shadow:0 24px 60px rgba(15,23,42,.28);border:1px solid ${isDark ? 'rgba(148,163,184,.25)' : 'rgba(226,232,240,1)'};background:${isDark ? '#1e293b' : '#ffffff'};color:${isDark ? '#e2e8f0' : '#0f172a'};font-family:inherit;`;
    const inputStyle = `width:100%;height:38px;border-radius:8px;padding:0 12px;font-size:13px;outline:none;border:1px solid ${isDark ? '#334155' : '#e2e8f0'};background:${isDark ? '#0f172a' : '#ffffff'};color:${isDark ? '#e2e8f0' : '#0f172a'};box-sizing:border-box;`;
    const labelStyle = `margin-top:12px;font-size:12px;font-weight:500;color:${isDark ? '#cbd5e1' : '#475569'};`;
    const subTextStyle = `margin-top:6px;font-size:11px;line-height:1.5;color:${isDark ? '#94a3b8' : '#64748b'};`;
    const passwordHtml = needPassword
      ? `
      <div style="${labelStyle}">当前账号密码</div>
      <input id="vben-sensitive-pwd" type="password" autocomplete="current-password" placeholder="请输入当前账号密码" style="margin-top:6px;${inputStyle}" />
    `
      : '';
    const totpHtml = needTotp
      ? `
      <div style="${labelStyle}">两步验证（2FA）</div>
      <input id="vben-sensitive-totp" type="text" inputmode="text" autocomplete="one-time-code" placeholder="6 位动态验证码或备用恢复码" style="margin-top:6px;${inputStyle}" />
      <div style="${subTextStyle}">请输入认证器中的 6 位动态码；如无法使用认证器，可填写一次性备用恢复码。</div>
    `
      : '';
    card.innerHTML = `
      <div style="display:flex;align-items:center;gap:10px;">
        <div style="display:flex;width:34px;height:34px;align-items:center;justify-content:center;border-radius:10px;background:rgba(59,130,246,.12);color:#3b82f6;">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
        </div>
        <div style="font-size:15px;font-weight:600;">敏感操作确认</div>
      </div>
      <div id="vben-sensitive-hint" style="margin-top:12px;font-size:13px;line-height:1.6;color:${isDark ? '#94a3b8' : '#64748b'};"></div>
      ${passwordHtml}
      ${totpHtml}
      <div id="vben-sensitive-err" style="margin-top:8px;font-size:12px;color:#ef4444;min-height:16px;"></div>
      <div style="margin-top:8px;display:flex;justify-content:flex-end;gap:8px;">
        <button id="vben-sensitive-cancel" type="button" style="height:36px;padding:0 16px;border-radius:8px;font-size:13px;cursor:pointer;border:1px solid ${isDark ? '#334155' : '#e2e8f0'};background:transparent;color:${isDark ? '#cbd5e1' : '#475569'};">取消</button>
        <button id="vben-sensitive-ok" type="button" style="height:36px;padding:0 18px;border-radius:8px;font-size:13px;font-weight:500;cursor:pointer;border:none;background:hsl(221 83% 53%);color:#ffffff;">确认操作</button>
      </div>
    `;
    overlay.appendChild(card);
    document.body.appendChild(overlay);
    const hintEl = card.querySelector(
      '#vben-sensitive-hint',
    ) as HTMLElement | null;
    if (hintEl) hintEl.textContent = hint;
    const input = card.querySelector(
      '#vben-sensitive-pwd',
    ) as HTMLInputElement | null;
    const totpInput = card.querySelector(
      '#vben-sensitive-totp',
    ) as HTMLInputElement | null;
    const err = card.querySelector('#vben-sensitive-err') as HTMLElement | null;
    const okBtn = card.querySelector(
      '#vben-sensitive-ok',
    ) as HTMLButtonElement | null;
    const cancelBtn = card.querySelector(
      '#vben-sensitive-cancel',
    ) as HTMLButtonElement | null;

    const cleanup = () => {
      document.removeEventListener('keydown', onKey);
      overlay.remove();
    };
    const done = (value: null | { password: string; totp: string }) => {
      cleanup();
      resolve(value);
    };
    const submit = () => {
      const password = (input?.value || '').trim();
      const totp = (totpInput?.value || '').trim();
      if (needPassword && !password) {
        if (err) err.textContent = '请输入当前账号密码';
        input?.focus();
        return;
      }
      if (needTotp && !totp) {
        if (err) err.textContent = '请输入 2FA 验证码或备用恢复码';
        totpInput?.focus();
        return;
      }
      done({ password, totp });
    };
    const onKey = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        event.preventDefault();
        done(null);
      }
      if (event.key === 'Enter') {
        event.preventDefault();
        submit();
      }
    };
    document.addEventListener('keydown', onKey);
    okBtn?.addEventListener('click', submit);
    cancelBtn?.addEventListener('click', () => done(null));
    input?.addEventListener('input', () => {
      if (err) err.textContent = '';
    });
    totpInput?.addEventListener('input', () => {
      if (err) err.textContent = '';
    });
    setTimeout(() => (input || totpInput)?.focus(), 30);
  });
}

function createRequestClient(baseURL: string, options?: RequestClientOptions) {
  const client = new RequestClient({
    ...options,
    baseURL,
  });

  /**
   * 重新认证逻辑
   */
  async function doReAuthenticate() {
    console.warn('Access token or refresh token is invalid or expired. ');
    const accessStore = useAccessStore();
    const authStore = useAuthStore();
    accessStore.setAccessToken(null);
    if (
      preferences.app.loginExpiredMode === 'modal' &&
      accessStore.isAccessChecked
    ) {
      accessStore.setLoginExpired(true);
    } else {
      await authStore.logout();
    }
  }

  /**
   * 刷新token逻辑
   */
  async function doRefreshToken() {
    const accessStore = useAccessStore();
    const resp = await refreshTokenApi();
    const newToken = resp.data;
    accessStore.setAccessToken(newToken);
    return newToken;
  }

  function formatToken(token: null | string) {
    return token ? `Bearer ${token}` : null;
  }

  // 请求头处理
  client.addRequestInterceptor({
    fulfilled: async (config) => {
      const accessStore = useAccessStore();

      config.headers.Authorization = formatToken(accessStore.accessToken);
      config.headers['Accept-Language'] = preferences.app.locale;
      const method = (config.method || 'GET').toUpperCase();
      if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
        const csrf = localStorage.getItem('vben_csrf') || '';
        if (csrf) {
          config.headers['X-CSRF-Token'] = csrf;
        }
      }
      return config;
    },
  });

  // 处理返回的响应数据格式
  client.addResponseInterceptor(
    defaultResponseInterceptor({
      codeField: 'code',
      dataField: 'data',
      successCode: 0,
    }),
  );

  // token过期的处理
  client.addResponseInterceptor(
    authenticateResponseInterceptor({
      client,
      doReAuthenticate,
      doRefreshToken,
      enableRefreshToken: preferences.app.enableRefreshToken,
      formatToken,
    }),
  );

  // 通用的错误处理,如果没有进入上面的错误处理逻辑，就会进入这里
  client.addResponseInterceptor(
    errorMessageResponseInterceptor((msg: string, error) => {
      // 敏感操作确认（code=428）由后续确认拦截器处理，不在此处提示错误
      if (
        (error as any)?.__silent ||
        error?.response?.data?.code === 428
      ) {
        return;
      }
      // 这里可以根据业务进行定制,你可以拿到 error 内的信息进行定制化处理，根据不同的 code 做不同的提示，而不是直接使用 message.error 提示 msg
      // 当前mock接口返回的错误字段是 error 或者 message
      const responseData = error?.response?.data ?? {};
      const errorMessage = responseData?.error ?? responseData?.message ?? '';
      // 如果没有错误信息，则会根据状态码进行提示
      message.error(errorMessage || msg);
    }),
  );

  // 敏感操作密码确认：拦截 code=428，弹出密码（及 2FA 验证码）框并携带 confirm_password / totp_code 重试
  client.addResponseInterceptor({
    rejected: async (error: any) => {
      const respData = error?.response?.data ?? {};
      const code = respData?.code ?? error?.code;
      if (code !== 428) {
        throw error;
      }
      const d =
        respData?.data && typeof respData.data === 'object'
          ? respData.data
          : {};
      const needTotp = Boolean(d.need_totp);
      const needPassword =
        d.need_password === undefined ? true : Boolean(d.need_password);
      const hint = String(
        respData?.message ||
          (needPassword && needTotp
            ? '敏感操作需要输入当前账号密码及 2FA 验证码。'
            : needTotp
              ? '敏感操作需要输入 2FA 验证码或备用恢复码。'
              : '该操作会修改或删除重要数据，请输入当前账号的登录密码以继续。'),
      );
      const result = await askSensitivePassword({
        hint,
        needPassword,
        needTotp,
      });
      if (result === null) {
        message.info('已取消敏感操作');
        throw { __silent: true };
      }
      const config = error?.config || error?.response?.config || {};
      let payload: Record<string, any> = {};
      if (typeof config.data === 'string') {
        try {
          payload = JSON.parse(config.data) || {};
        } catch {
          payload = {};
        }
      } else if (config.data && typeof config.data === 'object') {
        payload = { ...config.data };
      }
      if (needPassword) payload.confirm_password = result.password;
      if (needTotp) payload.totp_code = result.totp;
      else delete payload.totp_code;
      config.data = JSON.stringify(payload);
      config.headers = {
        ...(config.headers || {}),
        'Content-Type': 'application/json;charset=utf-8',
      };
      config.__sensitiveRetry = Number(config.__sensitiveRetry || 0) + 1;
      if (config.__sensitiveRetry > 3) {
        message.error('敏感操作确认失败次数过多，已取消操作');
        throw { __silent: true };
      }
      return client.request(config.url, config);
    },
  });

  return client;
}

export const requestClient = createRequestClient(apiURL, {
  responseReturn: 'data',
  withCredentials: true,
});

export const baseRequestClient = new RequestClient({ baseURL: apiURL });
