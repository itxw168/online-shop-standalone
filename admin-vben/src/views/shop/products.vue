<script lang="ts" setup>
import { computed, onActivated, onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import {
  deleteShopProductApi,
  getShopProductsApi,
  moveShopProductApi,
  saveShopProductApi,
  uploadShopImageApi,
} from '#/api';
import AdminDetailModal from '#/components/AdminDetailModal.vue';
import AdminSelect from '#/components/AdminSelect.vue';
import RichTextEditor from '#/components/RichTextEditor.vue';
import { stripHtml } from '#/utils/html';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopProducts' });

const loading = ref(false);
const saving = ref(false);
const products = ref<Record<string, any>[]>([]);
const categories = ref<Record<string, any>[]>([]);
const filterCategory = ref('');
const keyword = ref('');

onActivated(() => {
  // 每次进入商品管理默认展示全部分类
  filterCategory.value = '';
});

const categoryName = (key: string) => {
  const cat = categories.value.find((c) => String(c.key) === key);
  return cat ? String(cat.name) : key || '未分类';
};

const filterCategoryOptions = computed(() => [
  { label: '全部分类', value: '' },
  ...categories.value.map((cat) => ({ label: String(cat.name ?? ''), value: String(cat.key ?? '') })),
]);
const productCategoryOptions = computed(() => [
  { label: '未分类', value: '' },
  ...categories.value.map((cat) => ({ label: String(cat.name ?? ''), value: String(cat.key ?? '') })),
]);

const viewOpen = ref(false);
const viewTarget = ref<Record<string, any> | null>(null);
const viewFields = computed(() => {
  const item = viewTarget.value;
  if (!item) return [];
  return [
    { label: '商品名称', value: item.name },
    { label: '所属分类', value: categoryName(String(item.category || '')) },
    { label: '标签', value: Array.isArray(item.tags) ? item.tags.join('、') : item.tags },
    { label: '商品描述', value: stripHtml(item.desc) },
    { label: '价格', value: `￥${priceText(item.price)} / ${item.unit || '次'}` },
    { label: '库存', value: Number(item.stock) < 0 ? '不限' : item.stock },
    { label: '支持方式', value: `${Number(item.allow_now) === 1 ? '立即下单' : ''}${Number(item.allow_booking) === 1 ? ' 提前预约' : ''}`.trim() || '-' },
    { label: '状态', value: item.status === 'on' ? '上架' : '下架' },
    { label: '图标', value: item.icon },
    { label: '图片地址', value: item.image },
  ];
});

function openViewModal(product: Record<string, any>) {
  viewTarget.value = product;
  viewOpen.value = true;
}

const filtered = computed(() => {
  const kw = keyword.value.trim().toLowerCase();
  return products.value.filter((p) => {
    if (filterCategory.value && String(p.category || '') !== filterCategory.value) return false;
    if (kw) {
      return (
        String(p.name || '').toLowerCase().includes(kw) ||
        stripHtml(p.desc).toLowerCase().includes(kw) ||
        String((p.tags || []).join(' ')).toLowerCase().includes(kw)
      );
    }
    return true;
  });
});

async function load() {
  loading.value = true;
  try {
    const res = await getShopProductsApi();
    products.value = res.products || [];
    categories.value = res.categories || [];
    return true;
  } catch {
    message.error('商品加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

const modal = ref(false);
const modalMaximized = ref(false);
const editingId = ref('');
const draft = ref<Record<string, any>>({});
const productImageInput = ref<HTMLInputElement | null>(null);
const uploadingProductImage = ref(false);

function pickProductImage() {
  productImageInput.value?.click();
}

async function onProductImageFile(event: Event) {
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
  uploadingProductImage.value = true;
  try {
    const data = await new Promise<string>((resolve, reject) => {
      const reader = new FileReader();
      reader.onerror = () => reject(new Error('读取图片失败'));
      reader.onload = () => resolve(String(reader.result || ''));
      reader.readAsDataURL(file);
    });
    const res = await uploadShopImageApi({ data, name: file.name });
    if (!res?.url) throw new Error('未返回图片地址');
    draft.value.image = String(res.url);
    message.success('商品图片已上传');
  } catch {
    message.error('商品图片上传失败');
  } finally {
    uploadingProductImage.value = false;
  }
}
const formBaseline = ref('');

const { markClean } = useUnsavedGuard({
  save: () => saveProduct(),
  snapshot: () => {
    if (!modal.value) return '';
    const cur = stableSnapshot({ draft: draft.value, editingId: editingId.value });
    return cur === formBaseline.value ? '' : cur;
  },
});
markClean();

function openModal(product?: Record<string, any>) {
  editingId.value = product ? String(product.id) : '';
  draft.value = {
    id: editingId.value,
    name: String(product?.name ?? ''),
    category: String(product?.category ?? ''),
    tagsText: Array.isArray(product?.tags) ? product.tags.join('、') : String(product?.tags ?? ''),
    desc: String(product?.desc ?? ''),
    image: String(product?.image ?? ''),
    icon: String(product?.icon ?? ''),
    price: Number(product?.price ?? 0),
    unit: String(product?.unit ?? '次'),
    stock: Number(product?.stock ?? -1),
    allow_now: product ? Number(product?.allow_now ?? 0) === 1 : true,
    allow_booking: product ? Number(product?.allow_booking ?? 0) === 1 : true,
    status_on: product ? String(product?.status ?? 'on') === 'on' : true,
  };
  formBaseline.value = stableSnapshot({ draft: draft.value, editingId: editingId.value });
  modalMaximized.value = false;
  modal.value = true;
}

async function saveProduct(): Promise<boolean> {
  if (!String(draft.value.name || '').trim()) {
    message.warning('请填写商品名称');
    return false;
  }
  const price = Number(draft.value.price);
  if (!Number.isFinite(price) || price < 0) {
    message.warning('商品价格不能为空，且不能为负数');
    return false;
  }
  const stock = Number(draft.value.stock);
  if (!Number.isInteger(stock) || stock < -1) {
    message.warning('库存只能填写 -1（不限）或非负整数');
    return false;
  }
  saving.value = true;
  try {
    const res = await saveShopProductApi({
      ...draft.value,
      tags: draft.value.tagsText,
      allow_now: !!draft.value.allow_now,
      allow_booking: !!draft.value.allow_booking,
      status_on: !!draft.value.status_on,
    });
    products.value = res.products || [];
    modal.value = false;
    message.success(res.updated ? '商品已更新' : '商品已新增');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}

function removeProduct(product: Record<string, any>) {
  Modal.confirm({
    title: '删除商品',
    content: `确定删除商品「${product.name}」吗？`,
    okText: '删除',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      try {
        const res = await deleteShopProductApi(String(product.id));
        products.value = res.products || [];
        message.success('商品已删除');
      } catch {
        // 统一错误提示
      }
    },
  });
}

async function move(product: Record<string, any>, dir: 'down' | 'up') {
  try {
    const res = await moveShopProductApi(String(product.id), dir);
    products.value = res.products || [];
  } catch {
    // 统一错误提示
  }
}

function priceText(v: any) {
  const n = Number(v || 0);
  return String(Number.isFinite(n) ? n : 0);
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">商品管理</div>
        <div class="mt-1 text-sm text-muted-foreground">管理商城的虚拟商品与远程服务</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="loading" type="button" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          刷新
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:package" />
          商品列表
          <span class="text-sm font-normal text-muted-foreground">
            共 {{ products.length }} 件，当前显示 {{ filtered.length }} 件
          </span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <AdminSelect v-model="filterCategory" :options="filterCategoryOptions" />
          <input v-model="keyword" class="h-9 w-48 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="搜索名称 / 描述 / 标签" />
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground" type="button" @click="openModal()">
            <IconifyIcon class="size-4" icon="lucide:plus" />
            新增商品
          </button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[1080px] table-fixed border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-xs text-muted-foreground">
              <th class="w-[30%] px-3 py-2.5 font-medium">商品</th>
              <th class="w-[9%] px-3 py-2.5 font-medium">分类</th>
              <th class="w-[9%] px-3 py-2.5 font-medium">价格</th>
              <th class="w-[7%] px-3 py-2.5 font-medium">库存</th>
              <th class="w-[10%] px-3 py-2.5 font-medium">下单方式</th>
              <th class="w-[7%] px-3 py-2.5 font-medium">状态</th>
              <th class="w-[28%] px-3 py-2.5 text-right font-medium">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="filtered.length === 0">
              <td class="px-3 py-10 text-center text-muted-foreground" colspan="7">{{ loading ? '加载中...' : '暂无商品' }}</td>
            </tr>
            <tr v-for="(item, index) in filtered" :key="item.id" class="border-b border-border/70 last:border-b-0 hover:bg-muted/30">
              <td class="px-3 py-3">
                <div class="flex items-start gap-2">
                  <span class="text-lg">{{ item.icon || '📦' }}</span>
                  <div class="min-w-0 flex-1">
                    <div class="truncate font-medium" :title="item.name">{{ item.name }}</div>
                    <div class="mt-0.5 line-clamp-1 text-xs text-muted-foreground" :title="stripHtml(item.desc)">{{ stripHtml(item.desc) }}</div>
                    <div v-if="Array.isArray(item.tags) && item.tags.length" class="mt-1 flex flex-wrap gap-1">
                      <span v-for="t in item.tags" :key="t" class="rounded bg-muted px-1.5 py-0.5 text-[11px] text-muted-foreground">{{ t }}</span>
                    </div>
                  </div>
                </div>
              </td>
              <td class="px-3 py-3 text-xs">
                <div class="truncate" :title="categoryName(String(item.category || ''))">{{ categoryName(String(item.category || '')) }}</div>
              </td>
              <td class="px-3 py-3 font-medium">￥{{ priceText(item.price) }}<span class="text-xs font-normal text-muted-foreground">/{{ item.unit }}</span></td>
              <td class="px-3 py-3 text-xs">{{ Number(item.stock) < 0 ? '不限' : item.stock }}</td>
              <td class="px-3 py-3 text-xs text-muted-foreground">
                <span v-if="Number(item.allow_now) === 1">立即</span>
                <span v-if="Number(item.allow_booking) === 1"> / 预约</span>
              </td>
              <td class="px-3 py-3">
                <span class="rounded px-2 py-0.5 text-xs" :class="item.status === 'on' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-600'">
                  {{ item.status === 'on' ? '上架' : '下架' }}
                </span>
              </td>
              <td class="px-3 py-3">
                <div class="flex items-center justify-end gap-1.5">
                  <button v-if="!filterCategory && !keyword.trim()" class="inline-flex h-8 w-7 items-center justify-center rounded-md border border-border bg-background text-muted-foreground transition hover:bg-accent disabled:opacity-40" :disabled="index === 0" title="上移" type="button" @click="move(item, 'up')">
                    <IconifyIcon class="size-3.5" icon="lucide:chevron-up" />
                  </button>
                  <button v-if="!filterCategory && !keyword.trim()" class="inline-flex h-8 w-7 items-center justify-center rounded-md border border-border bg-background text-muted-foreground transition hover:bg-accent disabled:opacity-40" :disabled="index === filtered.length - 1" title="下移" type="button" @click="move(item, 'down')">
                    <IconifyIcon class="size-3.5" icon="lucide:chevron-down" />
                  </button>
                  <button class="inline-flex h-8 items-center gap-1 rounded-md border border-border bg-background px-2.5 text-xs" type="button" @click="openViewModal(item)">
                    <IconifyIcon class="size-3.5" icon="lucide:eye" />
                    查看
                  </button>
                  <button class="inline-flex h-8 items-center gap-1 rounded-md border border-border bg-background px-2.5 text-xs" type="button" @click="openModal(item)">
                    <IconifyIcon class="size-3.5" icon="lucide:pencil" />
                    编辑
                  </button>
                  <button class="inline-flex h-8 items-center gap-1 rounded-md border border-destructive/30 bg-background px-2.5 text-xs text-destructive" type="button" @click="removeProduct(item)">
                    <IconifyIcon class="size-3.5" icon="lucide:trash-2" />
                    删除
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <AdminDetailModal v-model:open="viewOpen" :fields="viewFields" title="商品详情" />

    <Teleport to="body">
      <div v-if="modal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/45 p-4" @click.self="modal = false">
        <div
          class="flex flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl transition-all duration-200"
          :class="modalMaximized ? 'h-[94vh] max-h-[95vh] w-[96vw] max-w-none' : 'max-h-[90vh] w-[95vw] max-w-5xl'"
        >
          <div class="flex shrink-0 items-center justify-between gap-2 border-b border-border px-6 py-4">
            <div class="flex flex-wrap items-center gap-2 font-semibold">
              {{ editingId ? '编辑商品' : '新增商品' }}
              <span v-if="editingId" class="rounded-full bg-primary/10 px-2 py-0.5 text-xs font-normal text-primary">编辑已有商品</span>
            </div>
            <div class="flex items-center gap-1">
              <button
                class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground"
                :title="modalMaximized ? '缩小窗口' : '放大窗口'"
                type="button"
                @click="modalMaximized = !modalMaximized"
              >
                <IconifyIcon class="size-4" :icon="modalMaximized ? 'lucide:minimize-2' : 'lucide:maximize-2'" />
              </button>
              <button class="flex size-8 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground" title="关闭" type="button" @click="modal = false">
                <IconifyIcon class="size-4" icon="lucide:x" />
              </button>
            </div>
          </div>
          <div class="itxw-modal-scroll flex-1 space-y-4 overflow-y-auto px-6 py-5">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-sm font-medium">商品名称 <span class="text-destructive">*</span></label>
                <input v-model="draft.name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium">所属分类</label>
                <AdminSelect v-model="draft.category" :options="productCategoryOptions" />
              </div>
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium">商品描述</label>
              <RichTextEditor
                v-model="draft.desc"
                min-height="100px"
                placeholder="请输入商品描述，支持富文本或 Markdown 排版"
              />
            </div>
            <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
              <div>
                <label class="mb-1.5 block text-sm font-medium">价格（元）</label>
                <input v-model="draft.price" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" min="0" step="0.01" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium">单位</label>
                <input v-model="draft.unit" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium">库存（-1 不限）</label>
                <input v-model="draft.stock" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" min="-1" step="1" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium">图标（emoji）</label>
                <input v-model="draft.icon" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
              </div>
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium">标签（逗号或顿号分隔）</label>
              <input v-model="draft.tagsText" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium">图片地址</label>
              <div class="flex flex-wrap gap-2"><input v-model="draft.image" class="h-9 min-w-0 flex-1 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="https://... 或 /uploads/shop/..." /><button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" type="button" :disabled="uploadingProductImage" @click="pickProductImage"><IconifyIcon class="size-4" :class="{ 'animate-spin': uploadingProductImage }" icon="lucide:upload" />{{ uploadingProductImage ? '上传中...' : '上传图片' }}</button><input ref="productImageInput" class="hidden" type="file" accept="image/png,image/jpeg,image/gif,image/webp" @change="onProductImageFile" /></div><div v-if="draft.image" class="mt-2"><img :src="draft.image" alt="商品图片预览" class="h-20 w-20 rounded-md border border-border bg-muted object-contain p-1" /></div>
            </div>
            <div class="flex flex-wrap gap-6">
              <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="draft.allow_now" class="size-4 accent-primary" type="checkbox" />
                支持立即下单
              </label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="draft.allow_booking" class="size-4 accent-primary" type="checkbox" />
                支持提前预约
              </label>
              <label class="inline-flex items-center gap-2 text-sm">
                <input v-model="draft.status_on" class="size-4 accent-primary" type="checkbox" />
                上架销售
              </label>
            </div>
          </div>
          <div class="flex shrink-0 justify-end gap-2 border-t border-border px-6 py-4">
            <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm" type="button" @click="modal = false">取消</button>
            <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving" type="button" @click="saveProduct">保存</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
