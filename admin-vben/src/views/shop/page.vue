<script lang="ts" setup>
import { onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import { getShopPageApi, saveShopPageApi } from '#/api';
import RichTextEditor from '#/components/RichTextEditor.vue';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopPage' });

const loading = ref(false);
const saving = ref(false);
const form = ref<Record<string, any>>({});

async function load() {
  loading.value = true;
  try {
    const res = await getShopPageApi();
    form.value = {
      page_title: '',
      page_subtitle: '',
      announcement: '',
      brand_name: '',
      topbar_query: '',
      topbar_back: '',
      topbar_back_url: '',
      footer_title: '',
      footer_note: '',
      footer_link1_text: '',
      footer_link1_url: '',
      footer_link2_text: '',
      footer_link2_url: '',
      ...(res || {}),
    };
    markClean();
    return true;
  } catch {
    message.error('商城首页配置加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

async function save(): Promise<boolean> {
  saving.value = true;
  try {
    const res = await saveShopPageApi(form.value);
    form.value = res;
    markClean();
    message.success('商城首页配置已保存');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}

const { markClean } = useUnsavedGuard({
  reload: load,
  save,
  snapshot: () => stableSnapshot(form.value),
});

const fields: Array<{
  help?: string;
  key: string;
  label: string;
  placeholder?: string;
  staticText?: string;
  type?: 'static' | 'textarea';
  wide?: boolean;
}> = [
  { key: 'page_title', label: '商城标题' },
  { key: 'page_subtitle', label: '商城副标题' },
  { key: 'announcement', label: '公告栏', type: 'textarea', wide: true },
  { key: 'brand_name', label: '品牌名称（留空使用收款人名称）' },
  { key: 'topbar_query', label: '顶栏 · 查询订单文案' },
  { key: 'topbar_back', label: '顶栏 · 返回主站文案' },
  { key: 'topbar_back_url', label: '顶栏 · 返回主站地址', placeholder: '支持站内路径（如 ../）或完整网址（https://...）' },
  { key: 'footer_title', label: '页脚标题' },
  { key: 'footer_note', label: '页脚说明', type: 'textarea', wide: true },
  {
    key: 'footer_link1_fixed',
    label: '页脚链接 1（固定）',
    staticText: '订单查询 → 订单查询页（./query.php），固定不可修改',
    type: 'static',
    wide: true,
  },
  { key: 'footer_link2_text', label: '页脚链接 2 · 文案' },
  {
    key: 'footer_link2_url',
    label: '页脚链接 2 · 地址',
    placeholder: '支持站内路径（如 /contact.php）或完整网址（https://...）',
    help: '留空时首页不显示该链接；可填写 /contact.php 或任意外部网址。联系方式页内容请到「联系方式页」菜单配置。',
  },
];

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">首页配置</div>
        <div class="mt-1 text-sm text-muted-foreground">商城页面标题、公告、顶栏与页脚文案</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          重新加载
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving || loading" type="button" @click="save">
          <IconifyIcon class="size-4" icon="lucide:save" />
          保存文案
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div v-for="field in fields" :key="field.key" :class="field.wide ? 'lg:col-span-2' : ''">
          <label class="mb-1.5 block text-sm font-medium">{{ field.label }}</label>
          <div
            v-if="field.type === 'static'"
            class="flex min-h-9 items-center rounded-md border border-dashed border-border bg-muted/40 px-3 py-2 text-sm text-muted-foreground"
          >
            {{ field.staticText }}
          </div>
          <RichTextEditor
            v-else-if="field.type === 'textarea'"
            v-model="form[field.key]"
            min-height="110px"
            :placeholder="`请输入${field.label}内容`"
          />
          <input
            v-else
            v-model="form[field.key]"
            class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
            :placeholder="field.placeholder || ''"
          />
          <p v-if="field.type === 'textarea'" class="mt-1.5 text-xs text-muted-foreground">
            支持加粗、标题、列表、链接等富文本排版，可切换 Markdown 模式，前台自动安全渲染
          </p>
          <p v-if="field.help" class="mt-1.5 text-xs text-muted-foreground">
            {{ field.help }}
          </p>
        </div>
      </div>
    </div>
  </div>
</template>
