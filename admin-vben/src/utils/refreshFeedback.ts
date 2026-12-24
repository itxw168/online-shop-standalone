import { message } from 'ant-design-vue';

/**
 * 包裹手动刷新操作：执行完成后统一提示刷新成功，抛出异常时提示刷新失败。
 * 页面内部通常已自行处理 loading 状态与转圈动画。
 */
export async function refreshWithToast(
  loader: () => Promise<unknown> | unknown,
  successMessage = '刷新成功',
): Promise<void> {
  try {
    const result = await loader();
    // 很多页面的 load() 自己捕获错误并提示，不应在失败后继续弹“刷新成功”。
    if (result === false) return;
    message.success(successMessage);
  } catch {
    message.error('刷新失败');
  }
}
