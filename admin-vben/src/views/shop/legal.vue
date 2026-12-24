<script lang="ts" setup>
import { onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import { getShopLegalApi, saveShopLegalApi } from '#/api';
import RichTextEditor from '#/components/RichTextEditor.vue';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopLegal' });

const loading = ref(false);
const saving = ref(false);
const form = ref<Record<string, any>>({});

function normalize(res: Record<string, any> | null | undefined) {
  const data = res || {};
  return {
    ...data,
    privacy_enabled: Boolean(data.privacy_enabled),
    terms_enabled: Boolean(data.terms_enabled),
    show_frontend_footer: Boolean(data.show_frontend_footer),
    show_admin_footer: Boolean(data.show_admin_footer),
  };
}

async function load() {
  loading.value = true;
  try {
    const res = await getShopLegalApi();
    form.value = normalize(res);
    markClean();
    return true;
  } catch {
    message.error('协议与隐私设置加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

async function save(): Promise<boolean> {
  saving.value = true;
  try {
    const res = await saveShopLegalApi(form.value);
    form.value = normalize(res);
    markClean();
    window.dispatchEvent(new Event('shop-legal-footer-updated'));
    message.success('协议与隐私设置已保存');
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

function resetContent(doc: 'privacy' | 'terms') {
  const key = `${doc}_content`;
  form.value[key] = form.value[`default_${key}`] || '';
  message.info('已恢复内置默认正文，点击保存后生效');
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">协议与隐私</div>
        <div class="mt-1 text-sm text-muted-foreground">开关隐私政策与用户协议、设置页脚展示位置并编辑协议正文</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          重新加载
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving || loading" type="button" @click="save">
          <IconifyIcon class="size-4" icon="lucide:save" />
          保存设置
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="text-base font-semibold">启用与展示位置</div>
      <div class="mt-1 text-xs leading-6 text-muted-foreground">
        关闭某份协议后，其公开页面不再可访问，页脚也不会显示该链接。正文默认使用下方内置文本，可自行编辑；修改联系方式或经营者名称后，内置占位符会自动替换为最新值。
      </div>
      <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border p-3 text-sm">
          <input v-model="form.privacy_enabled" class="mt-0.5 size-4" type="checkbox" />
          <span><strong>启用隐私政策</strong><br /><span class="text-xs text-muted-foreground">允许访问 /privacy.php</span></span>
        </label>
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border p-3 text-sm">
          <input v-model="form.terms_enabled" class="mt-0.5 size-4" type="checkbox" />
          <span><strong>启用用户协议</strong><br /><span class="text-xs text-muted-foreground">允许访问 /terms.php</span></span>
        </label>
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border p-3 text-sm">
          <input v-model="form.show_frontend_footer" class="mt-0.5 size-4" type="checkbox" />
          <span><strong>在前台页脚展示</strong><br /><span class="text-xs text-muted-foreground">首页、订单查询、联系我们、协议页的页脚</span></span>
        </label>
        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-border p-3 text-sm">
          <input v-model="form.show_admin_footer" class="mt-0.5 size-4" type="checkbox" />
          <span><strong>在管理后台页脚展示</strong><br /><span class="text-xs text-muted-foreground">登录管理后台后底部显示已启用的协议链接</span></span>
        </label>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="text-base font-semibold">隐私政策</div>
          <div class="mt-1 text-xs text-muted-foreground">当前：{{ form.privacy_content_is_default ? '内置默认正文' : '后台已编辑正文' }} · 更新日期 {{ form.updated_at || '—' }}</div>
        </div>
        <div class="flex items-center gap-3 text-xs">
          <a class="text-primary hover:underline" href="/privacy.php" rel="noopener" target="_blank">预览前台页面</a>
          <button class="rounded-md border border-border px-3 py-1.5" type="button" @click="resetContent('privacy')">恢复内置默认正文</button>
        </div>
      </div>
      <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium">页脚链接文案 / 页面标题</label>
        <input v-model="form.privacy_title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" maxlength="30" />
      </div>
      <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium">隐私政策正文</label>
        <RichTextEditor v-model="form.privacy_content" min-height="360px" placeholder="请输入隐私政策正文，支持富文本或 Markdown" />
        <div class="mt-2 text-xs leading-6 text-muted-foreground">
          支持富文本或 Markdown。可使用占位符：<code v-pre>{{ operator }}</code> 经营者名称、<code v-pre>{{ brand }}</code> 品牌名、<code v-pre>{{ contact }}</code> 当前联系方式、<code v-pre>{{ expire_days }}</code> 失效订单保留天数。保存时自动使用安全的富文本，不能写入脚本或样式。
        </div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <div class="text-base font-semibold">用户协议</div>
          <div class="mt-1 text-xs text-muted-foreground">当前：{{ form.terms_content_is_default ? '内置默认正文' : '后台已编辑正文' }} · 更新日期 {{ form.updated_at || '—' }}</div>
        </div>
        <div class="flex items-center gap-3 text-xs">
          <a class="text-primary hover:underline" href="/terms.php" rel="noopener" target="_blank">预览前台页面</a>
          <button class="rounded-md border border-border px-3 py-1.5" type="button" @click="resetContent('terms')">恢复内置默认正文</button>
        </div>
      </div>
      <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium">页脚链接文案 / 页面标题</label>
        <input v-model="form.terms_title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" maxlength="30" />
      </div>
      <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium">用户协议正文</label>
        <RichTextEditor v-model="form.terms_content" min-height="360px" placeholder="请输入用户协议正文，支持富文本或 Markdown" />
        <div class="mt-2 text-xs leading-6 text-muted-foreground">
          支持富文本或 Markdown。可使用与隐私政策相同的占位符；修改后请检查正文中对《隐私政策》的手动引用是否仍符合当前设置。
        </div>
      </div>
    </div>
  </div>
</template>
