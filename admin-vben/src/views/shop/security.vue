<script lang="ts" setup>
import { computed, onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import { getShopSecurityApi, shopSecurityActionApi } from '#/api';

defineOptions({ name: 'ShopSecurity' });

const loading = ref(false);
const acting = ref(false);
const stats = ref<Record<string, any>>({});
const limits = ref<Record<string, any>[]>([]);
const pending = ref<Record<string, any>[]>([]);
const expiredCount = ref(0);
const ipGeoEnabled = ref(false);
const geoSaving = ref(false);

const limitKeyword = ref('');
const limitPage = ref(1);
const limitPer = 10;
const pendingKeyword = ref('');
const pendingPage = ref(1);
const pendingPer = 10;

const filteredLimits = computed(() => {
  const kw = limitKeyword.value.trim().toLowerCase();
  if (!kw) return limits.value;
  return limits.value.filter((it) =>
    [it.ip, it.bucket, it.file].some((v) => String(v || '').toLowerCase().includes(kw)),
  );
});
const limitPages = computed(() => Math.max(1, Math.ceil(filteredLimits.value.length / limitPer)));
const limitPageSafe = computed(() => Math.min(Math.max(1, limitPage.value), limitPages.value));
const pagedLimits = computed(() => {
  const start = (limitPageSafe.value - 1) * limitPer;
  return filteredLimits.value.slice(start, start + limitPer);
});

const filteredPending = computed(() => {
  const kw = pendingKeyword.value.trim().toLowerCase();
  if (!kw) return pending.value;
  return pending.value.filter((it) =>
    [it.ip, it.first_at].some((v) => String(v || '').toLowerCase().includes(kw)),
  );
});
const pendingPages = computed(() => Math.max(1, Math.ceil(filteredPending.value.length / pendingPer)));
const pendingPageSafe = computed(() => Math.min(Math.max(1, pendingPage.value), pendingPages.value));
const pagedPending = computed(() => {
  const start = (pendingPageSafe.value - 1) * pendingPer;
  return filteredPending.value.slice(start, start + pendingPer);
});

function changeLimitPage(next: number) {
  limitPage.value = Math.min(Math.max(1, next), limitPages.value);
}
function changePendingPage(next: number) {
  pendingPage.value = Math.min(Math.max(1, next), pendingPages.value);
}

async function load() {
  loading.value = true;
  try {
    const res = await getShopSecurityApi();
    stats.value = res.stats || {};
    limits.value = Array.isArray(res.limits) ? res.limits : [];
    pending.value = Array.isArray(res.pending) ? res.pending : [];
    expiredCount.value = Number(res.expiredCount || 0);
    ipGeoEnabled.value = Boolean(res.ipGeoEnabled);
    return true;
  } catch {
    message.error('风控数据加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

async function saveIpGeo(enable: boolean) {
  geoSaving.value = true;
  try {
    const res = await shopSecurityActionApi({ action: 'set_ip_geo', enable });
    ipGeoEnabled.value = Boolean(res.enabled);
    message.success(res.message || '设置已保存');
  } catch {
    // 统一错误提示
  } finally {
    geoSaving.value = false;
  }
}

function changeIpGeo() {
  if (!ipGeoEnabled.value) {
    Modal.confirm({
      title: '开启在线 IP 归属地查询？',
      content:
        '开启后，管理员在旧后台查看订单详情时，会把客户 IP 地址发送给 ipchk.cn、ip2location 等第三方归属地服务。请先确认隐私政策已告知接收方，并仅在确有必要时使用。',
      okText: '开启',
      cancelText: '取消',
      onOk: () => saveIpGeo(true),
    });
  } else {
    saveIpGeo(false);
  }
}

async function runAction(payload: Record<string, any>, confirmText?: string) {
  const exec = async () => {
    acting.value = true;
    try {
      const res = await shopSecurityActionApi(payload);
      message.success(res.message || '操作成功');
      await load();
    } catch {
      // 统一错误提示
    } finally {
      acting.value = false;
    }
  };
  if (confirmText) {
    Modal.confirm({ title: '确认操作', content: confirmText, okText: '确定', cancelText: '取消', onOk: exec });
  } else {
    await exec();
  }
}

async function purgeExpired() {
  Modal.confirm({
    title: '彻底清理已失效订单',
    content: '确定彻底删除所有已失效订单吗？该操作不可恢复。',
    okText: '清理',
    okType: 'danger',
    cancelText: '取消',
    onOk: () => runAction({ action: 'purge_expired', days: 0 }),
  });
}

function releaseLimit(file: string) {
  runAction({ action: 'release_limit', file });
}

function releaseIp(ip: string) {
  runAction({ action: 'release_ip', ip });
}

function deletePendingIp(ip: string) {
  Modal.confirm({
    title: '删除未付款订单',
    content: `确定删除 IP ${ip} 的全部未付款订单吗？`,
    okText: '删除',
    okType: 'danger',
    cancelText: '取消',
    onOk: () => runAction({ action: 'delete_pending_ip', ip }),
  });
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">限流记录</div>
        <div class="mt-1 text-sm text-muted-foreground">查看限流记录、清理超时订单与异常订单</div>
      </div>
      <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="loading || acting" type="button" @click="refreshWithToast(() => load(), '刷新成功')">
        <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
        刷新
      </button>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">待人工核查</div>
        <div class="mt-1 text-xl font-semibold text-amber-600">{{ stats.awaiting_verify ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">待付款</div>
        <div class="mt-1 text-xl font-semibold">{{ stats.pending_payment ?? 0 }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">已失效订单</div>
        <div class="mt-1 text-xl font-semibold">{{ expiredCount }}</div>
      </div>
      <div class="rounded-xl border border-border bg-card p-4">
        <div class="text-xs text-muted-foreground">生效中的限流记录</div>
        <div class="mt-1 text-xl font-semibold">{{ limits.length }}</div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="text-base font-semibold">在线 IP 归属地查询</div>
          <div class="mt-1 text-xs leading-6 text-muted-foreground">
            默认关闭，不会向第三方发送客户 IP。开启后，旧后台查看订单详情时会调用第三方归属地服务；新后台订单列表不会调用。此功能不是交易必需，请按隐私政策与最小必要原则决定是否启用。
          </div>
        </div>
        <button
          class="inline-flex h-9 items-center rounded-md border px-4 text-sm disabled:opacity-60"
          :class="ipGeoEnabled ? 'border-primary bg-primary text-primary-foreground' : 'border-border bg-background'"
          type="button"
          :disabled="acting || geoSaving"
          @click="changeIpGeo"
        >
          {{ ipGeoEnabled ? '已开启 · 点击关闭' : '已关闭 · 点击开启' }}
        </button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="text-base font-semibold">订单清理</div>
        <div class="flex flex-wrap gap-2">
          <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="acting" type="button" @click="runAction({ action: 'purge_pending' }, '确认按配置的超时时间处理未付款订单吗？')">
            处理超时未付款订单
          </button>
          <button class="inline-flex h-9 items-center rounded-md border border-destructive/30 bg-background px-4 text-sm text-destructive disabled:opacity-60" :disabled="acting" type="button" @click="purgeExpired">
            彻底清理已失效订单（{{ expiredCount }}）
          </button>
        </div>
      </div>
      <div class="text-xs text-muted-foreground">
        超时处理的规则由「收款与表单」里的「未付款订单自动失效分钟数」决定；「已失效」订单保留天数也由该页配置，这里的手动清理会立即彻底删除。
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="text-base font-semibold">
          当前限流记录
          <span class="ml-1 text-xs font-normal text-muted-foreground">共 {{ filteredLimits.length }} 条</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <input
            v-model="limitKeyword"
            class="h-9 w-52 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
            placeholder="搜索 IP / 限流用途"
            @input="changeLimitPage(1)"
          />
          <button class="inline-flex h-9 items-center rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" :disabled="acting || limits.length === 0" type="button" @click="runAction({ action: 'release_all' }, '确定清空全部限流记录吗？')">
            清空全部限流
          </button>
        </div>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[760px] border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-xs text-muted-foreground">
              <th class="px-3 py-2.5 font-medium">IP</th>
              <th class="px-3 py-2.5 font-medium">限流用途</th>
              <th class="px-3 py-2.5 font-medium">计数 / 上限</th>
              <th class="px-3 py-2.5 font-medium">已持续</th>
              <th class="px-3 py-2.5 font-medium">剩余解封</th>
              <th class="w-28 px-3 py-2.5 text-right font-medium">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="pagedLimits.length === 0">
              <td class="px-3 py-8 text-center text-muted-foreground" colspan="6">
                {{ limitKeyword.trim() ? '没有匹配的限流记录' : '暂无限流记录' }}
              </td>
            </tr>
            <tr v-for="(item, index) in pagedLimits" :key="index" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-2.5 font-mono text-xs">{{ item.ip }}</td>
              <td class="px-3 py-2.5 text-xs">{{ item.bucket }}</td>
              <td class="px-3 py-2.5 text-xs">{{ item.count }} / {{ item.limit }}</td>
              <td class="px-3 py-2.5 text-xs text-muted-foreground">{{ item.age }} 秒</td>
              <td class="px-3 py-2.5 text-xs text-muted-foreground">{{ item.left }} 秒</td>
              <td class="px-3 py-2.5 text-right">
                <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-2.5 text-xs" type="button" @click="releaseLimit(String(item.file))">解除</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex items-center justify-between text-sm text-muted-foreground">
        <div>共 {{ filteredLimits.length }} 条 · 第 {{ limitPageSafe }} / {{ limitPages }} 页</div>
        <div class="flex gap-2">
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="limitPageSafe <= 1" type="button" @click="changeLimitPage(limitPageSafe - 1)">上一页</button>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="limitPageSafe >= limitPages" type="button" @click="changeLimitPage(limitPageSafe + 1)">下一页</button>
        </div>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="text-base font-semibold">
          未付款订单按 IP 统计（24 小时）
          <span class="ml-1 text-xs font-normal text-muted-foreground">共 {{ filteredPending.length }} 条</span>
        </div>
        <input
          v-model="pendingKeyword"
          class="h-9 w-52 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
          placeholder="搜索 IP / 首单时间"
          @input="changePendingPage(1)"
        />
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[620px] border-collapse text-sm">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-xs text-muted-foreground">
              <th class="px-3 py-2.5 font-medium">IP</th>
              <th class="px-3 py-2.5 font-medium">未付款单数</th>
              <th class="px-3 py-2.5 font-medium">首单时间</th>
              <th class="w-56 px-3 py-2.5 text-right font-medium">操作</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="pagedPending.length === 0">
              <td class="px-3 py-8 text-center text-muted-foreground" colspan="4">
                {{ pendingKeyword.trim() ? '没有匹配的异常 IP' : '暂无异常 IP' }}
              </td>
            </tr>
            <tr v-for="(item, index) in pagedPending" :key="index" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-2.5 font-mono text-xs">{{ item.ip }}</td>
              <td class="px-3 py-2.5 font-medium">{{ item.c ?? item.count }}</td>
              <td class="px-3 py-2.5 text-xs text-muted-foreground">{{ item.first_at || '-' }}</td>
              <td class="px-3 py-2.5">
                <div class="flex justify-end gap-2">
                  <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-2.5 text-xs" type="button" @click="releaseIp(String(item.ip))">解除限流</button>
                  <button class="inline-flex h-8 items-center rounded-md border border-destructive/30 bg-background px-2.5 text-xs text-destructive" type="button" @click="deletePendingIp(String(item.ip))">删除未付款单</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex items-center justify-between text-sm text-muted-foreground">
        <div>共 {{ filteredPending.length }} 条 · 第 {{ pendingPageSafe }} / {{ pendingPages }} 页</div>
        <div class="flex gap-2">
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="pendingPageSafe <= 1" type="button" @click="changePendingPage(pendingPageSafe - 1)">上一页</button>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50" :disabled="pendingPageSafe >= pendingPages" type="button" @click="changePendingPage(pendingPageSafe + 1)">下一页</button>
        </div>
      </div>
    </div>
  </div>
</template>
