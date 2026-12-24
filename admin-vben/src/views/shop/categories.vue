<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import {
  deleteShopCategoryApi,
  getShopProductsApi,
  saveShopCategoryApi,
} from '#/api';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopCategories' });

const loading = ref(false);
const saving = ref(false);
const categories = ref<Record<string, any>[]>([]);
const products = ref<Record<string, any>[]>([]);
const keyword = ref('');

const filteredCategories = computed(() => {
  const kw = keyword.value.trim().toLowerCase();
  return categories.value
    .map((cat, index) => ({ cat, index }))
    .filter(({ cat }) => {
      if (!kw) return true;
      return (
        String(cat.name || '').toLowerCase().includes(kw) ||
        String(cat.key || '').toLowerCase().includes(kw)
      );
    });
});

const modal = ref(false);
const draft = ref({ new_key: '', new_name: '' });
const createBaseline = ref('');

const renameModal = ref(false);
const renameDraft = ref({ old_key: '', name: '' });
const renameBaseline = ref('');

const { markClean } = useUnsavedGuard({
  save: async () => {
    if (modal.value) return createCategory();
    if (renameModal.value) return submitRename();
    return true;
  },
  snapshot: () => {
    if (modal.value) {
      const cur = stableSnapshot(draft.value);
      return cur === createBaseline.value ? '' : cur;
    }
    if (renameModal.value) {
      const cur = stableSnapshot(renameDraft.value);
      return cur === renameBaseline.value ? '' : cur;
    }
    return '';
  },
});
markClean();

async function load() {
  loading.value = true;
  try {
    const res = await getShopProductsApi();
    categories.value = res.categories || [];
    products.value = res.products || [];
    return true;
  } catch {
    message.error('分类加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

function countProducts(key: string) {
  return products.value.filter((p) => String(p.category || '') === key).length;
}

function openCreate() {
  draft.value = { new_key: '', new_name: '' };
  createBaseline.value = stableSnapshot(draft.value);
  modal.value = true;
}

async function createCategory(): Promise<boolean> {
  if (!draft.value.new_name.trim()) {
    message.warning('请填写分类名称');
    return false;
  }
  saving.value = true;
  try {
    const res = await saveShopCategoryApi({
      new_name: draft.value.new_name,
      new_key: draft.value.new_key,
    });
    categories.value = res.categories || [];
    modal.value = false;
    message.success('分类已新增');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}

function openRenameModal(cat: Record<string, any>) {
  renameDraft.value = { old_key: String(cat.key ?? ''), name: String(cat.name ?? '') };
  renameBaseline.value = stableSnapshot(renameDraft.value);
  renameModal.value = true;
}

async function submitRename(): Promise<boolean> {
  const name = renameDraft.value.name.trim();
  if (!name) {
    message.warning('分类名称不能为空');
    return false;
  }
  saving.value = true;
  try {
    const res = await saveShopCategoryApi({
      old_key: renameDraft.value.old_key,
      name,
    });
    categories.value = res.categories || [];
    renameModal.value = false;
    message.success('分类已重命名');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}

function removeCategory(cat: Record<string, any>) {
  Modal.confirm({
    title: '删除分类',
    content: `确定删除分类「${cat.name}」吗？（已引用该分类的商品不会被改动）`,
    okText: '删除',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      try {
        const res = await deleteShopCategoryApi(String(cat.key));
        categories.value = res.categories || [];
        message.success('分类已删除');
      } catch {
        // 统一错误提示
      }
    },
  });
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">分类管理</div>
        <div class="mt-1 text-sm text-muted-foreground">管理商城商品分类</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          刷新
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:folder-tree" />
          分类列表
          <span class="text-sm font-normal text-muted-foreground">共 {{ categories.length }} 个</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <input v-model="keyword" class="h-9 w-48 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="搜索分类名称 / 标识" />
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground" type="button" @click="openCreate()">
            <IconifyIcon class="size-4" icon="lucide:plus" />
            新增分类
          </button>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] table-fixed border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-xs text-muted-foreground">
              <th class="w-[10%] px-3 py-2.5 font-medium">排序</th>
              <th class="w-[20%] px-3 py-2.5 font-medium">分类标识</th>
              <th class="w-[32%] px-3 py-2.5 font-medium">分类名称</th>
              <th class="w-[14%] px-3 py-2.5 font-medium">商品数量</th>
              <th class="w-[24%] px-3 py-2.5 text-right font-medium">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="filteredCategories.length === 0">
              <td class="px-3 py-10 text-center text-muted-foreground" colspan="5">
                {{ loading ? '加载中...' : keyword.trim() ? '没有匹配的分类' : '暂无分类' }}
              </td>
            </tr>
            <tr v-for="{ cat, index } in filteredCategories" :key="cat.key" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-3 text-muted-foreground">{{ index + 1 }}</td>
              <td class="px-3 py-3">
                <div class="truncate font-mono text-xs text-muted-foreground" :title="String(cat.key || '')">{{ cat.key }}</div>
              </td>
              <td class="px-3 py-3">
                <div class="truncate font-medium" :title="String(cat.name || '')">{{ cat.name }}</div>
              </td>
              <td class="px-3 py-3 text-muted-foreground">{{ countProducts(String(cat.key)) }}</td>
              <td class="px-3 py-3">
                <div class="flex justify-end gap-2">
                  <button class="inline-flex h-8 items-center gap-1 rounded-md border border-border bg-background px-2.5 text-xs" type="button" @click="openRenameModal(cat)">
                    <IconifyIcon class="size-3.5" icon="lucide:pencil" />
                    重命名
                  </button>
                  <button class="inline-flex h-8 items-center gap-1 rounded-md border border-destructive/30 bg-background px-2.5 text-xs text-destructive" type="button" @click="removeCategory(cat)">
                    <IconifyIcon class="size-3.5" icon="lucide:trash-2" />
                    删除
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="mt-3 text-xs text-muted-foreground">分类标识用于商品关联，新增时留空会自动生成；重命名只修改显示名称，不影响已关联商品。</div>
    </div>

    <Teleport to="body">
      <div v-if="modal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/45 p-4" @click.self="modal = false">
        <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl">
          <div class="flex shrink-0 items-center justify-between border-b border-border px-5 py-4">
            <div class="font-semibold">新增分类</div>
            <button class="flex size-8 items-center justify-center rounded-md hover:bg-accent" type="button" @click="modal = false">✕</button>
          </div>
          <div class="itxw-modal-scroll flex-1 space-y-4 overflow-y-auto px-5 py-4">
            <div>
              <label class="mb-1.5 block text-sm font-medium">分类名称 <span class="text-destructive">*</span></label>
              <input v-model="draft.new_name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-medium">分类标识（可选）</label>
              <input v-model="draft.new_key" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="仅限字母、数字、下划线；留空自动生成" />
            </div>
          </div>
          <div class="flex shrink-0 justify-end gap-2 border-t border-border px-5 py-4">
            <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm" type="button" @click="modal = false">取消</button>
            <button class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving" type="button" @click="createCategory">保存</button>
          </div>
        </div>
      </div>
    </Teleport>

    <Teleport to="body">
      <div v-if="renameModal" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/45 p-4" @click.self="renameModal = false">
        <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl">
          <div class="flex shrink-0 items-center justify-between border-b border-border px-5 py-4">
            <div class="font-semibold">重命名分类</div>
            <button class="flex size-8 items-center justify-center rounded-md hover:bg-accent" type="button" @click="renameModal = false">✕</button>
          </div>
          <div class="itxw-modal-scroll flex-1 space-y-4 overflow-y-auto px-5 py-4">
            <div>
              <div class="mb-1.5 text-xs text-muted-foreground">分类标识：{{ renameDraft.old_key }}</div>
              <label class="mb-1.5 block text-sm font-medium">新的分类名称 <span class="text-destructive">*</span></label>
              <input v-model="renameDraft.name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
            </div>
          </div>
          <div class="flex shrink-0 justify-end gap-2 border-t border-border px-5 py-4">
            <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm" type="button" @click="renameModal = false">取消</button>
            <button class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving" type="button" @click="submitRename">保存</button>
          </div>
        </div>
      </div>
    </Teleport>
  </div>
</template>
