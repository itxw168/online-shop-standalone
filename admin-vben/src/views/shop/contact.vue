<script lang="ts" setup>
import { onMounted, ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import { getShopContactApi, saveShopContactApi } from '#/api';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopContact' });

const loading = ref(false);
const saving = ref(false);
const contact = ref<Record<string, any>>({});

function normalize(res: Record<string, any>) {
  contact.value = {
    enable: Number(res?.enable ?? 1) === 1 || res?.enable === true,
    owner_name: String(res?.owner_name ?? '站长'),
    title: String(res?.title ?? ''),
    subtitle: String(res?.subtitle ?? ''),
    notice: String(res?.notice ?? ''),
    wechat: String(res?.wechat ?? ''),
    qq: String(res?.qq ?? ''),
    phone: String(res?.phone ?? ''),
    email: String(res?.email ?? ''),
    work_hours: String(res?.work_hours ?? ''),
    qr_url: String(res?.qr_url ?? ''),
    qr_tip: String(res?.qr_tip ?? ''),
    douyin_home: String(res?.douyin_home ?? ''),
    douyin_live: String(res?.douyin_live ?? ''),
    douyin_id: String(res?.douyin_id ?? ''),
    extra: String(res?.extra ?? ''),
    footer_note: String(res?.footer_note ?? ''),
  };
}

async function load() {
  loading.value = true;
  try {
    normalize(await getShopContactApi());
    markClean();
  } catch {
    message.error('联系方式页配置加载失败');
  } finally {
    loading.value = false;
  }
}

async function save(): Promise<boolean> {
  saving.value = true;
  try {
    const payload = { ...contact.value, enable: contact.value.enable ? 1 : 0 };
    normalize(await saveShopContactApi({ contact: payload }) || {});
    markClean();
    message.success('联系方式页已保存');
    return true;
  } catch {
    return false;
  } finally {
    saving.value = false;
  }
}

const { markClean } = useUnsavedGuard({
  reload: load,
  save,
  snapshot: () => stableSnapshot(contact.value),
});

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">联系方式</div>
        <div class="mt-1 text-sm text-muted-foreground">配置当前独立商城的 contact.php 联系方式页面内容，保存后前台立即生效</div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <a class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm hover:bg-accent" href="/contact.php" target="_blank" rel="noopener">
          <IconifyIcon class="size-4" icon="lucide:external-link" />预览前台页面
        </a>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="load">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />重新加载
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving || loading" type="button" @click="save">
          <IconifyIcon class="size-4" icon="lucide:save" />保存设置
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:contact" />页面信息</div>
      <label class="mb-4 inline-flex items-center gap-2 text-sm"><input v-model="contact.enable" class="size-4 accent-primary" type="checkbox" />启用联系方式页</label>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div><label class="mb-1.5 block text-sm font-medium">页面标题</label><input v-model="contact.title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">联系人称呼</label><input v-model="contact.owner_name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div class="lg:col-span-2"><label class="mb-1.5 block text-sm font-medium">副标题 / 简介</label><input v-model="contact.subtitle" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div class="lg:col-span-2"><label class="mb-1.5 block text-sm font-medium">顶部说明</label><textarea v-model="contact.notice" class="min-h-20 w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary" /></div>
        <div class="lg:col-span-2"><label class="mb-1.5 block text-sm font-medium">底部备注</label><textarea v-model="contact.footer_note" class="min-h-20 w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary" /></div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:list" />联系方式</div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div><label class="mb-1.5 block text-sm font-medium">微信号</label><input v-model="contact.wechat" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">QQ</label><input v-model="contact.qq" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">手机 / 电话</label><input v-model="contact.phone" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">邮箱</label><input v-model="contact.email" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">工作时间</label><input v-model="contact.work_hours" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">微信二维码地址</label><input v-model="contact.qr_url" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">二维码说明</label><input v-model="contact.qr_tip" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">抖音主页</label><input v-model="contact.douyin_home" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">抖音直播链接</label><input v-model="contact.douyin_live" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">抖音号</label><input v-model="contact.douyin_id" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div class="lg:col-span-2"><label class="mb-1.5 block text-sm font-medium">其他说明</label><textarea v-model="contact.extra" class="min-h-24 w-full rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary" /></div>
      </div>
    </div>
  </div>
</template>