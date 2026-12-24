<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';

import { IconifyIcon } from '@vben/icons';

import { message } from 'ant-design-vue';

import { getShopOrdersApi, getShopProductsApi } from '#/api';

defineOptions({ name: 'ShopDashboard' });

const router = useRouter();
const loading = ref(false);
const stats = ref<Record<string, any>>({});
const recent = ref<Record<string, any>[]>([]);
const products = ref<Record<string, any>[]>([]);
const categories = ref<Record<string, any>[]>([]);
const categoryMap = computed(() => Object.fromEntries(categories.value.map((c) => [String(c.key), String(c.name)])));

function money(v: any) { const n = Number(v || 0); return Number.isFinite(n) ? n.toFixed(2) : '0.00'; }

async function load() {
  loading.value = true;
  try {
    const [orderRes, productRes] = await Promise.all([
      getShopOrdersApi({ status: 'all', page: 1, per: 6, q: '' }),
      getShopProductsApi(),
    ]);
    stats.value = orderRes.stats || {};
    recent.value = Array.isArray(orderRes.rows) ? orderRes.rows : [];
    products.value = Array.isArray(productRes.products) ? productRes.products : [];
    categories.value = Array.isArray(productRes.categories) ? productRes.categories : [];
  } catch {
    message.error('仪表盘数据加载失败');
  } finally {
    loading.value = false;
  }
}

const cards = computed(() => [
  { label: '全部订单', value: stats.value.total ?? 0, icon: 'lucide:receipt-text', color: 'text-primary' },
  { label: '今日订单', value: stats.value.today ?? 0, icon: 'lucide:calendar-days', color: 'text-sky-600' },
  { label: '待付款', value: stats.value.pending_payment ?? 0, icon: 'lucide:clock-3', color: 'text-amber-600' },
  { label: '待人工核查', value: stats.value.awaiting_verify ?? 0, icon: 'lucide:badge-check', color: 'text-orange-600' },
  { label: '已付款', value: stats.value.paid ?? 0, icon: 'lucide:wallet', color: 'text-emerald-600' },
  { label: '已完成', value: stats.value.completed ?? 0, icon: 'lucide:circle-check-big', color: 'text-emerald-600' },
]);

const links = [
  { label: '使用教程', desc: '第一次使用先看这里', icon: 'lucide:book-open-text', path: '/shop/tutorial' },
  { label: '添加商品', desc: '管理商品与图片', icon: 'lucide:package-plus', path: '/shop/products' },
  { label: '消息推送', desc: '配置订单通知与 ClawBot', icon: 'lucide:bell-ring', path: '/shop/push' },
  { label: '收款配置', desc: '设置收款码与备注码', icon: 'lucide:wallet', path: '/shop/pay' },
  { label: '版权配置', desc: '修改 Logo 与网站图标', icon: 'lucide:image', path: '/shop/branding' },
  { label: '协议与隐私', desc: '隐私政策、用户协议与页脚展示', icon: 'lucide:shield-check', path: '/shop/legal' },
  { label: '备份迁移', desc: '备份或导入完整数据', icon: 'lucide:database-backup', path: '/shop/backup' },
];

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">仪表盘</div>
        <div class="mt-1 text-sm text-muted-foreground">商城经营概览与常用入口</div>
      </div>
      <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="load"><IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />刷新</button>
    </div>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-6">
      <div v-for="c in cards" :key="c.label" class="rounded-xl border border-border bg-card p-4 shadow-sm">
        <div class="flex items-center gap-1.5 text-xs text-muted-foreground"><IconifyIcon class="size-3.5" :icon="c.icon" />{{ c.label }}</div>
        <div class="mt-2 text-2xl font-semibold" :class="c.color">{{ c.value }}</div>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
      <div class="rounded-xl border border-border bg-card p-5 shadow-sm xl:col-span-2">
        <div class="mb-3 flex items-center justify-between"><div class="font-semibold">最近订单</div><button class="text-xs text-primary hover:underline" type="button" @click="router.push('/shop/orders')">查看全部 →</button></div>
        <div class="overflow-x-auto">
          <table class="w-full min-w-[560px] text-sm">
            <thead><tr class="border-b border-border text-left text-xs text-muted-foreground"><th class="py-2 font-medium">订单号</th><th class="py-2 font-medium">客户</th><th class="py-2 font-medium">金额</th><th class="py-2 font-medium">状态</th><th class="py-2 font-medium">时间</th></tr></thead>
            <tbody>
              <tr v-for="o in recent" :key="String(o.order_no || '')" class="border-b border-border/60 last:border-0"><td class="py-3 font-mono text-xs">{{ o.order_no }}</td><td class="py-3">{{ o.customer_name || '匿名' }}</td><td class="py-3 text-primary">￥{{ money(o.amount) }}</td><td class="py-3 text-xs">{{ o.status_label || o.status || '-' }}</td><td class="py-3 text-xs text-muted-foreground">{{ o.created_at || '-' }}</td></tr>
              <tr v-if="!recent.length"><td class="py-10 text-center text-sm text-muted-foreground" colspan="5">{{ loading ? '加载中...' : '暂无订单' }}</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="space-y-5">
        <div class="grid grid-cols-2 gap-3">
          <button class="rounded-xl border border-border bg-card p-4 text-left shadow-sm transition hover:border-primary/50" type="button" @click="router.push('/shop/orders')"><div class="text-xs text-muted-foreground">累计收入</div><div class="mt-1 text-xl font-semibold text-primary">￥{{ money(stats.income) }}</div></button>
          <button class="rounded-xl border border-border bg-card p-4 text-left shadow-sm transition hover:border-primary/50" type="button" @click="router.push('/shop/products')"><div class="text-xs text-muted-foreground">商品 / 分类</div><div class="mt-1 text-xl font-semibold">{{ products.length }} / {{ categories.length }}</div></button>
        </div>
        <div class="rounded-xl border border-border bg-card p-5 shadow-sm">
          <div class="mb-3 font-semibold">常用入口</div>
          <div class="grid grid-cols-2 gap-2">
            <button v-for="l in links" :key="l.path" class="rounded-lg border border-border bg-background p-3 text-left transition hover:border-primary/50" type="button" @click="router.push(l.path)">
              <div class="flex items-center gap-1.5 text-sm font-medium"><IconifyIcon class="size-4 text-primary" :icon="l.icon" />{{ l.label }}</div>
              <div class="mt-1 text-[11px] text-muted-foreground">{{ l.desc }}</div>
            </button>
          </div>
        </div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-5 text-sm leading-7 text-muted-foreground shadow-sm">
      <div class="mb-1 flex items-center gap-2 font-semibold text-foreground"><IconifyIcon class="size-4 text-primary" icon="lucide:info" />新用户提示</div>
      第一次使用请先打开「使用教程」；配置完商品、收款码和通知后，可用前台下一笔测试订单检查整个流程。当前分类：<span v-for="(v, k) in categoryMap" :key="String(k)" class="mr-2">{{ v }}</span>
    </div>
  </div>
</template>
