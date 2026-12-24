<script lang="ts" setup>
import { onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import {
  deleteShopUploadApi,
  getShopPayApi,
  saveShopPayApi,
  uploadShopImageApi,
} from '#/api';
import AdminSelect from '#/components/AdminSelect.vue';
import RichTextEditor from '#/components/RichTextEditor.vue';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopPay' });

const qrModeOptions = [
  { label: '聚合收款码（一个二维码）', value: 'aggregate' },
  { label: '分开收款码（微信 + 支付宝）', value: 'split' },
];
const codeModeOptions = [
  { label: '短备注码', value: 'short' },
  { label: '用客户微信作为备注码', value: 'wechat' },
  { label: '不使用备注码', value: 'none' },
];

const qrFields = [
  { key: 'qr_url', label: '聚合收款码地址', mode: 'aggregate' },
  { key: 'qr_wechat', label: '微信收款码地址', mode: 'split' },
  { key: 'qr_alipay', label: '支付宝收款码地址', mode: 'split' },
];

const loading = ref(false);
const loaded = ref(false);
const saving = ref(false);
const uploading = ref('');
const removing = ref('');
const pay = ref<Record<string, any>>({});
const form = ref<Record<string, any>>({});
const query = ref<Record<string, any>>({});
const originalUploads = ref<string[]>([]);
const sessionUploads = ref<string[]>([]);

function isUploadedUrl(url: any) {
  return String(url ?? '').startsWith('/uploads/shop/');
}

function collectUploads(obj: Record<string, any>) {
  return qrFields
    .map((f) => String(obj?.[f.key] ?? ''))
    .filter((url) => isUploadedUrl(url));
}

async function deleteUploadedFile(url: string) {
  if (!isUploadedUrl(url)) return true;
  try {
    await deleteShopUploadApi(url);
    return true;
  } catch {
    return false;
  }
}

const boolKeys = [
  'allow_regenerate',
];

const formBoolKeys = [
  'require_wechat',
  'require_phone',
  'require_book_time',
  'enable_booking',
  'enable_remark',
];

const queryBoolKeys = ['enable'];

function normalizeBool(obj: Record<string, any>, keys: string[], target: Record<string, any>) {
  for (const k of keys) {
    target[k] = Number(obj?.[k] ?? 0) === 1 || obj?.[k] === true;
  }
}

function applyResult(res: Record<string, any>) {
  pay.value = { ...(res.pay || {}) };
  form.value = { ...(res.form || {}) };
  query.value = { ...(res.query || {}) };
  normalizeBool(res.pay || {}, boolKeys, pay.value);
  normalizeBool(res.form || {}, formBoolKeys, form.value);
  normalizeBool(res.query || {}, queryBoolKeys, query.value);
  if (pay.value.qr_mode !== 'split') {
    pay.value.qr_mode = 'aggregate';
  }
  if (!['short', 'wechat', 'none'].includes(pay.value.code_mode)) {
    pay.value.code_mode = 'short';
  }
  originalUploads.value = collectUploads(pay.value);
  sessionUploads.value = [];
}

async function load() {
  loading.value = true;
  loaded.value = false;
  try {
    applyResult(await getShopPayApi());
    markClean();
    loaded.value = true;
    return true;
  } catch {
    message.error('商城收款与表单配置加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

function readFileAsDataUrl(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = () => resolve(String(reader.result || ''));
    reader.onerror = () => reject(new Error('读取图片失败'));
    reader.readAsDataURL(file);
  });
}

async function onPickImage(field: string, event: Event) {
  const input = event.target as HTMLInputElement;
  const file = input.files?.[0];
  input.value = '';
  if (!file) return;
  if (!/^image\/(png|jpe?g|gif|webp)$/i.test(file.type)) {
    message.warning('仅支持 PNG / JPG / GIF / WEBP 图片');
    return;
  }
  if (file.size > 5 * 1024 * 1024) {
    message.warning('图片大小不能超过 5MB');
    return;
  }
  uploading.value = field;
  try {
    const oldUrl = String(pay.value[field] ?? '');
    const dataUrl = await readFileAsDataUrl(file);
    const res = await uploadShopImageApi({ data: dataUrl, name: file.name });
    pay.value[field] = res.url || '';
    if (res.url) {
      sessionUploads.value.push(res.url);
    }
    // 同一会话内刚上传但尚未保存的图片被替换时可直接删除；已保存图片在保存成功后再清理
    if (isUploadedUrl(oldUrl) && oldUrl !== res.url && sessionUploads.value.includes(oldUrl)) {
      const ok = await deleteUploadedFile(oldUrl);
      if (ok) {
        sessionUploads.value = sessionUploads.value.filter((u) => u !== oldUrl);
      }
    }
    message.success('图片上传成功');
  } catch {
    // 统一错误提示
  } finally {
    uploading.value = '';
  }
}

async function removeQrFile(field: string) {
  const url = String(pay.value[field] ?? '');
  if (!url) return;
  removing.value = field;
  try {
    // 只有尚未保存的新上传文件可以立即删除；已保存的图片要等保存成功、
    // 确认新配置不再引用后再由 save() 清理，避免取消/保存失败后裂图。
    if (isUploadedUrl(url) && sessionUploads.value.includes(url)) {
      const ok = await deleteUploadedFile(url);
      if (!ok) {
        message.error('删除服务器图片失败，请稍后重试');
        return;
      }
      sessionUploads.value = sessionUploads.value.filter((u) => u !== url);
    }
    pay.value[field] = '';
    message.success('已从表单移除，保存设置后生效');
  } finally {
    removing.value = '';
  }
}

async function save(): Promise<boolean> {
  if (!loaded.value) {
    message.warning('配置尚未加载成功，请先点击重新加载');
    return false;
  }
  saving.value = true;
  try {
    const beforeUploads = collectUploads(pay.value);
    const savedOriginals = [...originalUploads.value];
    const res = await saveShopPayApi({
      pay: {
        ...pay.value,
        allow_regenerate: !!pay.value.allow_regenerate,
      },
      form: {
        ...form.value,
        require_wechat: !!form.value.require_wechat,
        require_phone: !!form.value.require_phone,
        require_book_time: !!form.value.require_book_time,
        enable_booking: !!form.value.enable_booking,
        enable_remark: !!form.value.enable_remark,
      },
      query: {
        ...query.value,
        enable: !!query.value.enable,
      },
    });
    applyResult(res);
    const afterSet = new Set(collectUploads(pay.value));
    const candidates = new Set([...savedOriginals, ...beforeUploads]);
    for (const oldUrl of candidates) {
      if (!afterSet.has(oldUrl)) {
        await deleteUploadedFile(oldUrl);
      }
    }
    markClean();
    message.success('商城设置已保存');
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
  snapshot: () =>
    stableSnapshot({
      form: form.value,
      pay: pay.value,
      query: query.value,
    }),
});

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">收款配置</div>
        <div class="mt-1 text-sm text-muted-foreground">收款码、下单表单与订单查询设置</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          重新加载
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving || loading || !loaded" type="button" @click="save">
          <IconifyIcon class="size-4" icon="lucide:save" />
          保存设置
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold">
        <IconifyIcon class="size-5 text-primary" icon="lucide:wallet" />
        收款设置
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium">收款码模式</label>
          <AdminSelect v-model="pay.qr_mode" :options="qrModeOptions" />
          <p class="mt-1.5 text-xs text-muted-foreground">
            {{ pay.qr_mode === 'split' ? '分开收款码：前台展示微信、支付宝两个收款码' : '聚合收款码：前台只展示一个聚合收款码' }}
          </p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">收款人名称</label>
          <input v-model="pay.payee_name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <template v-for="f in qrFields" :key="f.key">
          <div v-if="(pay.qr_mode === 'split') === (f.mode === 'split')">
            <label class="mb-1.5 block text-sm font-medium">{{ f.label }}</label>
            <div class="flex items-center gap-2">
              <input
                v-model="pay[f.key]"
                class="h-9 min-w-0 flex-1 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
                placeholder="支持上传图片与填写图片直链"
              />
              <label
                class="inline-flex h-9 shrink-0 cursor-pointer items-center gap-1 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-accent"
                :class="{ 'pointer-events-none opacity-60': uploading === f.key }"
              >
                <IconifyIcon class="size-4" icon="lucide:image-up" />
                {{ uploading === f.key ? '上传中...' : '上传图片' }}
                <input
                  class="hidden"
                  type="file"
                  accept="image/png,image/jpeg,image/gif,image/webp"
                  @change="onPickImage(String(f.key), $event)"
                />
              </label>
            </div>
            <div v-if="pay[f.key]" class="mt-2 flex items-center gap-2 rounded-md border border-border/70 bg-muted/30 p-2">
              <img :src="pay[f.key]" alt="收款码预览" class="size-16 shrink-0 rounded border border-border bg-white object-contain" />
              <span class="min-w-0 flex-1 break-all text-xs text-muted-foreground">{{ pay[f.key] }}</span>
              <button
                class="shrink-0 rounded-md border border-border px-2 py-1 text-xs text-muted-foreground transition hover:bg-accent disabled:opacity-60"
                type="button"
                :disabled="removing === f.key"
                @click="removeQrFile(String(f.key))"
              >
                {{ removing === f.key ? '移除中...' : '移除' }}
              </button>
            </div>
          </div>
        </template>
        <div>
          <label class="mb-1.5 block text-sm font-medium">收款提示语</label>
          <input v-model="pay.qr_tip" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">备注码模式</label>
          <AdminSelect v-model="pay.code_mode" :options="codeModeOptions" />
          <p class="mt-1.5 text-xs text-muted-foreground">
            {{ pay.code_mode === 'none' ? '不使用备注码：前台付款弹窗不再显示备注码区域' : pay.code_mode === 'wechat' ? '使用客户微信作为备注码：前台提示客户在备注中填写自己的微信' : '短备注码：系统为订单生成随机短码，客户付款时填写在备注中' }}
          </p>
        </div>
        <div v-if="pay.code_mode === 'short'">
          <label class="mb-1.5 block text-sm font-medium">备注码长度（2-6）</label>
          <input v-model="pay.code_length" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" min="2" max="6" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">未付款订单自动失效（分钟，0 关闭）</label>
          <input v-model="pay.unpaid_expire_minutes" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">已失效订单保留天数（0 永久）</label>
          <input v-model="pay.expired_keep_days" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">联系管理员链接地址</label>
          <input
            v-model="pay.contact_admin_url"
            class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
            placeholder="支持站内路径（如 /contact.php）或完整网址（https://...）"
          />
          <p class="mt-1.5 text-xs text-muted-foreground">
            可单独填写任意网址（如 https://... ），也可填站内联系方式页 /contact.php；留空则前台不显示该按钮。
          </p>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">联系管理员按钮文案</label>
          <input v-model="pay.contact_admin_text" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div class="lg:col-span-2">
          <label class="mb-1.5 block text-sm font-medium">支付弹窗提示语</label>
          <RichTextEditor v-model="pay.tips" min-height="90px" placeholder="请输入付款提示，支持富文本或 Markdown 排版" />
        </div>
      </div>
      <div v-if="pay.code_mode === 'short'" class="mt-4">
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="pay.allow_regenerate" class="size-4 accent-primary" type="checkbox" />
          允许客户重新生成备注码
        </label>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold">
        <IconifyIcon class="size-5 text-primary" icon="lucide:clipboard-list" />
        下单表单设置
      </div>
      <div class="flex flex-wrap gap-x-6 gap-y-3">
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="form.require_wechat" class="size-4 accent-primary" type="checkbox" />
          微信号必填
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="form.require_phone" class="size-4 accent-primary" type="checkbox" />
          手机号必填
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="form.require_book_time" class="size-4 accent-primary" type="checkbox" />
          预约时间必填
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="form.enable_booking" class="size-4 accent-primary" type="checkbox" />
          启用提前预约
        </label>
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="form.enable_remark" class="size-4 accent-primary" type="checkbox" />
          启用备注
        </label>
      </div>
      <div class="mt-4">
        <label class="mb-1.5 block text-sm font-medium">表单提示文案</label>
        <RichTextEditor v-model="form.notice" min-height="90px" placeholder="请输入下单表单提示，支持富文本或 Markdown 排版" />
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold">
        <IconifyIcon class="size-5 text-primary" icon="lucide:search" />
        订单查询设置
      </div>
      <div class="mb-4">
        <label class="inline-flex items-center gap-2 text-sm">
          <input v-model="query.enable" class="size-4 accent-primary" type="checkbox" />
          启用前台订单查询
        </label>
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium">查询页标题</label>
          <input v-model="query.page_title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div class="lg:col-span-2">
          <label class="mb-1.5 block text-sm font-medium">查询页提示</label>
          <RichTextEditor v-model="query.page_tip" min-height="90px" placeholder="请输入订单查询页提示，支持富文本或 Markdown 排版" />
        </div>
      </div>
    </div>
  </div>
</template>
