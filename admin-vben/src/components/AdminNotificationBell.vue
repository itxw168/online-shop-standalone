<script lang="ts" setup>
import { computed, nextTick, onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';

import { IconifyIcon } from '@vben/icons';
import { useAppConfig } from '@vben/hooks';

import { notification } from 'ant-design-vue';

import { getShopNotificationsApi } from '#/api';
import { refreshWithToast } from '#/utils/refreshFeedback';

defineOptions({ name: 'AdminNotificationBell' });

const { apiURL } = useAppConfig(import.meta.env, import.meta.env.PROD);
const router = useRouter();

const SEEN_KEY = 'vben_order_notify_seen';

const bellRef = ref<HTMLElement | null>(null);
const open = ref(false);
const loading = ref(false);
const orders = ref<Record<string, any>[]>([]);
const latestAt = ref('');
const pendingSubs = ref(0);
const seenAt = ref(localStorage.getItem(SEEN_KEY) || '');
const panelStyle = ref<Record<string, string>>({});

let pollTimer: ReturnType<typeof setInterval> | null = null;
let sse: EventSource | null = null;
let sseRetry: ReturnType<typeof setTimeout> | null = null;
let lastKnownLatest = '';

const unread = computed(() => {
  if (!seenAt.value) return 0;
  return orders.value.filter(
    (o) => String(o.created_at || '') > seenAt.value,
  ).length;
});

const unreadText = computed(() =>
  unread.value > 99 ? '99+' : String(unread.value),
);

const avatarThemes = [
  'linear-gradient(135deg, #6366f1, #8b5cf6)',
  'linear-gradient(135deg, #0ea5e9, #22d3ee)',
  'linear-gradient(135deg, #10b981, #34d399)',
  'linear-gradient(135deg, #f59e0b, #fb923c)',
  'linear-gradient(135deg, #ec4899, #f472b6)',
];

function avatarBg(index: number, status: string) {
  if (status === 'completed') return 'linear-gradient(135deg, #10b981, #34d399)';
  if (status === 'awaiting_verify') return 'linear-gradient(135deg, #0ea5e9, #22d3ee)';
  if (status === 'pending_payment') return 'linear-gradient(135deg, #f59e0b, #fb923c)';
  return avatarThemes[index % avatarThemes.length];
}

function markSeen() {
  if (!latestAt.value) return;
  seenAt.value = latestAt.value;
  localStorage.setItem(SEEN_KEY, latestAt.value);
}

function markSeenUpTo(time: string) {
  if (!time) return;
  if (!seenAt.value || time > seenAt.value) {
    seenAt.value = time;
    localStorage.setItem(SEEN_KEY, time);
  }
}

function updateOrders(data: any) {
  const nextLatest = String(data?.latest_order_at || '');
  const prevLatest = lastKnownLatest;
  orders.value = Array.isArray(data?.recent_orders) ? data.recent_orders : [];
  pendingSubs.value = Number(data?.pending_submissions || 0);
  latestAt.value = nextLatest;
  if (!seenAt.value) {
    seenAt.value = nextLatest;
    localStorage.setItem(SEEN_KEY, nextLatest);
  }
  if (prevLatest && nextLatest && nextLatest !== prevLatest) {
    const newest = orders.value.find(
      (o) => String(o.created_at || '') === nextLatest,
    );
    notification.info({
      duration: 4,
      message: '收到新订单',
      description: newest
        ? `${newest.customer || '客户'} · ¥${Number(newest.amount || 0).toFixed(2)} · ${newest.status_label || ''}`
        : '有新的订单，请及时处理',
    });
  }
  lastKnownLatest = nextLatest;
}

async function load(silent = false) {
  if (!silent) loading.value = true;
  try {
    const data = await getShopNotificationsApi();
    updateOrders(data);
    return true;
  } catch {
    // 静默失败，不打断用户操作
    return false;
  } finally {
    if (!silent) loading.value = false;
  }
}

function updatePosition() {
  const el = bellRef.value;
  if (!el) return;
  const rect = el.getBoundingClientRect();
  const width = Math.min(380, Math.max(280, window.innerWidth - 16));
  let left = rect.right - width;
  left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
  const top = Math.max(8, Math.round(rect.bottom + 8));
  panelStyle.value = {
    left: `${Math.round(left)}px`,
    position: 'fixed',
    top: `${top}px`,
    width: `${Math.round(width)}px`,
    zIndex: '2147480000',
  };
}

function togglePanel() {
  open.value = !open.value;
  if (open.value) {
    updatePosition();
    load(true);
    nextTick(updatePosition);
  }
}

function closePanel() {
  open.value = false;
}

function go(path: string) {
  open.value = false;
  router.push(path);
}

function openOrder(order: Record<string, any>) {
  markSeenUpTo(String(order.created_at || ''));
  go('/shop/orders');
}

function formatAmount(v: any) {
  return `¥${Number(v || 0).toFixed(2)}`;
}

function startSSE() {
  if (typeof EventSource === 'undefined' || sse) return;
  try {
    const url = `${apiURL}shop/stream`;
    sse = new EventSource(url, { withCredentials: true });
    sse.onmessage = (event) => {
      try {
        const data = JSON.parse(event.data || '{}');
        if (data?.latest_order_at && data.latest_order_at !== lastKnownLatest) {
          load(true);
        }
      } catch {
        // ignore ping / bad payload
      }
    };
    sse.onerror = () => {
      if (sse) {
        sse.close();
        sse = null;
      }
      if (sseRetry) clearTimeout(sseRetry);
      sseRetry = setTimeout(() => startSSE(), 15000);
    };
  } catch {
    // 不支持 SSE 时依赖轮询
  }
}

function stopSSE() {
  if (sseRetry) {
    clearTimeout(sseRetry);
    sseRetry = null;
  }
  if (sse) {
    sse.close();
    sse = null;
  }
}

function onDocClick(event: MouseEvent) {
  if (!open.value) return;
  const target = event.target as HTMLElement | null;
  if (target && !target.closest('[data-admin-notify]')) {
    closePanel();
  }
}

function onResize() {
  if (open.value) updatePosition();
}

onMounted(() => {
  load(true);
  pollTimer = setInterval(() => load(true), 30_000);
  // 当前独立版使用轮询；SSE 端点未启用，避免无效连接
  document.addEventListener('click', onDocClick);
  window.addEventListener('resize', onResize);
});

onBeforeUnmount(() => {
  if (pollTimer) clearInterval(pollTimer);
  document.removeEventListener('click', onDocClick);
  window.removeEventListener('resize', onResize);
});
</script>

<template>
  <div ref="bellRef" class="relative" data-admin-notify>
    <button
      class="relative mr-1 inline-flex size-9 items-center justify-center rounded-md text-foreground transition hover:bg-accent"
      title="订单消息通知"
      type="button"
      @click.stop="togglePanel"
    >
      <IconifyIcon class="size-4" icon="lucide:bell" />
      <span
        v-if="unread > 0"
        class="absolute -top-0.5 -right-0.5 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-red-500 px-1 text-[10px] font-medium leading-none text-white"
      >
        {{ unreadText }}
      </span>
    </button>

    <Teleport to="body">
      <div
        v-if="open"
        data-admin-notify
        class="overflow-hidden rounded-xl border border-border bg-card shadow-2xl"
        :style="panelStyle"
      >
        <div class="flex items-center justify-between border-b border-border px-4 py-3">
          <div class="flex items-center gap-2 text-sm font-semibold text-foreground">
            <IconifyIcon class="size-4 text-primary" icon="lucide:bell-ring" />
            通知
            <span
              v-if="unread > 0"
              class="rounded-full bg-red-50 px-1.5 py-0.5 text-[10px] font-medium text-red-600 dark:bg-red-500/15 dark:text-red-300"
            >{{ unread }} 条未读</span>
          </div>
          <div class="flex items-center gap-1">
            <button
              class="inline-flex size-7 items-center justify-center rounded-md text-muted-foreground transition hover:bg-accent hover:text-foreground"
              title="刷新消息"
              type="button"
              @click="refreshWithToast(() => load(), '消息已刷新')"
            >
              <IconifyIcon class="size-3.5" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
            </button>
            <button
              class="inline-flex h-7 items-center gap-1 rounded-md px-2 text-xs text-muted-foreground transition hover:bg-accent hover:text-foreground disabled:opacity-50"
              :disabled="unread === 0 && pendingSubs === 0"
              title="全部标为已读"
              type="button"
              @click="markSeen"
            >
              <IconifyIcon class="size-3.5" icon="lucide:check-check" />
              全部已读
            </button>
          </div>
        </div>

        <div class="max-h-[380px] overflow-y-auto">
          <div
            v-if="pendingSubs > 0"
            class="flex cursor-pointer items-center gap-2 border-b border-border/70 bg-amber-50/60 px-4 py-2.5 text-xs text-amber-700 transition hover:bg-amber-50 dark:bg-amber-500/10 dark:text-amber-300"
            @click="go('/shop/notifications')"
          >
            <IconifyIcon class="size-4 shrink-0" icon="lucide:inbox" />
            <span class="flex-1">有 {{ pendingSubs }} 条网友投递等待审核</span>
            <IconifyIcon class="size-3.5" icon="lucide:chevron-right" />
          </div>

          <div
            v-if="orders.length === 0 && pendingSubs === 0"
            class="px-4 py-12 text-center text-sm text-muted-foreground"
          >
            <IconifyIcon class="mx-auto mb-2 size-8 opacity-40" icon="lucide:bell-off" />
            {{ loading ? '加载中...' : '暂无消息' }}
          </div>

          <button
            v-for="(o, index) in orders"
            :key="String(o.order_no || '')"
            class="flex w-full items-start gap-3 border-b border-border/60 px-4 py-3 text-left transition last:border-b-0 hover:bg-accent/60"
            type="button"
            @click="openOrder(o)"
          >
            <div
              class="mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-full text-white shadow-sm"
              :style="{ background: avatarBg(index, String(o.status || '')) }"
            >
              <IconifyIcon class="size-4" icon="lucide:shopping-bag" />
            </div>
            <div class="min-w-0 flex-1">
              <div class="flex items-center gap-2">
                <div class="truncate text-sm font-semibold text-foreground">
                  收到新订单 · {{ o.customer || '匿名客户' }}
                </div>
                <span
                  v-if="String(o.created_at || '') > seenAt"
                  class="size-1.5 shrink-0 rounded-full bg-red-500"
                ></span>
              </div>
              <div class="mt-1 truncate text-xs text-muted-foreground">
                {{ o.order_no }} · {{ formatAmount(o.amount) }} · {{ o.status_label || '-' }}
              </div>
              <div class="mt-1.5 flex items-center justify-between gap-2">
                <span class="truncate text-[11px] text-muted-foreground">{{ o.created_at || '' }}</span>
                <span class="inline-flex shrink-0 items-center gap-1 text-[11px] text-primary">
                  查看订单
                  <IconifyIcon class="size-3" icon="lucide:chevron-right" />
                </span>
              </div>
            </div>
          </button>
        </div>

        <div class="flex items-center justify-between border-t border-border px-4 py-2.5">
          <button
            class="inline-flex h-8 items-center gap-1 rounded-md px-2 text-xs text-muted-foreground transition hover:bg-accent hover:text-foreground disabled:opacity-50"
            :disabled="unread === 0"
            type="button"
            @click="markSeen"
          >
            <IconifyIcon class="size-3.5" icon="lucide:trash-2" />
            清空未读
          </button>
          <button
            class="inline-flex h-8 items-center gap-1 rounded-md bg-primary px-3 text-xs font-medium text-primary-foreground transition hover:opacity-90"
            type="button"
            @click="go('/shop/notifications')"
          >
            查看所有消息
            <IconifyIcon class="size-3.5" icon="lucide:arrow-right" />
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>
