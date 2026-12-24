import type { UserInfo } from '@vben/types';

import { requestClient } from '#/api/request';

/**
 * 获取用户信息（/auth/me 同时返回当前会话最新 CSRF Token，用于同步本地缓存）
 */
export async function getUserInfoApi() {
  return requestClient.get<UserInfo & { csrfToken?: string }>('/auth/me');
}
