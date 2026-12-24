<script setup lang="ts">
import { computed } from 'vue';

defineOptions({ name: 'AnalyticsBarChart' });

interface ChartSeries {
  color?: string;
  key: string;
  label: string;
}

const props = withDefaults(
  defineProps<{
    days: any[];
    height?: number;
    series: ChartSeries[];
    unit?: 'bytes' | 'ms' | 'number';
  }>(),
  {
    height: 150,
    unit: 'number',
  },
);

const palette = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#ef4444'];

function valueOf(day: any, key: string): number {
  const n = Number(day?.[key] || 0);
  return Number.isFinite(n) ? n : 0;
}

function formatVal(value: any): string {
  const n = Number(value || 0);
  if (!Number.isFinite(n)) return '0';
  if (props.unit === 'bytes') {
    if (n <= 0) return '0 B';
    const units = ['B', 'KB', 'MB', 'GB', 'TB'];
    let v = n;
    let i = 0;
    while (v >= 1024 && i < units.length - 1) {
      v /= 1024;
      i++;
    }
    return `${v >= 100 || i === 0 ? v.toFixed(0) : v.toFixed(2)} ${units[i]}`;
  }
  if (props.unit === 'ms') {
    if (n <= 0) return '0 ms';
    if (n >= 1000) return `${(n / 1000).toFixed(2)} s`;
    return `${n.toFixed(0)} ms`;
  }
  return n.toLocaleString('zh-CN');
}

function formatAxis(value: any): string {
  const n = Number(value || 0);
  if (!Number.isFinite(n)) return '0';
  if (props.unit === 'bytes') {
    if (n >= 1024 ** 3) return `${(n / 1024 ** 3).toFixed(1)}G`;
    if (n >= 1024 ** 2) return `${(n / 1024 ** 2).toFixed(1)}M`;
    if (n >= 1024) return `${(n / 1024).toFixed(0)}K`;
    return `${n}`;
  }
  if (n >= 1_000_000) return `${(n / 1_000_000).toFixed(1)}M`;
  if (n >= 1000) return `${(n / 1000).toFixed(1)}K`;
  return `${n}`;
}

const maxValue = computed(() => {
  let max = 0;
  for (const day of props.days || []) {
    for (const s of props.series) {
      const v = valueOf(day, s.key);
      if (v > max) max = v;
    }
  }
  return Math.max(1, max);
});

const axisTicks = computed(() => {
  const max = maxValue.value;
  return [max, max / 2, 0].map((v) => formatAxis(v));
});

function barHeight(day: any, key: string): string {
  const n = valueOf(day, key);
  if (n <= 0) return '2px';
  return `${Math.max(4, Math.round((n / maxValue.value) * 100))}%`;
}

function dayTooltip(day: any): string {
  const lines = [String(day?.date || day?.label || '')];
  props.series.forEach((s) => {
    lines.push(`${s.label}：${formatVal(valueOf(day, s.key))}`);
  });
  return lines.join('\n');
}

function showLabel(index: number, total: number): boolean {
  if (total <= 10) return true;
  if (index === 0 || index === total - 1) return true;
  return index % 5 === 0;
}
</script>

<template>
  <div class="w-full">
    <div class="flex gap-2">
      <!-- 纵轴刻度 -->
      <div
        class="flex shrink-0 flex-col justify-between pb-[22px] pr-1 text-right text-[10px] text-muted-foreground"
        :style="{ height: `${height + 22}px` }"
      >
        <span>{{ axisTicks[0] }}</span>
        <span>{{ axisTicks[1] }}</span>
        <span>{{ axisTicks[2] }}</span>
      </div>
      <div class="min-w-0 flex-1">
        <div
          class="flex w-full items-end gap-[2px] border-b border-border/60"
          :style="{ height: `${height}px` }"
        >
          <div
            v-for="(day, index) in days"
            :key="day.date || index"
            class="flex h-full min-w-0 flex-1 items-end justify-center gap-[2px]"
            :title="dayTooltip(day)"
          >
            <div
              v-for="(s, si) in series"
              :key="s.key"
              class="min-w-[2px] flex-1 rounded-t transition-all"
              :style="{
                background: s.color || palette[si % palette.length],
                height: barHeight(day, s.key),
                maxWidth: days.length > 14 ? '5px' : '10px',
              }"
            ></div>
          </div>
        </div>
        <div class="mt-1.5 flex w-full text-[10px] text-muted-foreground">
          <div
            v-for="(day, index) in days"
            :key="day.date || index"
            class="min-w-0 flex-1 text-center"
          >
            <span v-if="showLabel(index, days.length)" class="inline-block whitespace-nowrap">
              {{ day.label }}
            </span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
