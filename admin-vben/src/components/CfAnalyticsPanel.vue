<script setup lang="ts">
import type { BusinessApi } from '#/api';

import { computed, defineAsyncComponent, onMounted, ref, watch } from 'vue';
import { useRouter } from 'vue-router';

import { IconifyIcon } from '@vben/icons';
import { useWindowSize } from '@vueuse/core';

import { getCfAnalyticsApi } from '#/api';
import { refreshWithToast } from '#/utils/refreshFeedback';
import AnalyticsBarChart from '#/components/AnalyticsBarChart.vue';

// 地图组件依赖 ECharts 与世界地图数据，按需异步加载，避免打开仪表盘时加载约 1MB 资源
const WorldGeoMap = defineAsyncComponent(
  () => import('#/components/WorldGeoMap.vue'),
);

defineOptions({ name: 'CfAnalyticsPanel' });

const props = withDefaults(
  defineProps<{
    showConfigLink?: boolean;
  }>(),
  {
    showConfigLink: true,
  },
);

const router = useRouter();

const loading = ref(false);
const loaded = ref(false);
const errorMsg = ref('');
const range = ref<7 | 30>(7);
const data = ref<BusinessApi.CfAnalyticsData | null>(null);
const activeTab = ref('overview');

const groupOrder = [
  'overview',
  'traffic',
  'visitors',
  'performance',
  'security',
  'cache',
  'origin',
  'dns',
];

let zhRegionNames: Intl.DisplayNames | null = null;

function formatNum(value: any): string {
  const n = Number(value || 0);
  if (!Number.isFinite(n)) return '0';
  return n.toLocaleString('zh-CN');
}

function formatBytes(value: any): string {
  let n = Number(value || 0);
  if (!Number.isFinite(n) || n <= 0) return '0 B';
  const units = ['B', 'KB', 'MB', 'GB', 'TB'];
  let i = 0;
  while (n >= 1024 && i < units.length - 1) {
    n /= 1024;
    i++;
  }
  return `${n >= 100 || i === 0 ? n.toFixed(0) : n.toFixed(2)} ${units[i]}`;
}

function formatMs(value: any): string {
  const n = Number(value);
  if (!Number.isFinite(n) || n <= 0) return '—';
  if (n >= 1000) return `${(n / 1000).toFixed(2)} s`;
  return `${n.toFixed(n >= 100 ? 0 : 1)} ms`;
}

function formatPct(value: any): string {
  const n = Number(value || 0);
  if (!Number.isFinite(n)) return '0%';
  return `${n.toFixed(2)}%`;
}

function formatCountry(code: any): string {
  const raw = String(code || '').trim();
  if (!raw) return '未知';
  try {
    if (!zhRegionNames) {
      zhRegionNames = new Intl.DisplayNames(['zh-CN'], { type: 'region' });
    }
    const name = zhRegionNames.of(raw.toUpperCase());
    if (name && name !== raw.toUpperCase()) return `${name}（${raw.toUpperCase()}）`;
  } catch {
    // 忽略不支持 Intl.DisplayNames 的环境
  }
  return raw;
}

function formatCacheStatus(key: any): string {
  const raw = String(key || '');
  const map: Record<string, string> = {
    bypass: '绕过缓存（BYPASS）',
    dynamic: '动态内容（DYNAMIC）',
    expired: '缓存过期（EXPIRED）',
    hit: '命中缓存（HIT）',
    miss: '未命中（MISS）',
    none: '未使用缓存（NONE）',
    revalidated: '重新验证（REVALIDATED）',
    stale: '过期缓存（STALE）',
    updating: '后台更新（UPDATING）',
  };
  return map[raw.toLowerCase()] || raw;
}

const schema = computed(
  () => data.value?.display_schema || ({} as Record<string, BusinessApi.CfAnalyticsDisplayGroup>),
);
const display = computed(
  () =>
    data.value?.display || {
      groups: {},
      items: {},
    },
);

function itemOn(key: string): boolean {
  return display.value?.items?.[key] !== false;
}

function groupHasEnabled(groupKey: string): boolean {
  const group = schema.value?.[groupKey];
  if (!group) return false;
  if (display.value?.groups?.[groupKey] === false) return false;
  return Object.keys(group.items || {}).some((ik) => itemOn(ik));
}

const visibleTabs = computed(() =>
  groupOrder
    .filter((gk) => groupHasEnabled(gk))
    .map((gk) => ({
      key: gk,
      label: schema.value?.[gk]?.label || gk,
    })),
);

watch(
  visibleTabs,
  (tabs) => {
    if (!tabs.some((tab) => tab.key === activeTab.value)) {
      activeTab.value = tabs[0]?.key || 'overview';
    }
  },
  { immediate: true },
);

const isUsable = computed(() => {
  const d = data.value;
  return !!d && d.configured && d.enabled && (d.zone_ok || d.rum_ok || d.dns_ok || d.performance_ok);
});

const useRum = computed(() => !!data.value?.rum_ok);

const overviewMetrics = computed(() => {
  const d = data.value;
  if (!d) return [];
  const today = d.today || ({} as BusinessApi.CfAnalyticsData['today']);
  const sum = d.summary || ({} as BusinessApi.CfAnalyticsData['summary']);
  if (useRum.value) {
    return [
      {
        bg: 'bg-blue-50 dark:bg-blue-500/10',
        color: 'text-blue-600',
        hint: `今日独立访客 ${formatNum(today.web_visits)}`,
        icon: 'lucide:eye',
        label: '今日浏览量',
        value: formatNum(today.page_views),
      },
      {
        bg: 'bg-emerald-50 dark:bg-emerald-500/10',
        color: 'text-emerald-600',
        hint: `独立访客 ${formatNum(sum.web_visits)}`,
        icon: 'lucide:users',
        label: `近 ${range.value} 天浏览量`,
        value: formatNum(sum.page_views),
      },
      {
        bg: 'bg-amber-50 dark:bg-amber-500/10',
        color: 'text-amber-600',
        hint: `今日请求 ${formatNum(today.requests)} 次`,
        icon: 'lucide:activity',
        label: `近 ${range.value} 天请求数`,
        value: formatNum(sum.requests),
      },
      {
        bg: 'bg-violet-50 dark:bg-violet-500/10',
        color: 'text-violet-600',
        hint: `今日流量 ${formatBytes(today.bytes)}`,
        icon: 'lucide:database',
        label: `近 ${range.value} 天流量`,
        value: formatBytes(sum.bytes),
      },
    ];
  }
  return [
    {
      bg: 'bg-blue-50 dark:bg-blue-500/10',
      color: 'text-blue-600',
      hint: `今日访问 ${formatNum(today.zone_visits)}`,
      icon: 'lucide:activity',
      label: '今日请求数',
      value: formatNum(today.requests),
    },
    {
      bg: 'bg-emerald-50 dark:bg-emerald-500/10',
      color: 'text-emerald-600',
      hint: `近 ${range.value} 天访问 ${formatNum(sum.zone_visits)}`,
      icon: 'lucide:globe',
      label: `近 ${range.value} 天请求数`,
      value: formatNum(sum.requests),
    },
    {
      bg: 'bg-amber-50 dark:bg-amber-500/10',
      color: 'text-amber-600',
      hint: 'Cloudflare 边缘访问口径',
      icon: 'lucide:users',
      label: `近 ${range.value} 天访问`,
      value: formatNum(sum.zone_visits),
    },
    {
      bg: 'bg-violet-50 dark:bg-violet-500/10',
      color: 'text-violet-600',
      hint: `今日流量 ${formatBytes(today.bytes)}`,
      icon: 'lucide:database',
      label: `近 ${range.value} 天流量`,
      value: formatBytes(sum.bytes),
    },
  ];
});

const trafficMetrics = computed(() => {
  const d = data.value;
  if (!d) return [];
  const sum = d.summary;
  const today = d.today;
  return [
    {
      bg: 'bg-blue-50 dark:bg-blue-500/10',
      color: 'text-blue-600',
      hint: `今日 ${formatNum(today.requests)} 次`,
      icon: 'lucide:activity',
      label: `近 ${range.value} 天请求数`,
      value: formatNum(sum.requests),
    },
    {
      bg: 'bg-violet-50 dark:bg-violet-500/10',
      color: 'text-violet-600',
      hint: `今日 ${formatBytes(today.bytes)}`,
      icon: 'lucide:database',
      label: `近 ${range.value} 天数据传输`,
      value: formatBytes(sum.bytes),
    },
    {
      bg: 'bg-emerald-50 dark:bg-emerald-500/10',
      color: 'text-emerald-600',
      hint: `今日访问 ${formatNum(today.zone_visits)}`,
      icon: 'lucide:users',
      label: `近 ${range.value} 天访问总数`,
      value: formatNum(sum.zone_visits),
    },
    {
      bg: 'bg-rose-50 dark:bg-rose-500/10',
      color: 'text-rose-600',
      hint: `${formatNum(sum.error_5xx_count)} 次 5xx 响应`,
      icon: 'lucide:shield-alert',
      label: `近 ${range.value} 天 5xx 错误率`,
      value: formatPct(sum.error_5xx_rate),
    },
  ];
});

const visitorMetrics = computed(() => {
  const d = data.value;
  if (!d) return [];
  const sum = d.summary;
  const today = d.today;
  return [
    {
      bg: 'bg-blue-50 dark:bg-blue-500/10',
      color: 'text-blue-600',
      hint: 'Cloudflare Web Analytics 页面加载量',
      icon: 'lucide:eye',
      label: '今日页面浏览量',
      value: formatNum(today.page_views),
    },
    {
      bg: 'bg-emerald-50 dark:bg-emerald-500/10',
      color: 'text-emerald-600',
      hint: 'Cloudflare Web Analytics 独立访客',
      icon: 'lucide:users',
      label: '今日访问总数',
      value: formatNum(today.web_visits),
    },
    {
      bg: 'bg-amber-50 dark:bg-amber-500/10',
      color: 'text-amber-600',
      hint: `独立访客 ${formatNum(sum.web_visits)}`,
      icon: 'lucide:eye',
      label: `近 ${range.value} 天浏览量`,
      value: formatNum(sum.page_views),
    },
    {
      bg: 'bg-violet-50 dark:bg-violet-500/10',
      color: 'text-violet-600',
      hint: `近 ${range.value} 天访问总数`,
      icon: 'lucide:users',
      label: '独立访客总数',
      value: formatNum(sum.web_visits),
    },
  ];
});

const cacheMetrics = computed(() => {
  const d = data.value;
  if (!d) return [];
  const sum = d.summary;
  const list = d.cache_status || [];
  const hitCount = list
    .filter((it) => ['HIT', 'STALE', 'REVALIDATED', 'UPDATING'].includes(String(it.key || '').toUpperCase()))
    .reduce((acc, it) => acc + Number(it.count || 0), 0);
  return [
    {
      bg: 'bg-blue-50 dark:bg-blue-500/10',
      color: 'text-blue-600',
      hint: `${formatNum(hitCount)} 次缓存命中类请求`,
      icon: 'lucide:database',
      label: `近 ${range.value} 天缓存命中率`,
      value: formatPct(sum.cache_hit_rate),
    },
    {
      bg: 'bg-emerald-50 dark:bg-emerald-500/10',
      color: 'text-emerald-600',
      hint: `总请求 ${formatNum(sum.requests)} 次`,
      icon: 'lucide:check',
      label: '缓存命中类请求数',
      value: formatNum(hitCount),
    },
    {
      bg: 'bg-amber-50 dark:bg-amber-500/10',
      color: 'text-amber-600',
      hint: '按 cacheStatus 分组统计',
      icon: 'lucide:layers',
      label: '缓存状态种类',
      value: formatNum(list.length),
    },
  ];
});

const perfCards = computed(() => {
  const p = data.value?.performance || {};
  return [
    { key: 'page_load_time', label: '页面加载时间', value: formatMs(p.page_load_time) },
    { key: 'load_event_time', label: '加载事件耗时', value: formatMs(p.load_event_time) },
    { key: 'request_time', label: '请求耗时', value: formatMs(p.request_time) },
    { key: 'response_time', label: '响应耗时', value: formatMs(p.response_time) },
    { key: 'dns_time', label: 'DNS 解析耗时', value: formatMs(p.dns_time) },
    { key: 'connection_time', label: '连接耗时', value: formatMs(p.connection_time) },
    { key: 'tls_time', label: 'TLS 握手耗时', value: formatMs(p.tls_time) },
  ];
});

const perfBreakdown = computed(() => {
  const p = data.value?.performance || {};
  const rows = [
    { key: 'dns_time', label: 'DNS 解析', value: Number(p.dns_time || 0) },
    { key: 'connection_time', label: '建立连接', value: Number(p.connection_time || 0) },
    { key: 'tls_time', label: 'TLS 握手', value: Number(p.tls_time || 0) },
    { key: 'request_time', label: '请求发送', value: Number(p.request_time || 0) },
    { key: 'response_time', label: '响应接收', value: Number(p.response_time || 0) },
    { key: 'load_event_time', label: '加载事件', value: Number(p.load_event_time || 0) },
    { key: 'page_load_time', label: '页面加载', value: Number(p.page_load_time || 0) },
  ];
  const max = Math.max(1, ...rows.map((r) => r.value));
  return rows.map((r) => ({
    ...r,
    width: r.value > 0 ? `${Math.max(4, Math.round((r.value / max) * 100))}%` : '0%',
    displayValue: formatMs(r.value),
  }));
});

interface DisplayCard {
  formatKey?: (key: string) => string;
  formatValueHeader?: string;
  itemKey: string;
  items: BusinessApi.CfAnalyticsRankItem[];
  title: string;
  valueMode?: 'count' | 'visits' | 'requests';
}

const trafficRankCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d) return [];
  const cards: DisplayCard[] = [
    { itemKey: 'status_codes', items: d.status_codes || [], title: '热门状态码' },
    { formatKey: formatCountry, itemKey: 'countries', items: d.countries || [], title: '热门国家/地区' },
    { itemKey: 'client_ips', items: d.client_ips || [], title: '热门客户端 IP' },
    { itemKey: 'hosts', items: d.hosts || [], title: '热门主机' },
    { itemKey: 'paths', items: d.paths || [], title: '热门路径' },
    { itemKey: 'user_agents', items: d.user_agents || [], title: '热门用户代理' },
    { itemKey: 'http_versions', items: d.http_versions || [], title: '热门 HTTP 版本' },
    { itemKey: 'colos', items: d.colos || [], title: '热门数据中心' },
  ];
  return cards.filter((c) => itemOn(c.itemKey));
});

const visitorRankCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d) return [];
  const cards: DisplayCard[] = [
    { itemKey: 'browsers', items: d.browsers || [], title: '热门浏览器' },
    { itemKey: 'os', items: d.os || [], title: '热门操作系统' },
    { itemKey: 'devices', items: d.devices || [], title: '热门设备类型' },
    { itemKey: 'referrers', items: d.referrers || [], title: '热门来源' },
    { itemKey: 'visitor_paths', items: d.visitor_paths || [], title: '访客热门页面' },
  ];
  return cards.filter((c) => itemOn(c.itemKey));
});

const securityCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d || !itemOn('security_events')) return [];
  const sec = d.security;
  if (!sec?.available) return [];
  return [
    { itemKey: 'security_events', items: sec.actions || [], title: '热门安全动作' },
    { formatKey: formatCountry, itemKey: 'security_events', items: sec.countries || [], title: '热门攻击/拦截国家' },
    { itemKey: 'security_events', items: sec.ips || [], title: '热门安全事件 IP' },
  ];
});

const dnsRankCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d) return [];
  const cards: DisplayCard[] = [
    { itemKey: 'dns_queries', items: d.dns?.queries || [], title: '热门查询域名' },
    { itemKey: 'dns_types', items: d.dns?.types || [], title: '查询类型分布' },
    { itemKey: 'dns_rcodes', items: d.dns?.rcodes || [], title: '响应码分布' },
    { itemKey: 'dns_sources', items: d.dns?.sources || [], title: '热门来源 IP' },
  ];
  return cards.filter((c) => itemOn(c.itemKey));
});

const cacheRankCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d || !itemOn('cache_status_detail')) return [];
  return [
    {
      formatKey: formatCacheStatus,
      itemKey: 'cache_status_detail',
      items: d.cache_status || [],
      title: '缓存状态分布',
    },
  ];
});

const originRankCards = computed<DisplayCard[]>(() => {
  const d = data.value;
  if (!d || !itemOn('origin_status')) return [];
  return [
    { itemKey: 'origin_status', items: d.origin_status || [], title: '源站状态码分布' },
  ];
});

const currentRankCards = computed<DisplayCard[]>(() => {
  if (activeTab.value === 'traffic') return trafficRankCards.value;
  if (activeTab.value === 'visitors') return visitorRankCards.value;
  if (activeTab.value === 'security') return securityCards.value;
  if (activeTab.value === 'cache') return cacheRankCards.value;
  if (activeTab.value === 'origin') return originRankCards.value;
  if (activeTab.value === 'dns') return dnsRankCards.value;
  return [];
});

const { width: windowWidth } = useWindowSize();

// 估算排行卡片高度（仅用于自动分栏，不影响实际渲染高度）
function estimateCardHeight(card: DisplayCard): number {
  const n = card.items?.length || 0;
  return n === 0 ? 3.8 : 2.6 + n;
}

// 生成把 n 张卡片按顺序切成 k 列的所有切分点
function partitionPoints(n: number, k: number): number[][] {
  const res: number[][] = [];
  const walk = (start: number, left: number, acc: number[]) => {
    if (left === 1) {
      res.push([...acc, n]);
      return;
    }
    for (let end = start + 1; end <= n - (left - 1); end++) {
      walk(end, left - 1, [...acc, end]);
    }
  };
  walk(0, k, []);
  return res;
}

/**
 * 根据当前启用的展示项自动分栏：
 * 估算各卡片高度，按原顺序切分成多列，选择高度最均衡的方案，避免出现大片空白。
 */
const rankColumns = computed<DisplayCard[][]>(() => {
  const cards = currentRankCards.value;
  const n = cards.length;
  if (n === 0) return [];
  const w = windowWidth.value || 1280;
  const maxCols = w >= 1280 ? 3 : w >= 768 ? 2 : 1;
  if (n === 1 || maxCols === 1) return [cards];

  const heights = cards.map(estimateCardHeight);
  const kMin = Math.min(2, maxCols, n);
  const kMax = Math.min(maxCols, n);
  let best: { cols: DisplayCard[][]; score: number } | null = null;

  for (let k = kMin; k <= kMax; k++) {
    for (const points of partitionPoints(n, k)) {
      const cols: DisplayCard[][] = [];
      const colHeights: number[] = [];
      let start = 0;
      for (const end of points) {
        cols.push(cards.slice(start, end));
        let h = 0;
        for (let i = start; i < end; i++) h += heights[i] || 0;
        colHeights.push(h);
        start = end;
      }
      const maxH = Math.max(...colHeights);
      const minH = Math.min(...colHeights);
      // 主要惩罚最高列与最矮列的落差，其次倾向于列数更紧凑的方案
      const score = maxH + 2 * (maxH - minH);
      if (
        !best ||
        score < best.score - 1e-6 ||
        (Math.abs(score - best.score) <= 1e-6 && cols.length > best.cols.length)
      ) {
        best = { cols, score };
      }
    }
  }
  return best?.cols || [cards];
});

function cardMax(items: BusinessApi.CfAnalyticsRankItem[]): number {
  return Math.max(1, ...(items || []).map((it) => Number(it.count || 0)));
}

function cardPercent(item: BusinessApi.CfAnalyticsRankItem, items: BusinessApi.CfAnalyticsRankItem[]): string {
  const max = cardMax(items);
  const n = Number(item.count || 0);
  return `${Math.max(3, Math.round((n / max) * 100))}%`;
}

function displayCardKey(card: DisplayCard, key: string): string {
  return card.formatKey ? card.formatKey(key) : key;
}

const topMax = computed(() => {
  const list = data.value?.top_pages || [];
  return Math.max(1, ...list.map((p) => Number(p.count || 0)));
});

function topPercent(count: any): string {
  const n = Number(count || 0);
  return `${Math.max(3, Math.round((n / topMax.value) * 100))}%`;
}

const trendSeries = computed(() => {
  if (!useRum.value) {
    return [
      { color: '#2563eb', key: 'requests', label: '请求数' },
      { color: '#10b981', key: 'zone_visits', label: '访问数' },
    ];
  }
  return [
    { color: '#2563eb', key: 'page_views', label: '浏览量' },
    { color: '#10b981', key: 'web_visits', label: '独立访客' },
  ];
});

async function load(force = false) {
  loading.value = true;
  errorMsg.value = '';
  try {
    const res = await getCfAnalyticsApi({
      force: force ? 1 : 0,
      range: range.value,
    });
    data.value = res;
    loaded.value = true;
  } catch (error: any) {
    errorMsg.value =
      error?.message || error?.response?.data?.message || '访问统计数据加载失败';
  } finally {
    loading.value = false;
  }
}

function setRange(next: 7 | 30) {
  if (range.value === next) return;
  range.value = next;
  load(false);
}

function goConfig() {
  router.push('/system/cf-analytics');
}

onMounted(() => load(false));

defineExpose({
  refresh: () => load(true),
});
</script>

<template>
  <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
    <!-- 首次加载 -->
    <div
      v-if="!loaded && loading"
      class="flex items-center justify-center gap-2 py-10 text-sm text-muted-foreground"
    >
      <IconifyIcon class="size-4 animate-spin" icon="lucide:loader-circle" />
      正在加载 Cloudflare 访问统计...
    </div>

    <!-- 加载失败 -->
    <div
      v-else-if="errorMsg && !data"
      class="flex flex-wrap items-center justify-between gap-3 py-3"
    >
      <div class="flex items-center gap-2 text-sm text-rose-600">
        <IconifyIcon class="size-4" icon="lucide:circle-alert" />
        {{ errorMsg }}
      </div>
      <div class="flex items-center gap-2">
        <button
          class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium text-foreground transition hover:bg-accent"
          type="button"
          @click="load(false)"
        >
          <IconifyIcon class="size-3.5" icon="lucide:refresh-cw" />
          重试
        </button>
        <button
          v-if="props.showConfigLink"
          class="inline-flex h-8 items-center gap-1.5 rounded-md bg-primary px-3 text-xs font-medium text-primary-foreground transition hover:opacity-90"
          type="button"
          @click="goConfig"
        >
          统计配置
        </button>
      </div>
    </div>

    <!-- 未配置 -->
    <div
      v-else-if="data && !data.configured"
      class="flex flex-wrap items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-500/10">
          <IconifyIcon class="size-5" icon="lucide:globe" />
        </div>
        <div>
          <div class="text-base font-semibold text-foreground">
            访问统计（Cloudflare）
          </div>
          <div class="mt-0.5 text-xs text-muted-foreground">
            尚未配置 Cloudflare API，配置后可在这里查看网站访问趋势、流量、访客与 DNS 等统计
          </div>
        </div>
      </div>
      <button
        v-if="props.showConfigLink"
        class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition hover:opacity-90"
        type="button"
        @click="goConfig"
      >
        <IconifyIcon class="size-4" icon="lucide:settings-2" />
        去配置
      </button>
    </div>

    <!-- 已关闭 -->
    <div
      v-else-if="data && data.configured && !data.enabled"
      class="flex flex-wrap items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-muted text-muted-foreground">
          <IconifyIcon class="size-5" icon="lucide:globe" />
        </div>
        <div>
          <div class="text-base font-semibold text-foreground">
            访问统计（Cloudflare）
          </div>
          <div class="mt-0.5 text-xs text-muted-foreground">
            已保存 Cloudflare 配置，但统计功能当前处于关闭状态
          </div>
        </div>
      </div>
      <button
        v-if="props.showConfigLink"
        class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm font-medium text-foreground transition hover:bg-accent"
        type="button"
        @click="goConfig"
      >
        <IconifyIcon class="size-4" icon="lucide:settings-2" />
        去开启
      </button>
    </div>

    <!-- 拉取失败 -->
    <div v-else-if="data && data.enabled && !isUsable" class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2 text-sm font-medium text-foreground">
          <IconifyIcon class="size-4 text-primary" icon="lucide:globe" />
          访问统计（Cloudflare）
        </div>
        <div class="flex items-center gap-2">
          <button
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium text-foreground transition hover:bg-accent disabled:opacity-60"
            :disabled="loading"
            type="button"
            @click="refreshWithToast(() => load(true), '统计数据已刷新')"
          >
            <IconifyIcon
              class="size-3.5"
              :class="{ 'animate-spin': loading }"
              icon="lucide:refresh-cw"
            />
            刷新数据
          </button>
          <button
            v-if="props.showConfigLink"
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium text-foreground transition hover:bg-accent"
            type="button"
            @click="goConfig"
          >
            <IconifyIcon class="size-3.5" icon="lucide:settings-2" />
            统计配置
          </button>
        </div>
      </div>
      <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-xs leading-relaxed text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
        <div class="font-medium">Cloudflare 数据拉取失败</div>
        <div class="mt-1">{{ data.message || data.zone_error || data.rum_error || '请检查 API Token、Account ID、Zone ID 是否正确' }}</div>
      </div>
    </div>

    <!-- 正常数据面板 -->
    <template v-else-if="data && isUsable">
      <!-- 头部 -->
      <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
          <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-blue-600 text-white shadow-sm">
            <IconifyIcon class="size-5" icon="lucide:globe" />
          </div>
          <div>
            <div class="flex flex-wrap items-center gap-2">
              <span class="text-base font-semibold text-foreground">访问统计</span>
              <span class="rounded-full bg-sky-50 px-2 py-0.5 text-[11px] font-medium text-sky-700 dark:bg-sky-500/10 dark:text-sky-300">
                Cloudflare Analytics
              </span>
            </div>
            <div class="mt-0.5 text-xs text-muted-foreground">
              更新于 {{ data.fetched_at || '-' }}
              <span v-if="data.cached">（缓存）</span>
              · 数据来自 Cloudflare 边缘流量与 Web Analytics
            </div>
          </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="inline-flex h-8 items-center rounded-md border border-border bg-background p-0.5 text-xs">
            <button
              class="h-7 rounded px-2.5 font-medium transition"
              :class="range === 7 ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent'"
              type="button"
              @click="setRange(7)"
            >
              近 7 天
            </button>
            <button
              class="h-7 rounded px-2.5 font-medium transition"
              :class="range === 30 ? 'bg-primary text-primary-foreground' : 'text-muted-foreground hover:bg-accent'"
              type="button"
              @click="setRange(30)"
            >
              近 30 天
            </button>
          </div>
          <button
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium text-foreground transition hover:bg-accent disabled:opacity-60"
            :disabled="loading"
            title="强制刷新数据（会重新请求 Cloudflare API）"
            type="button"
            @click="refreshWithToast(() => load(true), '统计数据已刷新')"
          >
            <IconifyIcon
              class="size-3.5"
              :class="{ 'animate-spin': loading }"
              icon="lucide:refresh-cw"
            />
            刷新
          </button>
          <button
            v-if="props.showConfigLink"
            class="inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs font-medium text-foreground transition hover:bg-accent"
            type="button"
            @click="goConfig"
          >
            <IconifyIcon class="size-3.5" icon="lucide:settings-2" />
            统计配置
          </button>
        </div>
      </div>

      <div
        v-if="data.warning"
        class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-relaxed text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
      >
        {{ data.warning }}
      </div>

      <!-- 所有展示项关闭提示 -->
      <div
        v-if="visibleTabs.length === 0"
        class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-dashed border-border px-4 py-6 text-sm text-muted-foreground"
      >
        <span>当前所有统计展示项都已在配置中关闭。</span>
        <button
          v-if="props.showConfigLink"
          class="inline-flex h-8 items-center gap-1.5 rounded-md bg-primary px-3 text-xs font-medium text-primary-foreground"
          type="button"
          @click="goConfig"
        >
          去配置展示项
        </button>
      </div>

      <template v-else>
        <!-- 分类标签 -->
        <div class="mb-4 flex flex-wrap items-center gap-1.5 border-b border-border pb-2">
          <button
            v-for="tab in visibleTabs"
            :key="tab.key"
            class="inline-flex h-8 items-center rounded-md px-3 text-xs font-medium transition"
            :class="
              activeTab === tab.key
                ? 'bg-primary text-primary-foreground shadow-sm'
                : 'text-muted-foreground hover:bg-accent hover:text-foreground'
            "
            type="button"
            @click="activeTab = tab.key"
          >
            {{ tab.label }}
          </button>
        </div>

        <!-- 概览 -->
        <div v-if="activeTab === 'overview'" class="space-y-4">
          <div v-if="itemOn('summary_cards')" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div
              v-for="m in overviewMetrics"
              :key="m.label"
              class="rounded-lg border border-border/70 bg-background px-4 py-3"
            >
              <div class="flex items-center gap-2 text-xs text-muted-foreground">
                <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="m.bg">
                  <IconifyIcon class="size-3.5" :class="m.color" :icon="m.icon" />
                </span>
                {{ m.label }}
              </div>
              <div class="mt-1.5 text-2xl font-semibold text-foreground">{{ m.value }}</div>
              <div class="mt-0.5 truncate text-[11px] text-muted-foreground">{{ m.hint }}</div>
            </div>
          </div>

          <div v-if="itemOn('trend_chart')" class="rounded-lg border border-border/70 bg-background p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
              <div class="text-sm font-semibold text-foreground">近 {{ range }} 天访问趋势</div>
              <div class="flex items-center gap-3 text-[11px] text-muted-foreground">
                <span v-for="s in trendSeries" :key="s.key" class="inline-flex items-center gap-1">
                  <span class="inline-block size-2 rounded-sm" :style="{ background: s.color }"></span>
                  {{ s.label }}
                </span>
              </div>
            </div>
            <AnalyticsBarChart :days="data.days" :series="trendSeries" :height="160" />
          </div>

          <div v-if="itemOn('top_pages')" class="rounded-lg border border-border/70 bg-background p-4">
            <div class="mb-3 flex items-center justify-between gap-2">
              <div class="text-sm font-semibold text-foreground">
                热门页面 Top {{ data.top_pages.length || 8 }}
              </div>
              <span class="text-[11px] text-muted-foreground">
                {{ data.top_source === 'rum' ? 'Web Analytics' : '边缘 HTML 请求' }}
              </span>
            </div>
            <div v-if="!data.top_pages.length" class="py-8 text-center text-xs text-muted-foreground">
              暂无热门页面数据
            </div>
            <div v-else class="grid grid-cols-1 gap-x-6 gap-y-2.5 md:grid-cols-2">
              <div v-for="(p, idx) in data.top_pages" :key="p.key || p.path || idx">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <span class="min-w-0 truncate text-foreground" :title="p.key || p.path">
                    <span class="mr-1.5 text-muted-foreground">{{ idx + 1 }}.</span>{{ p.key || p.path }}
                  </span>
                  <span class="shrink-0 text-muted-foreground">{{ formatNum(p.count) }} 次</span>
                </div>
                <div class="mt-1 h-1 overflow-hidden rounded-full bg-muted">
                  <div class="h-full rounded-full bg-primary/60" :style="{ width: topPercent(p.count) }"></div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- 请求 -->
        <div v-else-if="activeTab === 'traffic'" class="space-y-4">
          <div v-if="itemOn('traffic_kpi')" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
            <div
              v-for="m in trafficMetrics"
              :key="m.label"
              class="rounded-lg border border-border/70 bg-background px-4 py-3"
            >
              <div class="flex items-center gap-2 text-xs text-muted-foreground">
                <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="m.bg">
                  <IconifyIcon class="size-3.5" :class="m.color" :icon="m.icon" />
                </span>
                {{ m.label }}
              </div>
              <div class="mt-1.5 text-2xl font-semibold text-foreground">{{ m.value }}</div>
              <div class="mt-0.5 truncate text-[11px] text-muted-foreground">{{ m.hint }}</div>
            </div>
          </div>

          <template v-if="itemOn('traffic_trend')">
            <div class="rounded-lg border border-border/70 bg-background p-4">
              <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm font-semibold text-foreground">请求量 / 访问量趋势</div>
                <div class="flex items-center gap-3 text-[11px] text-muted-foreground">
                  <span class="inline-flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-primary"></span>请求数</span>
                  <span class="inline-flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-emerald-400"></span>访问数</span>
                </div>
              </div>
              <AnalyticsBarChart
                :days="data.days"
                :series="[
                  { color: '#2563eb', key: 'requests', label: '请求数' },
                  { color: '#10b981', key: 'zone_visits', label: '访问数' },
                ]"
                :height="150"
              />
            </div>
            <div class="rounded-lg border border-border/70 bg-background p-4">
              <div class="mb-3 text-sm font-semibold text-foreground">页面流量趋势</div>
              <AnalyticsBarChart
                :days="data.days"
                :series="[{ color: '#8b5cf6', key: 'bytes', label: '流量' }]"
                unit="bytes"
                :height="130"
              />
            </div>
          </template>
        </div>

        <!-- 访客 -->
        <div v-else-if="activeTab === 'visitors'" class="space-y-4">
          <div
            v-if="!data.rum_ok"
            class="rounded-lg border border-sky-200/80 bg-sky-50 px-4 py-3 text-xs leading-relaxed text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300"
          >
            当前未获取到 Cloudflare Web Analytics 数据，请确认 Account ID 正确，并在 Cloudflare 控制台 Analytics &amp; Logs → Web Analytics 为域名开启 Web Analytics。
          </div>
          <template v-else>
            <div v-if="itemOn('rum_kpi')" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
              <div
                v-for="m in visitorMetrics"
                :key="m.label"
                class="rounded-lg border border-border/70 bg-background px-4 py-3"
              >
                <div class="flex items-center gap-2 text-xs text-muted-foreground">
                  <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="m.bg">
                    <IconifyIcon class="size-3.5" :class="m.color" :icon="m.icon" />
                  </span>
                  {{ m.label }}
                </div>
                <div class="mt-1.5 text-2xl font-semibold text-foreground">{{ m.value }}</div>
                <div class="mt-0.5 truncate text-[11px] text-muted-foreground">{{ m.hint }}</div>
              </div>
            </div>

            <div v-if="itemOn('visitor_trend')" class="rounded-lg border border-border/70 bg-background p-4">
              <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                <div class="text-sm font-semibold text-foreground">页面浏览量 / 访问量趋势</div>
                <div class="flex items-center gap-3 text-[11px] text-muted-foreground">
                  <span class="inline-flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-primary"></span>浏览量</span>
                  <span class="inline-flex items-center gap-1"><span class="inline-block size-2 rounded-sm bg-emerald-400"></span>独立访客</span>
                </div>
              </div>
              <AnalyticsBarChart
                :days="data.days"
                :series="[
                  { color: '#2563eb', key: 'page_views', label: '浏览量' },
                  { color: '#10b981', key: 'web_visits', label: '独立访客' },
                ]"
                :height="150"
              />
            </div>

            <div v-if="itemOn('geo_map')" class="rounded-lg border border-border/70 bg-background p-4">
              <div class="mb-2 text-sm font-semibold text-foreground">访客地理位置图</div>
              <WorldGeoMap :data="data.visitor_countries" height="330px" />
            </div>
          </template>
        </div>

        <!-- 性能 -->
        <div v-else-if="activeTab === 'performance'" class="space-y-4">
          <div
            v-if="!data.performance_ok"
            class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
          >
            暂未获取到性能数据：{{ data.performance_error || 'Web Analytics 样本不足或权限受限' }}
          </div>
          <template v-else>
            <div v-if="itemOn('perf_overview')" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
              <div
                v-for="m in perfCards.slice(0, 4)"
                :key="m.key"
                class="rounded-lg border border-border/70 bg-background px-4 py-3"
              >
                <div class="text-xs text-muted-foreground">{{ m.label }}</div>
                <div class="mt-1.5 text-xl font-semibold text-foreground">{{ m.value }}</div>
                <div class="mt-0.5 text-[11px] text-muted-foreground">
                  平均耗时 · {{ data.performance?.samples || 0 }} 个样本
                </div>
              </div>
            </div>
            <div v-if="itemOn('perf_breakdown')" class="rounded-lg border border-border/70 bg-background p-4">
              <div class="mb-3 text-sm font-semibold text-foreground">页面加载耗时细分（平均）</div>
              <div class="grid grid-cols-1 gap-x-8 gap-y-3 md:grid-cols-2">
                <div v-for="row in perfBreakdown" :key="row.key">
                  <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="text-muted-foreground">{{ row.label }}</span>
                    <span class="font-medium text-foreground">{{ row.displayValue }}</span>
                  </div>
                  <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-muted">
                    <div class="h-full rounded-full bg-primary/70" :style="{ width: row.width }"></div>
                  </div>
                </div>
              </div>
            </div>
          </template>
        </div>

        <!-- 安全性 -->
        <div v-else-if="activeTab === 'security'" class="space-y-3">
          <div
            class="rounded-lg border px-4 py-3 text-xs leading-relaxed"
            :class="
              data.security?.available
                ? 'border-sky-200/80 bg-sky-50 text-sky-800 dark:border-sky-500/30 dark:bg-sky-500/10 dark:text-sky-300'
                : 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300'
            "
          >
            {{ data.security?.message || '当前套餐暂不支持安全事件统计' }}
            <span v-if="data.security?.available">
              （本次样本：{{ formatNum(data.security.sample_count) }} 条）
            </span>
          </div>
        </div>

        <!-- 缓存 -->
        <div v-else-if="activeTab === 'cache'" class="space-y-4">
          <div v-if="itemOn('cache_kpi')" class="grid grid-cols-2 gap-3 xl:grid-cols-3">
            <div
              v-for="m in cacheMetrics"
              :key="m.label"
              class="rounded-lg border border-border/70 bg-background px-4 py-3"
            >
              <div class="flex items-center gap-2 text-xs text-muted-foreground">
                <span class="flex size-6 shrink-0 items-center justify-center rounded-md" :class="m.bg">
                  <IconifyIcon class="size-3.5" :class="m.color" :icon="m.icon" />
                </span>
                {{ m.label }}
              </div>
              <div class="mt-1.5 text-2xl font-semibold text-foreground">{{ m.value }}</div>
              <div class="mt-0.5 truncate text-[11px] text-muted-foreground">{{ m.hint }}</div>
            </div>
          </div>
        </div>

        <!-- 分类排行卡片（请求 / 访客 / 安全性 / 缓存 / 源站 / DNS） -->
        <!-- 单卡片分类（缓存、源站）占满整行并内部双列排布；多卡片按估算高度自动均衡分栏，避免出现大片空白 -->
        <div v-if="currentRankCards.length > 0" class="mt-4">
          <div class="flex items-start gap-4">
            <div
              v-for="(col, colIdx) in rankColumns"
              :key="colIdx"
              class="flex min-w-0 flex-1 flex-col gap-4"
            >
              <div
                v-for="card in col"
                :key="card.title + card.itemKey"
                class="rounded-lg border border-border/70 bg-background p-4"
              >
                <div class="mb-3 flex items-center justify-between gap-2">
                  <div class="text-sm font-semibold text-foreground">{{ card.title }}</div>
                  <span class="text-[11px] text-muted-foreground">Top {{ card.items.length || 0 }}</span>
                </div>
                <div v-if="!card.items.length" class="py-6 text-center text-xs text-muted-foreground">
                  暂无数据
                </div>
                <div
                  v-else
                  :class="
                    currentRankCards.length === 1
                      ? 'grid grid-cols-1 gap-x-8 gap-y-2.5 md:grid-cols-2'
                      : 'space-y-2.5'
                  "
                >
                  <div v-for="(item, idx) in card.items" :key="item.key || idx">
                    <div class="flex items-center justify-between gap-2 text-xs">
                      <span class="min-w-0 truncate text-foreground" :title="item.key">
                        <span class="mr-1.5 text-muted-foreground">{{ idx + 1 }}.</span>{{ displayCardKey(card, item.key) }}
                      </span>
                      <span class="shrink-0 text-muted-foreground">{{ formatNum(item.count) }} 次</span>
                    </div>
                    <div class="mt-1 h-1 overflow-hidden rounded-full bg-muted">
                      <div class="h-full rounded-full bg-primary/60" :style="{ width: cardPercent(item, card.items) }"></div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </template>
  </div>
</template>
