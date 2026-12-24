<script lang="ts" setup>
import { onMounted, ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import {
  getShopBrandingApi,
  resetShopBrandImageApi,
  saveShopBrandingApi,
  uploadShopBrandImageApi,
} from '#/api';
import { useBrandingStore } from '#/store';

defineOptions({ name: 'ShopBranding' });

const brandingStore = useBrandingStore();
const loading = ref(false);
const loaded = ref(false);
const uploading = ref('');
const logoUrl = ref('/manage/logo.png');
const faviconUrl = ref('/manage/favicon.ico');
const logoInput = ref<HTMLInputElement | null>(null);
const faviconInput = ref<HTMLInputElement | null>(null);

function apply(res: Record<string, any>) {
  logoUrl.value = String(res?.logo_url || '/manage/logo.png');
  faviconUrl.value = String(res?.favicon_url || '/manage/favicon.ico');
}

async function load() {
  loading.value = true;
  loaded.value = false;
  try {
    apply(await getShopBrandingApi());
    loaded.value = true;
  } catch {
    message.error('版权配置加载失败');
  } finally {
    loading.value = false;
  }
}

function readDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = () => reject(new Error('读取图片失败'));
    reader.onload = () => resolve(String(reader.result || ''));
    reader.readAsDataURL(file);
  });
}

async function onPick(event: Event, kind: 'favicon' | 'logo') {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  if (!file) return;
  if (!/^image\/(png|jpe?g|webp)$/i.test(file.type)) {
    message.warning('仅支持 PNG / JPG / WEBP 图片');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    message.warning('图片大小不能超过 5MB');
    return;
  }
  uploading.value = kind;
  try {
    const data = await readDataUrl(file);
    apply(await uploadShopBrandImageApi({ data, kind, name: file.name }));
    await brandingStore.load(true);
    message.success(kind === 'logo' ? 'Logo 已更新' : '网站图标已更新');
  } catch {
    message.error('图片上传失败');
  } finally {
    uploading.value = '';
  }
}

async function reset(kind: 'favicon' | 'logo') {
  uploading.value = kind;
  try {
    apply(await resetShopBrandImageApi(kind));
    await brandingStore.load(true);
    message.success('已恢复默认图片');
  } catch {
    message.error('恢复默认图片失败');
  } finally {
    uploading.value = '';
  }
}

async function saveUrls() {
  if (!loaded.value) {
    message.warning('品牌配置尚未加载成功，请先重新加载');
    return;
  }
  uploading.value = 'save';
  try {
    apply(await saveShopBrandingApi({ logo_url: logoUrl.value.trim(), favicon_url: faviconUrl.value.trim() }));
    await brandingStore.load(true);
    message.success('版权配置已保存');
  } catch {
    message.error('保存失败');
  } finally {
    uploading.value = '';
  }
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">版权配置</div>
        <div class="mt-1 text-sm text-muted-foreground">修改后台 Logo 与浏览器网站图标；更改后会同步到登录页和后台侧边栏。</div>
      </div>
      <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="load">
        <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />重新加载
      </button>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="text-base font-semibold">后台 Logo</div>
        <div class="mt-2 text-sm text-muted-foreground">登录页和后台侧边栏使用。建议 256×256 PNG，支持 PNG/JPG/WEBP。</div>
        <div class="mt-5 flex items-center gap-4">
          <img :src="logoUrl" alt="Logo 预览" class="size-24 rounded-xl border border-border bg-muted object-contain p-1" />
          <div class="flex flex-col gap-2">
            <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="!!uploading" @click="logoInput?.click()">
              <IconifyIcon class="size-4" :class="{ 'animate-spin': uploading === 'logo' }" icon="lucide:upload" />{{ uploading === 'logo' ? '上传中...' : '上传 Logo' }}
            </button>
            <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="!!uploading" @click="reset('logo')">恢复默认 Logo</button>
            <input ref="logoInput" class="hidden" type="file" accept="image/png,image/jpeg,image/webp" @change="onPick($event, 'logo')" />
          </div>
        </div>
      </div>

      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="text-base font-semibold">网站图标（Favicon）</div>
        <div class="mt-2 text-sm text-muted-foreground">浏览器标签图标及前台页面图标。建议 64×64 PNG，支持 PNG/JPG/WEBP。</div>
        <div class="mt-5 flex items-center gap-4">
          <img :src="faviconUrl" alt="Favicon 预览" class="size-16 rounded-lg border border-border bg-muted object-contain p-1" />
          <div class="flex flex-col gap-2">
            <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="!!uploading" @click="faviconInput?.click()">
              <IconifyIcon class="size-4" :class="{ 'animate-spin': uploading === 'favicon' }" icon="lucide:upload" />{{ uploading === 'favicon' ? '上传中...' : '上传网站图标' }}
            </button>
            <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="!!uploading" @click="reset('favicon')">恢复默认网站图标</button>
            <input ref="faviconInput" class="hidden" type="file" accept="image/png,image/jpeg,image/webp" @change="onPick($event, 'favicon')" />
          </div>
        </div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="text-base font-semibold">高级：图片地址</div>
      <div class="mt-2 text-xs text-muted-foreground">也可以直接填写站内或 https 图片地址。默认地址为 /manage/logo.png 和 /manage/favicon.ico。</div>
      <div class="mt-4 grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div><label class="mb-1.5 block text-sm font-medium">Logo 地址</label><input v-model="logoUrl" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
        <div><label class="mb-1.5 block text-sm font-medium">Favicon 地址</label><input v-model="faviconUrl" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" /></div>
      </div>
      <button class="mt-4 inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="!!uploading || !loaded" @click="saveUrls">
        <IconifyIcon class="size-4" icon="lucide:save" />{{ uploading === 'save' ? '保存中...' : '保存图片地址' }}
      </button>
    </div>
  </div>
</template>
