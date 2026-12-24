<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import { clearShopAuditApi, getShopAuditApi } from '#/api';
import AdminSelect from '#/components/AdminSelect.vue';

defineOptions({ name: 'ShopAudit' });

const daysOptions = [
  { label: '清理 30 天前', value: 30 },
  { label: '清理 7 天前', value: 7 },
  { label: '清理 1 天前', value: 1 },
  { label: '全部清空', value: 0 },
];

const loading = ref(false);
const rows = ref<Record<string, any>[]>([]);
const total = ref(0);
const page = ref(1);
const pages = ref(0);
const counts = ref<Record<string, number>>({});
const labels = ref<Record<string, string>>({});
const report = ref<Record<string, any>>({});
const dataScope = ref('all');

const action = ref('');
const keyword = ref('');
const days = ref(30);

function labelOf(key: string) {
  return labels.value[key] || key;
}

const actionSelectOptions = computed(() => [
  { label: '全部动作', value: '' },
  ...Object.keys(counts.value).map((key) => ({
    label: `${labelOf(key)}（${counts.value[key]}）`,
    value: key,
  })),
]);

async function load() {
  loading.value = true;
  try {
    const res = await getShopAuditApi({
      action: action.value,
      q: keyword.value,
      page: page.value,
      per: 30,
    });
    rows.value = Array.isArray(res.rows) ? res.rows : [];
    total.value = Number(res.total || 0);
    page.value = Number(res.page || 1);
    pages.value = Number(res.pages || 0);
    counts.value = res.counts || {};
    labels.value = res.labels || {};
    report.value = res.report || {};
    dataScope.value = String(res.data_scope || 'all');
    return true;
  } catch {
    message.error('操作日志加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

function search() {
  page.value = 1;
  load();
}

const reportDays = computed(() =>
  Array.isArray(report.value?.days) ? report.value.days : [],
);
const reportMax = computed(() => {
  const list = reportDays.value as any[];
  return Math.max(1, ...list.map((d) => Number(d.count || 0)));
});

function exportAuditCsv() {
  const header = ['时间', '操作人', 'IP', '动作', '对象', '详情', '结果'];
  const lines = [header.join(',')];
  for (const row of rows.value) {
    const cells = [
      row.at || '',
      row.user || '',
      row.ip || '',
      labelOf(String(row.action || '')),
      row.target || '',
      row.detail || '',
      row.result || '',
    ];
    lines.push(
      cells
        .map((c) => `"${String(c ?? '').replace(/"/g, '""')}"`)
        .join(','),
    );
  }
  const blob = new Blob([`\uFEFF${lines.join('\r\n')}`], {
    type: 'text/csv;charset=utf-8',
  });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `audit-report-${new Date().toISOString().slice(0, 10)}.csv`;
  a.click();
  URL.revokeObjectURL(url);
}

function clearLogs() {
  const text = days.value <= 0 ? '清空全部操作日志' : `清理 ${days.value} 天前的操作日志`;
  Modal.confirm({
    title: '清理操作日志',
    content: `确定${text}吗？`,
    okText: '清理',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      try {
        const res = await clearShopAuditApi(days.value);
        message.success(res.message || '清理完成');
        await load();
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
        <div class="text-lg font-semibold">操作日志</div>
        <div class="mt-1 text-sm text-muted-foreground">记录整个后台的每一次操作：登录/退出、配置与内容修改、订单与商城、用户与安全、备份导入等</div>
      </div>
      <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="loading" type="button" @click="refreshWithToast(() => load(), '刷新成功')">
        <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
        刷新
      </button>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 grid grid-cols-1 gap-4 lg:grid-cols-3">
        <div class="rounded-lg border border-border/80 bg-background p-4">
          <div class="text-xs text-muted-foreground">审计日志总数</div>
          <div class="mt-1 text-2xl font-semibold">{{ report.total ?? total }}</div>
          <div v-if="dataScope === 'self'" class="mt-1 text-[11px] text-amber-600">当前数据范围：仅本人操作</div>
          <div v-else class="mt-1 text-[11px] text-muted-foreground">数据范围：全部管理员操作</div>
        </div>
        <div class="rounded-lg border border-border/80 bg-background p-4">
          <div class="text-xs text-muted-foreground">操作人排行</div>
          <div class="mt-2 flex flex-wrap gap-1.5">
            <span v-if="!(report.by_user || []).length" class="text-xs text-muted-foreground">暂无数据</span>
            <span
              v-for="u in (report.by_user || []).slice(0, 5)"
              :key="u.user"
              class="inline-flex items-center gap-1 rounded bg-muted px-2 py-0.5 text-xs"
            >{{ u.user || '未知' }}<span class="text-muted-foreground">{{ u.count }}</span></span>
          </div>
        </div>
        <div class="rounded-lg border border-border/80 bg-background p-4">
          <div class="text-xs text-muted-foreground">近 7 天操作趋势</div>
          <div class="mt-2 flex h-12 items-end gap-1.5">
            <div v-for="d in reportDays" :key="d.date" class="flex flex-1 flex-col items-center justify-end gap-1" :title="`${d.date}：${d.count} 次`">
              <div class="w-full rounded-sm bg-primary/70" :style="{ height: `${Math.max(2, Math.round((Number(d.count || 0) / reportMax) * 38))}px` }"></div>
              <span class="text-[10px] text-muted-foreground">{{ d.label }}</span>
            </div>
          </div>
        </div>
      </div>

      <div class="mb-4 flex flex-wrap items-center gap-2">
        <AdminSelect v-model="action" :options="actionSelectOptions" @update:model-value="search" />
        <input v-model="keyword" class="h-9 w-64 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="对象 / 详情 / 结果 / IP / 用户" @keydown.enter="search" />
        <button class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm text-primary-foreground" type="button" @click="search">搜索</button>
        <button class="inline-flex h-9 items-center gap-1 rounded-md border border-border bg-background px-3 text-sm" type="button" @click="exportAuditCsv">
          <IconifyIcon class="size-4" icon="lucide:download" />
          导出报表
        </button>
        <div class="ml-auto flex items-center gap-2">
          <AdminSelect v-model="days" :options="daysOptions" />
          <button class="inline-flex h-9 items-center rounded-md border border-destructive/30 bg-background px-4 text-sm text-destructive" type="button" @click="clearLogs">清理日志</button>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full min-w-[980px] table-fixed border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-xs text-muted-foreground">
              <th class="w-40 px-3 py-2.5 font-medium">时间</th>
              <th class="w-36 px-3 py-2.5 font-medium">操作人</th>
              <th class="w-36 px-3 py-2.5 font-medium">动作</th>
              <th class="w-48 px-3 py-2.5 font-medium">对象</th>
              <th class="px-3 py-2.5 font-medium">详情</th>
              <th class="w-36 px-3 py-2.5 font-medium">结果</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="rows.length === 0">
              <td class="px-3 py-10 text-center text-muted-foreground" colspan="6">{{ loading ? '加载中...' : '暂无操作日志' }}</td>
            </tr>
            <tr v-for="(row, index) in rows" :key="index" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-2.5 text-xs text-muted-foreground">{{ row.at }}</td>
              <td class="px-3 py-2.5 text-xs">
                <div class="truncate">{{ row.user || '-' }}</div>
                <div class="truncate text-muted-foreground">{{ row.ip || '' }}</div>
              </td>
              <td class="px-3 py-2.5 text-xs">
                <div class="truncate" :title="labelOf(String(row.action || ''))">{{ labelOf(String(row.action || '')) }}</div>
              </td>
              <td class="px-3 py-2.5 text-xs">
                <div class="truncate" :title="String(row.target || '')">{{ row.target || '-' }}</div>
              </td>
              <td class="px-3 py-2.5 text-xs text-muted-foreground">
                <div class="truncate" :title="String(row.detail || '')">{{ row.detail || '-' }}</div>
              </td>
              <td class="px-3 py-2.5 text-xs">
                <div class="truncate" :title="String(row.result || '')">{{ row.result || '-' }}</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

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
