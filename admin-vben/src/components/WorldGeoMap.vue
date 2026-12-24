<script setup lang="ts">
import type { EchartsUIType } from '@vben/plugins/echarts';

import type { BusinessApi } from '#/api';

import { computed, onMounted, ref, watch } from 'vue';

import { EchartsUI, echarts, useEcharts } from '@vben/plugins/echarts';
import { usePreferences } from '@vben/preferences';

import worldGeo from '#/assets/world-countries.json';

defineOptions({ name: 'WorldGeoMap' });

const props = withDefaults(
  defineProps<{
    data?: BusinessApi.CfAnalyticsRankItem[];
    height?: string;
  }>(),
  {
    data: () => [],
    height: '340px',
  },
);

let mapRegistered = false;
function ensureMapRegistered() {
  if (mapRegistered) return;
  try {
    echarts.registerMap('world-countries', worldGeo as any);
    mapRegistered = true;
  } catch {
    // 忽略重复注册
    mapRegistered = true;
  }
}

const chartRef = ref<EchartsUIType>();
const { renderEcharts } = useEcharts(chartRef);
const { isDark } = usePreferences();

// 有数据地区的蓝色渐变色阶（低 → 高），避免低值颜色过浅与无数据地区混淆
const RAMP: [number, number, number][] = [
  [147, 197, 253],
  [96, 165, 250],
  [37, 99, 235],
  [30, 58, 138],
];

function colorFor(count: number, max: number): string {
  const ratio = max > 0 ? count / max : 0;
  // 使用平方根缓动，让少量访问的国家也能清晰显示为蓝色
  const t = Math.min(1, Math.max(0, Math.sqrt(ratio)));
  const pos = t * (RAMP.length - 1);
  const idx = Math.min(RAMP.length - 2, Math.floor(pos));
  const f = pos - idx;
  const a = RAMP[idx]!;
  const b = RAMP[idx + 1]!;
  const c = a.map((v, i) => Math.round(v + (b[i]! - v) * f));
  return `rgb(${c[0]}, ${c[1]}, ${c[2]})`;
}

let zhRegionNames: Intl.DisplayNames | null = null;
function displayCountry(code: string): string {
  if (!code) return '未知';
  try {
    if (!zhRegionNames) {
      zhRegionNames = new Intl.DisplayNames(['zh-CN'], { type: 'region' });
    }
    const name = zhRegionNames.of(code.toUpperCase());
    if (name && name !== code) return name;
  } catch {
    // 忽略浏览器不支持
  }
  return code;
}

const rows = computed(() => {
  const list = Array.isArray(props.data) ? props.data : [];
  return list
    .map((item) => ({
      count: Number(item?.count || 0),
      key: String(item?.key || '').toUpperCase(),
      visits: Number(item?.visits || 0),
    }))
    .filter((item) => item.key);
});

const maxCount = computed(() => {
  return Math.max(1, ...rows.value.map((r) => r.count));
});

function render() {
  ensureMapRegistered();
  const data = rows.value;
  const lookup = new Map(data.map((d) => [d.key, d]));
  const max = maxCount.value;
  const noDataColor = isDark.value ? '#334155' : '#e2e8f0';
  const borderColor = isDark.value ? '#475569' : '#cbd5e1';
  renderEcharts({
    tooltip: {
      backgroundColor: 'rgba(15, 23, 42, 0.92)',
      borderWidth: 0,
      formatter: (params: any) => {
        const rawName = String(params?.name || '');
        const code = lookup.has(rawName.toUpperCase())
          ? rawName.toUpperCase()
          : rawName;
        const item = lookup.get(code);
        const label = displayCountry(code);
        if (!item) return `${label}：暂无访问数据`;
        return `${label}<br/>请求/浏览：${item.count.toLocaleString('zh-CN')}<br/>访问/访客：${item.visits.toLocaleString('zh-CN')}`;
      },
      textStyle: { color: '#e2e8f0', fontSize: 12 },
      trigger: 'item',
    },
    series: [
      {
        // 逐个国家直接写入 areaColor，避免 visualMap 在部分版本下不生效
        data: data.map((d) => ({
          itemStyle: { areaColor: colorFor(d.count, max) },
          name: d.key,
          value: d.count,
        })),
        emphasis: {
          itemStyle: { areaColor: '#f59e0b', borderColor: '#fff', borderWidth: 1 },
          label: { color: '#0f172a', show: false },
        },
        itemStyle: {
          areaColor: noDataColor,
          borderColor,
          borderWidth: 0.5,
        },
        label: { show: false },
        map: 'world-countries',
        nameProperty: 'name',
        roam: false,
        select: { disabled: true },
        type: 'map',
        zoom: 1.15,
      },
    ],
  } as any);
}

watch(
  [() => props.data, isDark],
  () => {
    render();
  },
  { deep: true },
);

onMounted(() => {
  render();
});
</script>

<template>
  <div class="relative w-full">
    <div class="mb-1 flex flex-wrap items-center justify-end gap-3 text-[11px] text-muted-foreground">
      <div class="flex items-center gap-1.5">
        <span
          class="inline-block h-2.5 w-10 rounded-sm"
          style="background: linear-gradient(90deg, #93c5fd 0%, #3b82f6 55%, #1e3a8a 100%)"
        ></span>
        <span>无</span>
        <span class="text-[10px]">→</span>
        <span>高访问量</span>
      </div>
      <div class="flex items-center gap-1.5">
        <span
          class="inline-block h-2.5 w-3.5 rounded-sm border border-slate-300 dark:border-slate-600"
          :style="{ backgroundColor: isDark ? '#334155' : '#e2e8f0' }"
        ></span>
        <span>无数据</span>
      </div>
    </div>
    <EchartsUI ref="chartRef" :height="height" width="100%" />
    <div class="mt-1 text-right text-[10px] text-muted-foreground">
      蓝色越深表示访问量越高，灰色地区暂无访问数据；数据来源 Cloudflare Web Analytics
    </div>
  </div>
</template>
