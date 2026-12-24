<script lang="ts" setup>
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';

import { IconifyIcon } from '@vben/icons';
import { preferences } from '@vben/preferences';
import { useUserStore } from '@vben/stores';

import { message } from 'ant-design-vue';

import { changePasswordApi, updateProfileApi } from '#/api';
import { adminPasswordError } from '#/utils/passwordPolicy';
import { useBrandingStore } from '#/store';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'Profile' });

const router = useRouter();
const userStore = useUserStore();
const brandingStore = useBrandingStore();

const avatar = computed(
  () =>
    userStore.userInfo?.avatar ||
    brandingStore.data.avatar_url ||
    preferences.app.defaultAvatar,
);
const displayName = computed(
  () =>
    userStore.userInfo?.realName || userStore.userInfo?.username || '管理员',
);
const username = computed(() => userStore.userInfo?.username || 'admin');
const roles = computed(() => {
  const list = userStore.userInfo?.roles || [];
  const labels: Record<string, string> = {
    super_admin: '超级管理员',
    superadmin: '超级管理员',
    admin: '管理员',
    user: '普通用户',
    guest: '访客',
  };
  return list.map((role: string) => labels[role] || role);
});

const saving = ref(false);
const nicknameSaving = ref(false);
const nicknameDraft = ref(
  String((userStore.userInfo as Record<string, any> | undefined)?.nickname || ''),
);
const pwd = ref({ confirm_password: '', new_password: '', old_password: '' });
const savedNickname = ref(
  String((userStore.userInfo as Record<string, any> | undefined)?.nickname || ''),
);
const savedPwdSnapshot = ref(stableSnapshot(pwd.value));

const { markClean } = useUnsavedGuard({
  save: async () => {
    if (nicknameDraft.value.trim() !== savedNickname.value.trim()) {
      const ok = await submitNickname();
      if (!ok) return false;
    }
    if (stableSnapshot(pwd.value) !== savedPwdSnapshot.value) {
      const ok = await submitPassword();
      if (!ok) return false;
    }
    return true;
  },
  snapshot: () => {
    const nickDirty = nicknameDraft.value.trim() !== savedNickname.value.trim();
    const pwdDirty = stableSnapshot(pwd.value) !== savedPwdSnapshot.value;
    return stableSnapshot({
      nickname: nickDirty ? nicknameDraft.value : '',
      pwd: pwdDirty ? pwd.value : {},
    });
  },
});
markClean();

async function submitNickname(): Promise<boolean> {
  const nickname = nicknameDraft.value.trim();
  if (nickname.length > 30) {
    message.warning('昵称不能超过 30 个字符');
    return false;
  }
  nicknameSaving.value = true;
  try {
    const res = await updateProfileApi({ nickname });
    if (res?.user) {
      userStore.setUserInfo({
        ...(userStore.userInfo || {}),
        ...res.user,
      } as any);
      nicknameDraft.value = String(
        (res.user as Record<string, any>).nickname || '',
      );
    }
    savedNickname.value = nicknameDraft.value.trim();
    message.success(res?.message || '个人资料已更新');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    nicknameSaving.value = false;
  }
}

async function submitPassword(): Promise<boolean> {
  const { confirm_password, new_password, old_password } = pwd.value;
  if (!old_password || !new_password) {
    message.warning('请填写原密码和新密码');
    return false;
  }
  const passwordError = adminPasswordError(new_password);
  if (passwordError) {
    message.warning(passwordError);
    return false;
  }
  if (new_password !== confirm_password) {
    message.warning('两次输入的新密码不一致');
    return false;
  }
  saving.value = true;
  try {
    const res = await changePasswordApi({ new_password, old_password });
    message.success(res?.message || '密码修改成功');
    userStore.setUserInfo({ ...(userStore.userInfo || {}), must_change_default_credentials: false } as any);
    pwd.value = { confirm_password: '', new_password: '', old_password: '' };
    savedPwdSnapshot.value = stableSnapshot(pwd.value);
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="rounded-xl border border-border bg-card px-6 py-5 shadow-sm">
      <div class="text-lg font-semibold text-foreground">个人中心</div>
      <div class="mt-1 text-sm text-muted-foreground">
        查看当前登录账号信息、设置显示昵称、修改登录密码与管理账号安全设置
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="mb-5 flex items-center gap-4">
          <img
            :src="avatar"
            alt="avatar"
            class="size-16 rounded-full border border-border bg-background object-cover shadow-sm"
          />
          <div class="min-w-0">
            <div class="truncate text-base font-semibold text-foreground">
              {{ displayName }}
            </div>
            <div class="mt-1 text-sm text-muted-foreground">
              账号：{{ username }}
            </div>
            <div class="mt-1.5 flex flex-wrap gap-1.5">
              <span
                v-for="role in roles"
                :key="role"
                class="rounded bg-primary/10 px-2 py-0.5 text-xs font-medium text-primary"
              >
                {{ role }}
              </span>
            </div>
          </div>
        </div>

        <div class="space-y-3 text-sm">
          <div class="flex items-center justify-between rounded-lg border border-border/80 bg-background px-3 py-2.5">
            <span class="text-muted-foreground">登录账号</span>
            <span class="font-medium">{{ username }}</span>
          </div>
          <div class="flex items-center justify-between rounded-lg border border-border/80 bg-background px-3 py-2.5">
            <span class="text-muted-foreground">账号角色</span>
            <span class="font-medium">{{ roles.join('、') || '管理员' }}</span>
          </div>
        </div>

        <div class="mt-4 rounded-lg border border-border/80 bg-background px-4 py-4">
          <div class="mb-1 text-sm font-medium">显示昵称</div>
          <div class="mb-3 text-xs leading-relaxed text-muted-foreground">
            用于后台右上角、仪表盘问候语与个人中心显示；留空则显示登录账号。
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <input
              v-model="nicknameDraft"
              class="h-9 min-w-0 flex-1 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
              maxlength="30"
              placeholder="例如：小魏"
            />
            <button
              class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60"
              :disabled="nicknameSaving"
              type="button"
              @click="submitNickname"
            >
              <IconifyIcon class="size-4" icon="lucide:user-round-check" />
              {{ nicknameSaving ? '保存中...' : '保存昵称' }}
            </button>
          </div>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
          <button
            class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm"
            type="button"
            @click="router.push('/shop/orders')"
          >
            <IconifyIcon class="size-4" icon="lucide:layout-dashboard" />
            返回订单管理
          </button>
        </div>
      </div>

      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="mb-1 flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:key-round" />
          修改登录密码
        </div>
        <div class="mb-4 text-xs text-muted-foreground">
          修改后其他设备上的登录会自动下线，仅保留当前会话
        </div>
        <div class="space-y-3">
          <div>
            <label class="mb-1.5 block text-sm font-medium">原密码</label>
            <input
              v-model="pwd.old_password"
              autocomplete="current-password"
              class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
              placeholder="请输入当前密码"
              type="password"
            />
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium">新密码</label>
            <input
              v-model="pwd.new_password"
              autocomplete="new-password"
              class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
              placeholder="至少 6 位，英文/数字/符号，不能连续数字"
              type="password"
            />
            <p class="mt-1.5 text-xs text-muted-foreground">至少 6 位；只能使用英文大小写字母、数字和常见英文符号；不能包含中文、空格或 123/321/111 这类连续或重复数字段。</p>
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium">确认新密码</label>
            <input
              v-model="pwd.confirm_password"
              autocomplete="new-password"
              class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
              placeholder="请再次输入新密码"
              type="password"
            />
          </div>
        </div>
        <div class="mt-4 flex justify-end">
          <button
            class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60"
            :disabled="saving"
            type="button"
            @click="submitPassword"
          >
            <IconifyIcon class="size-4" icon="lucide:lock" />
            {{ saving ? '提交中...' : '确认修改密码' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
