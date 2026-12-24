import type { ComputedRef } from 'vue';

import {
  computed,
  h,
  onActivated,
  onBeforeUnmount,
  onDeactivated,
  onMounted,
  ref,
} from 'vue';
import { onBeforeRouteLeave } from 'vue-router';

import { Modal } from 'ant-design-vue';

export interface UnsavedGuardOptions {
  /** 重新从服务端加载已保存内容（用户选择不保存离开时用于丢弃缓存中的修改） */
  reload?: () => Promise<unknown> | unknown;
  /** 保存当前内容，返回 false 表示保存失败；未提供时只提供放弃修改 */
  save?: () => boolean | Promise<boolean>;
  /** 返回当前可保存内容的稳定快照，用于判断是否产生未保存修改 */
  snapshot: () => string;
}

export interface UnsavedGuardReturn {
  /** 清除比较基准（加载失败等场景使用，避免误报未保存） */
  clearBaseline: () => void;
  isDirty: ComputedRef<boolean>;
  /** 加载或保存成功后调用，将当前内容记为已保存基准 */
  markClean: () => void;
}

/** 递归按 key 排序后序列化，避免对象字段顺序不同导致误判为已修改 */
export function stableSnapshot(value: unknown): string {
  return JSON.stringify(sortValue(value));
}

function sortValue(value: any): any {
  if (Array.isArray(value)) {
    return value.map((item) => sortValue(item));
  }
  if (value && typeof value === 'object') {
    const sorted: Record<string, any> = {};
    for (const key of Object.keys(value).sort()) {
      const item = value[key];
      if (item === undefined || typeof item === 'function') continue;
      sorted[key] = sortValue(item);
    }
    return sorted;
  }
  return value;
}

export function useUnsavedGuard(options: UnsavedGuardOptions): UnsavedGuardReturn {
  const baseline = ref<null | string>(null);
  const isDirty = computed(
    () => baseline.value !== null && options.snapshot() !== baseline.value,
  );
  let active = true;
  let allowLeaveOnce = false;

  function markClean() {
    baseline.value = options.snapshot();
  }

  function clearBaseline() {
    baseline.value = null;
  }

  function confirmLeave(): Promise<'cancel' | 'discard' | 'save'> {
    return new Promise((resolve) => {
      let settled = false;
      let modalRef: any = null;
      const done = (choice: 'cancel' | 'discard' | 'save') => {
        if (settled) return;
        settled = true;
        resolve(choice);
      };
      const canSave = typeof options.save === 'function';
      modalRef = Modal.confirm({
        centered: true,
        title: '有未保存的修改',
        content: h('div', { class: 'space-y-2 text-sm' }, [
          h('p', '当前页面有尚未保存的修改，离开前是否保存并应用？'),
          h(
            'button',
            {
              type: 'button',
              class: 'text-primary hover:underline',
              onClick: () => {
                done('cancel');
                modalRef?.destroy();
              },
            },
            '取消，继续编辑',
          ),
        ]),
        okText: canSave ? '保存并离开' : '放弃修改并离开',
        cancelText: canSave ? '不保存离开' : '取消',
        closable: false,
        keyboard: false,
        maskClosable: false,
        async onOk() {
          if (!canSave) {
            done('discard');
            return;
          }
          const ok = await options.save?.();
          if (ok === false) {
            return Promise.reject(new Error('保存失败'));
          }
          markClean();
          done('save');
        },
        onCancel() {
          done(canSave ? 'discard' : 'cancel');
        },
      });
    });
  }

  onBeforeRouteLeave(async () => {
    if (!isDirty.value || allowLeaveOnce) return true;
    const choice = await confirmLeave();
    if (choice === 'cancel') return false;
    if (choice === 'discard') {
      baseline.value = null;
      if (options.reload) {
        try {
          await options.reload();
        } catch {
          // 重新加载失败时保持空基准，避免离开被阻塞
        }
      }
    }
    allowLeaveOnce = true;
    setTimeout(() => {
      allowLeaveOnce = false;
    }, 300);
    return true;
  });

  function handleBeforeUnload(event: BeforeUnloadEvent) {
    if (!active || !isDirty.value) return;
    event.preventDefault();
    event.returnValue = '';
  }

  onMounted(() => {
    active = true;
    window.addEventListener('beforeunload', handleBeforeUnload);
  });

  onActivated(() => {
    active = true;
  });

  onDeactivated(() => {
    active = false;
  });

  onBeforeUnmount(() => {
    active = false;
    window.removeEventListener('beforeunload', handleBeforeUnload);
  });

  return {
    clearBaseline,
    isDirty,
    markClean,
  };
}
