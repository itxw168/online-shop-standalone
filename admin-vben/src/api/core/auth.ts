import { baseRequestClient, requestClient } from '#/api/request';

export namespace AuthApi {
  /** 登录接口参数 */
  export interface LoginParams {
    captcha?: string;
    captcha_token?: string;
    password?: string;
    username?: string;
  }

  /** 登录接口返回值 */
  export interface LoginResult {
    accessToken?: string;
    challenge_token?: string;
    csrfToken?: string;
    expires_in?: number;
    methods?: string[];
    two_factor_required?: boolean;
    user?: Record<string, any>;
  }

  export interface RefreshTokenResult {
    data: string;
    status: number;
  }
}

/**
 * 登录
 */
export async function loginApi(data: AuthApi.LoginParams) {
  return requestClient.post<AuthApi.LoginResult>('/auth/login', data);
}

/** 登录第二步：2FA 验证 */
export async function login2faApi(data: {
  challenge_token: string;
  code: string;
}) {
  return requestClient.post<AuthApi.LoginResult>('/auth/login-2fa', data);
}

/** 当前账号两步验证状态 */
export async function get2faStatusApi() {
  return requestClient.get<{
    confirmed_at: string;
    eligible: boolean;
    enabled: boolean;
    recovery_remaining: number;
  }>('/auth/2fa/status');
}

/** 获取 2FA 绑定密钥与二维码 URI（需验证当前密码） */
export async function setup2faApi(data: { confirm_password: string }) {
  return requestClient.post<{
    account: string;
    issuer: string;
    otpauth_uri: string;
    secret: string;
  }>('/auth/2fa/setup', data);
}

/** 确认绑定 2FA（需验证当前密码与 6 位验证码） */
export async function enable2faApi(data: {
  code: string;
  confirm_password: string;
}) {
  return requestClient.post<{
    confirmed_at: string;
    message: string;
    recovery_codes: string[];
  }>('/auth/2fa/enable', data);
}

/** 关闭 2FA（需验证当前密码与 2FA 验证码/备用恢复码） */
export async function disable2faApi(data: {
  code: string;
  confirm_password: string;
}) {
  return requestClient.post<{ message: string }>('/auth/2fa/disable', data);
}

/** 登录公开安全配置（是否开启验证码等） */
export async function getAuthPublicConfigApi() {
  return requestClient.get<{
    captcha_enabled: boolean;
    default_credentials?: null | { password?: string; username?: string };
    lock_max_attempts: number;
    lock_minutes: number;
    login_lock_enabled: boolean;
    legal_footer?: Array<{ doc: string; href: string; title: string }>;
  }>('/auth/public-config');
}

/** 获取登录图形验证码挑战 */
export async function getAuthCaptchaApi() {
  return requestClient.get<{
    image: string;
    mode: string;
    token: string;
  }>('/auth/captcha');
}

/**
 * 刷新accessToken
 */
export async function refreshTokenApi() {
  return baseRequestClient.post<AuthApi.RefreshTokenResult>('/auth/refresh', {
    withCredentials: true,
  });
}

/**
 * 退出登录
 */
export async function logoutApi() {
  return baseRequestClient.post('/auth/logout', {
    withCredentials: true,
  });
}

/**
 * 获取用户权限码
 */
export async function getAccessCodesApi() {
  return requestClient.get<string[]>('/auth/codes');
}
