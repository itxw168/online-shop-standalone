<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import {
  bulkShopOrdersApi,
  deleteShopOrderApi,
  exportShopOrdersApi,
  getShopOrdersApi,
  setShopOrderAdminNoteApi,
  setShopOrderStatusApi,
} from '#/api';
import AdminDetailModal from '#/components/AdminDetailModal.vue';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopOrders' });
const router = useRouter();

const loading = ref(false);
const orders = ref<Record<string, any>[]>([]);
const total = ref(0);
const page = ref(1);
const pages = ref(0);
const per = 20;
const stats = ref<Record<string, any>>({});
const statusMap = ref<Record<string, any>>({});
const statusTabs = ref<Record<string, string>>({});

const status = ref('all');
const keyword = ref('');
const selected = ref<string[]>([]);



const viewOpen = ref(false);
const viewTarget = ref<Record<string, any> | null>(null);
const viewFields = computed(() => {
  const o = viewTarget.value;
  if (!o) return [];
  const st = statusMap.value[o.status] || {};
  return [
    { label: '订单号', value: o.order_no, copy: !!o.order_no },
    {
      label: '订单状态',
      value: st.label || o.status,
      badge: {
        label: st.label || o.status,
        color: st.color,
        bg: st.bg,
      },
    },
    { label: '客户称呼', value: o.customer_name },
    { label: '微信号', value: o.wechat, copy: !!o.wechat },
    { label: '手机号', value: o.phone, copy: !!o.phone },
    { label: '商品', value: o.items_text },
    {
      label: '金额',
      value: `￥${money(o.amount)}`,
      highlight: { bold: true, color: '#dc2626' },
    },
    {
      label: '付款备注码',
      value: o.pay_code,
      highlight: { bg: '#eff6ff', bold: true, color: '#2563eb' },
    },
    { label: '支付方式', value: payLabel(o) },
    { label: '服务方式', value: o.mode_label },
    { label: '预约时间', value: o.book_time },
    { label: '客户备注', value: o.remark },
    { label: '管理员备注', value: o.admin_note },
    { label: '下单时间', value: o.created_at },
    { label: '更新时间', value: o.updated_at },
    { label: '客户 IP', value: o.client_ip },
  ];
});

function openViewOrder(order: Record<string, any>) {
  viewTarget.value = order;
  viewOpen.value = true;
}

/* ---------- 管理员备注 ---------- */
const noteOpen = ref(false);
const noteSaving = ref(false);
const noteTarget = ref<Record<string, any> | null>(null);
const noteDraft = ref('');
const noteBaseline = ref('');

const { markClean } = useUnsavedGuard({
  save: () => saveAdminNote(),
  snapshot: () => {
    if (!noteOpen.value) return '';
    const cur = stableSnapshot({ draft: noteDraft.value, order: noteTarget.value?.order_no });
    return cur === noteBaseline.value ? '' : cur;
  },
});
markClean();

function openAdminNote(order: Record<string, any>) {
  noteTarget.value = order;
  noteDraft.value = String(order.admin_note || '');
  noteBaseline.value = stableSnapshot({ draft: noteDraft.value, order: noteTarget.value?.order_no });
  noteOpen.value = true;
}

async function saveAdminNote(): Promise<boolean> {
  if (!noteTarget.value) return false;
  noteSaving.value = true;
  try {
    await setShopOrderAdminNoteApi(
      String(noteTarget.value.order_no),
      noteDraft.value.trim(),
    );
    message.success('管理员备注已保存');
    noteOpen.value = false;
    await load();
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    noteSaving.value = false;
  }
}

async function load() {
  loading.value = true;
  try {
    const res = await getShopOrdersApi({
      status: status.value,
      q: keyword.value,
      page: page.value,
      per,
    });
    orders.value = res.rows || [];
    total.value = Number(res.total || 0);
    page.value = Number(res.page || 1);
    pages.value = Number(res.pages || 0);
    stats.value = res.stats || {};
    statusMap.value = res.status_map || {};
    statusTabs.value = res.status_tabs || {};
    selected.value = [];
    if (res.db_error) {
      message.error(String(res.db_error));
      return false;
    }
    return true;
  } catch {
    message.error('订单加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

function search() {
  page.value = 1;
  load();
}

function selectStatus(key: string) {
  status.value = key;
  page.value = 1;
  load();
}

function toggleAll(event: Event) {
  const checked = (event.target as HTMLInputElement).checked;
  selected.value = checked ? orders.value.map((o) => String(o.order_no)) : [];
}

function toggleOne(no: string, event: Event) {
  const checked = (event.target as HTMLInputElement).checked;
  if (checked) {
    if (!selected.value.includes(no)) selected.value.push(no);
  } else {
    selected.value = selected.value.filter((x) => x !== no);
  }
}

function applyBulkAction(action: string, title: string, content: string) {
  if (selected.value.length === 0) {
    message.warning('请先勾选要处理的订单');
    return;
  }
  Modal.confirm({
    centered: true,
    title,
    content: `${content}（已选 ${selected.value.length} 条订单）`,
    okText: title,
    cancelText: '取消',
    // Ant Design 的 okType 只接受 primary/danger 等合法按钮类型；
    // 'confirm' 不是合法值，会让“批量处理”的确认按钮退化成无主色、无边框的纯文字按钮。
    okType: action === 'delete' ? 'danger' : 'primary',
    async onOk() {
      try {
        const res = await bulkShopOrdersApi({ order_nos: selected.value, bulk_action: action });
        message.success(res.message || '操作成功');
        await load();
      } catch {
        // 统一错误提示
      }
    },
  });
}

function bulkDelete() {
  applyBulkAction('delete', '批量删除', '确定删除选中的订单吗？删除后不可恢复。');
}

function bulkPaid() {
  applyBulkAction('paid', '批量确认已付款', '确定将选中订单标记为「已确认付款」吗？');
}

function bulkProcessing() {
  applyBulkAction('processing', '批量转处理中', '确定将选中订单标记为「处理中」吗？');
}

function bulkCompleted() {
  applyBulkAction('completed', '批量标记完成', '确定将选中订单标记为「已完成」吗？');
}

function quickStatus(order: Record<string, any>, to: string, label: string, desc: string) {
  Modal.confirm({
    centered: true,
    title: label,
    content: `${desc} 订单号：${order.order_no}`,
    okText: label,
    cancelText: '取消',
    async onOk() {
      try {
        await setShopOrderStatusApi(String(order.order_no), to);
        message.success(`订单已更新为「${statusMap.value[to]?.label || label}」`);
        await load();
      } catch {
        await load();
      }
    },
  });
}

function confirmPaid(order: Record<string, any>) {
  quickStatus(order, 'paid', '确认已付款', '核对收款无误后确认该订单已付款吗？');
}

function markPaymentFailed(order: Record<string, any>) {
  quickStatus(order, 'payment_failed', '付款失败', '标记为「付款失败」？标记后客户可在前台重新付款。');
}

function startProcessing(order: Record<string, any>) {
  quickStatus(order, 'processing', '开始处理', '将订单标记为「处理中」？表示技术员已开始为该客户服务。');
}

function markCompleted(order: Record<string, any>) {
  quickStatus(order, 'completed', '标记完成', '将订单标记为「已完成」？表示服务已交付完成。');
}

function removeOrder(order: Record<string, any>) {
  Modal.confirm({
    centered: true,
    title: '删除订单',
    content: `确定删除订单 ${order.order_no} 吗？`,
    okText: '删除',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      try {
        await deleteShopOrderApi(String(order.order_no));
        message.success('订单已删除');
        await load();
      } catch {
        // 统一错误提示
      }
    },
  });
}

async function exportCsv() {
  try {
    const res = await exportShopOrdersApi({ status: status.value, q: keyword.value });
    const blob = new Blob([res.content], { type: 'text/csv;charset=utf-8' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = res.filename || 'orders.csv';
    a.click();
    URL.revokeObjectURL(url);
  } catch {
    message.error('导出失败');
  }
}

function money(v: any) {
  const n = Number(v || 0);
  return Number.isFinite(n) ? n.toFixed(2).replace(/\.00$/, '') : '0';
}

function payLabel(order: Record<string, any>) {
  return order.pay_method_label || '未记录（以订单收款码为准）';
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-primary/20 bg-primary/5 px-4 py-3">
      <div class="flex items-center gap-2 text-sm"><IconifyIcon class="size-5 text-primary" icon="lucide:book-open-text" /><span><strong>新用户不知道如何开始？</strong> 查看后台使用教程，按步骤完成商城配置。</span></div>
      <button class="inline-flex h-8 items-center gap-1.5 rounded-md bg-primary px-3 text-xs font-medium text-primary-foreground" type="button" @click="router.push('/shop/tutorial')"><IconifyIcon class="size-4" icon="lucide:arrow-right" />打开使用教程</button>
    </div>
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">订单管理</div>
        <div class="mt-1 text-sm text-muted-foreground">查看、核对和处理商城订单</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="loading" type="button" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          刷新
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" @click="exportCsv">
          <IconifyIcon class="size-4" icon="lucide:download" />
          导出 CSV
        </button>
      </div>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-6">
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">订单总数</div>
        <div class="mt-1 text-xl font-semibold">{{ stats.total ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">待人工核查</div>
        <div class="mt-1 text-xl font-semibold text-amber-600">{{ stats.awaiting_verify ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">待付款</div>
        <div class="mt-1 text-xl font-semibold">{{ stats.pending_payment ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">已确认付款</div>
        <div class="mt-1 text-xl font-semibold text-emerald-600">{{ stats.paid ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">已完成</div>
        <div class="mt-1 text-xl font-semibold text-emerald-600">{{ stats.completed ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">今日订单</div>
        <div class="mt-1 text-xl font-semibold">{{ stats.today ?? 0 }}</div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <div class="flex flex-wrap gap-1.5">
          <button
            v-for="(label, key) in statusTabs"
            :key="key"
            class="inline-flex h-9 items-center rounded-lg px-3.5 text-sm font-medium transition"
            :class="status === key ? 'bg-primary text-primary-foreground' : 'bg-muted text-foreground hover:bg-accent'"
            type="button"
            @click="selectStatus(String(key))"
          >
            {{ label }}
          </button>
        </div>
        <div class="ml-auto flex items-center gap-2">
          <input
            v-model="keyword"
            class="h-9 w-[380px] max-w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
            placeholder="订单号 / 客户 / 微信 / 电话 / 商品 / 备注"
            @keydown.enter="search"
          />
          <button class="inline-flex h-9 items-center rounded-md bg-primary px-5 text-sm text-primary-foreground" type="button" @click="search">搜索</button>
        </div>
      </div>

      <div class="mb-4 flex flex-wrap items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-accent" type="button" @click="bulkDelete">
          <IconifyIcon class="size-4" icon="lucide:trash-2" />
          批量删除
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-accent" type="button" @click="bulkPaid">
          <IconifyIcon class="size-4" icon="lucide:check" />
          批量确认已付款
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-accent" type="button" @click="bulkProcessing">
          <IconifyIcon class="size-4" icon="lucide:wrench" />
          批量转处理中
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-sm font-medium text-foreground transition hover:bg-accent" type="button" @click="bulkCompleted">
          <IconifyIcon class="size-4" icon="lucide:check-check" />
          批量标记完成
        </button>
        <span class="ml-1 text-xs text-muted-foreground">已选 {{ selected.length }} 条</span>
      </div>

      <div class="overflow-x-auto rounded-lg border border-border bg-muted/20">
        <table class="w-full min-w-[1600px] table-fixed border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/70 text-left text-xs text-muted-foreground">
              <th class="w-10 px-3 py-2.5">
                <input aria-label="全选" class="size-4 accent-primary" type="checkbox" :checked="selected.length > 0 && selected.length === orders.length" @change="toggleAll" />
              </th>
              <th class="w-[168px] px-3 py-2.5 font-medium">订单号 / 时间</th>
              <th class="w-[82px] px-3 py-2.5 font-medium">备注码</th>
              <th class="w-[92px] px-3 py-2.5 font-medium">客户名称</th>
              <th class="w-[108px] px-3 py-2.5 font-medium">微信</th>
              <th class="w-[112px] px-3 py-2.5 font-medium">电话</th>
              <th class="w-[185px] px-3 py-2.5 font-medium">预约时间</th>
              <th class="w-[130px] px-3 py-2.5 font-medium">备注</th>
              <th class="px-3 py-2.5 font-medium">商品</th>
              <th class="w-[72px] px-3 py-2.5 font-medium">金额</th>
              <th class="w-[88px] px-3 py-2.5 font-medium">状态</th>
              <th class="w-[356px] px-3 py-2.5 text-right font-medium">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="orders.length === 0">
              <td class="px-3 py-10 text-center text-muted-foreground" colspan="12">{{ loading ? '加载中...' : '暂无订单' }}</td>
            </tr>
            <tr
              v-for="order in orders"
              :key="order.order_no"
              class="border-b border-border/60 transition-colors last:border-b-0 odd:bg-background even:bg-muted/40 hover:bg-primary/5"
            >
              <td class="px-3 py-3.5 align-top">
                <input aria-label="选择订单" class="size-4 accent-primary" type="checkbox" :checked="selected.includes(String(order.order_no))" @change="toggleOne(String(order.order_no), $event)" />
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="truncate font-mono text-xs font-medium" :title="order.order_no">{{ order.order_no }}</div>
                <div class="mt-0.5 text-xs text-muted-foreground">{{ order.created_at }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <span v-if="order.pay_code" class="inline-block rounded border border-blue-100 bg-blue-50 px-1.5 py-0.5 font-mono text-[11px] font-semibold text-blue-600" :title="order.pay_code">{{ order.pay_code }}</span>
                <span v-else class="text-xs text-muted-foreground">-</span>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="truncate text-xs font-medium text-foreground" :title="order.customer_name || ''">{{ order.customer_name || '-' }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="truncate text-xs text-foreground" :title="order.wechat || ''">{{ order.wechat || '-' }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="truncate text-xs text-foreground" :title="order.phone || ''">{{ order.phone || '-' }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="break-words text-xs leading-snug text-foreground" :title="order.book_time || ''">{{ order.book_time || '-' }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="line-clamp-2 text-xs text-muted-foreground" :title="order.remark || ''">{{ order.remark || '-' }}</div>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="line-clamp-2 text-xs" :title="order.items_text || ''">{{ order.items_text || '-' }}</div>
                <div class="mt-0.5 truncate text-[11px] text-muted-foreground" :title="`${order.mode_label} / ${payLabel(order)}`">{{ order.mode_label }} / {{ payLabel(order) }}</div>
              </td>
              <td class="px-3 py-3.5 align-top font-semibold">￥{{ money(order.amount) }}</td>
              <td class="px-3 py-3.5 align-top">
                <span class="inline-block whitespace-nowrap rounded px-2 py-0.5 text-xs font-medium" :style="{ color: statusMap[order.status]?.color, background: statusMap[order.status]?.bg }">
                  {{ statusMap[order.status]?.label || order.status }}
                </span>
              </td>
              <td class="px-3 py-3.5 align-top">
                <div class="flex flex-nowrap items-center justify-end gap-1.5">
                  <button class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md border border-border bg-background px-2.5 text-xs font-medium text-foreground transition hover:bg-accent" type="button" @click="openViewOrder(order)">详情</button>
                  <button v-if="['pending_payment', 'awaiting_verify', 'payment_failed'].includes(order.status)" class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-emerald-600 px-2.5 text-xs font-medium text-white transition hover:bg-emerald-700" type="button" @click="confirmPaid(order)">确认已付款</button>
                  <button v-if="['pending_payment', 'awaiting_verify'].includes(order.status)" class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-red-500 px-2.5 text-xs font-medium text-white transition hover:bg-red-600" type="button" @click="markPaymentFailed(order)">付款失败</button>
                  <button v-if="order.status === 'paid'" class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-amber-500 px-2.5 text-xs font-medium text-white transition hover:bg-amber-600" type="button" @click="startProcessing(order)">开始处理</button>
                  <button v-if="['paid', 'processing'].includes(order.status)" class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-emerald-600 px-2.5 text-xs font-medium text-white transition hover:bg-emerald-700" type="button" @click="markCompleted(order)">标记完成</button>
                  <button class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md border border-border bg-background px-2.5 text-xs font-medium text-foreground transition hover:bg-accent" type="button" :title="order.admin_note ? `管理员备注：${order.admin_note}` : '填写管理员备注'" @click="openAdminNote(order)">管理员备注</button>
                  <button class="inline-flex h-8 shrink-0 items-center justify-center whitespace-nowrap rounded-md bg-red-500 px-2.5 text-xs font-medium text-white transition hover:bg-red-600" type="button" @click="removeOrder(order)">删除</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <AdminDetailModal
        v-model:open="viewOpen"
        :fields="viewFields"
        copy-all-label="复制全部订单信息"
        title="订单详情"
      />

      <Teleport to="body">
        <div v-if="noteOpen" class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/45 p-4" @click.self="noteOpen = false">
          <div class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-xl border border-border bg-card shadow-xl">
            <div class="flex shrink-0 items-center justify-between border-b border-border px-5 py-4">
              <div class="font-semibold">管理员备注</div>
              <button class="flex size-8 items-center justify-center rounded-md hover:bg-accent" type="button" @click="noteOpen = false">✕</button>
            </div>
            <div class="itxw-modal-scroll flex-1 space-y-4 overflow-y-auto px-5 py-4">
              <div class="text-xs text-muted-foreground">
                订单号：<span class="font-mono text-foreground">{{ noteTarget?.order_no }}</span>
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium">备注内容（仅后台可见）</label>
                <textarea
                  v-model="noteDraft"
                  class="min-h-[110px] w-full resize-y rounded-md border border-border bg-background px-3 py-2 text-sm outline-none focus:border-primary"
                  maxlength="500"
                  placeholder="填写该订单的内部备注，例如处理进度、客户沟通情况、特殊约定等"
                ></textarea>
                <div class="mt-1.5 text-right text-xs text-muted-foreground">{{ noteDraft.length }} / 500</div>
              </div>
            </div>
            <div class="flex shrink-0 justify-end gap-2 border-t border-border px-5 py-4">
              <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm" type="button" @click="noteOpen = false">取消</button>
              <button class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="noteSaving" @click="saveAdminNote">
                {{ noteSaving ? '保存中...' : '保存备注' }}
              </button>
            </div>
          </div>
        </div>
      </Teleport>

      <div class="mt-4 flex items-center justify-between text-sm text-muted-foreground">
        <div>共 {{ total }} 条 · 第 {{ page }} / {{ Math.max(pages, 1) }} 页</div>
        <div class="flex gap-2">
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="page <= 1 || loading" type="button" @click="page--; load()">上一页</button>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="page >= pages || loading" type="button" @click="page++; load()">下一页</button>
        </div>
      </div>
    </div>
  </div>
</template>
