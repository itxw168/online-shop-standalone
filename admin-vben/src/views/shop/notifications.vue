<script lang="ts" setup>
import { onMounted, ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import { getNotificationHistoryApi } from '#/api';

defineOptions({ name: 'ShopNotifications' });

const loading = ref(false);
const rows = ref<Record<string, any>[]>([]);
const total = ref(0);
const page = ref(1);
const pages = ref(0);
const keyword = ref('');
const per = 20;

function formatAmount(v: any) {
  const n = Number(v || 0);
  return `￥${Number.isFinite(n) ? n.toFixed(2) : '0.00'}`;
}

function statusText(row: Record<string, any>) {
  return String(row.status_label || row.status || '-');
}

async function load() {
  loading.value = true;
  try {
    const res = await getNotificationHistoryApi({
      page: page.value,
      per,
      q: keyword.value.trim(),
    });
    rows.value = Array.isArray(res?.rows) ? res.rows : [];
    total.value = Number(res?.total || 0);
    page.value = Number(res?.page || 1);
    pages.value = Number(res?.pages || 0);
  } catch {
    message.error('消息通知加载失败');
  } finally {
    loading.value = false;
  }
}

function search() {
  page.value = 1;
  load();
}

function goPage(next: number) {
  page.value = next;
  load();
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:bell-ring" />订单动态</div>
        <div class="mt-1 text-sm text-muted-foreground">查看用于新订单提醒的订单记录；实际推送结果请到「消息推送」查看，订单数据本身不会被这里清理。</div>
      </div>
      <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="load">
        <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />刷新
      </button>
    </div>

    <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <input v-model="keyword" class="h-9 w-72 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="搜索订单号 / 客户 / 微信 / 电话" @keydown.enter="search" />
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground" type="button" @click="search"><IconifyIcon class="size-4" icon="lucide:search" />搜索</button>
        <span class="ml-auto text-xs text-muted-foreground">共 {{ total }} 笔订单</span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[720px] border-collapse text-sm">
          <thead>
            <tr class="border-b border-border text-left text-xs text-muted-foreground">
              <th class="px-3 py-2.5 font-medium">下单时间</th>
              <th class="px-3 py-2.5 font-medium">订单</th>
              <th class="px-3 py-2.5 font-medium">客户</th>
              <th class="px-3 py-2.5 font-medium">金额</th>
              <th class="px-3 py-2.5 font-medium">状态</th>
              <th class="px-3 py-2.5 font-medium">最近更新</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="row in rows" :key="String(row.order_no || '')" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-3 text-xs text-muted-foreground">{{ row.created_at || '-' }}</td>
              <td class="px-3 py-3"><div class="font-medium">{{ row.order_no || '-' }}</div><div class="mt-0.5 max-w-64 truncate text-xs text-muted-foreground">{{ row.items_text || '' }}</div></td>
              <td class="px-3 py-3"><div>{{ row.customer || '匿名客户' }}</div><div class="mt-0.5 text-xs text-muted-foreground">{{ row.wechat || row.phone || '' }}</div></td>
              <td class="px-3 py-3 text-primary">{{ formatAmount(row.amount) }}</td>
              <td class="px-3 py-3"><span class="rounded bg-primary/10 px-2 py-0.5 text-xs text-primary">{{ statusText(row) }}</span></td>
              <td class="px-3 py-3 text-xs text-muted-foreground">{{ row.updated_at || row.created_at || '-' }}</td>
            </tr>
            <tr v-if="!rows.length"><td class="px-3 py-14 text-center text-sm text-muted-foreground" colspan="6">{{ loading ? '加载中...' : '暂无订单动态' }}</td></tr>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex items-center justify-between text-sm text-muted-foreground">
        <div>共 {{ total }} 笔 · 第 {{ page }} / {{ Math.max(pages, 1) }} 页</div>
        <div class="flex gap-2">
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" type="button" :disabled="page <= 1 || loading" @click="goPage(page - 1)">上一页</button>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" type="button" :disabled="page >= pages || loading" @click="goPage(page + 1)">下一页</button>
        </div>
      </div>
    </div>
  </div>
</template>
