<script lang="ts" setup>
import { onMounted, ref } from 'vue';
import { refreshWithToast } from '#/utils/refreshFeedback';

import { IconifyIcon } from '@vben/icons';

import { message, Modal } from 'ant-design-vue';

import {
  getShopPushApi,
  getShopPushLogsApi,
  saveShopPushApi,
  shopPushLogClearApi,
  shopPushProcessApi,
  shopPushTestApi,
} from '#/api';
import AdminSelect from '#/components/AdminSelect.vue';
import ClawbotView from './clawbot.vue';
import { stableSnapshot, useUnsavedGuard } from '#/utils/unsavedGuard';

defineOptions({ name: 'ShopPush' });

const activeTab = ref<'records' | 'clawbot' | 'gotify' | 'ntfy' | 'email' | 'webhook'>('records');
function setTab(k: string) { activeTab.value = k as typeof activeTab.value; }

const mailSecureOptions = [
  { label: 'SSL', value: 'ssl' },
  { label: 'TLS', value: 'tls' },
  { label: '不加密', value: 'none' },
];
const webhookMethodOptions = [
  { label: 'POST', value: 'POST' },
  { label: 'GET', value: 'GET' },
];

const loading = ref(false);
const loaded = ref(false);
const saving = ref(false);
const push = ref<Record<string, any>>({
  enable: false,
  on_events: [],
  title: '',
  template: '',
});
const channels = ref<Record<string, any>>({
  gotify: {},
  ntfy: {},
  email: {},
  webhook: {},
});
const logs = ref<Record<string, any>[]>([]);
const queue = ref<Record<string, any>>({});
const logCount = ref(0);
const logLoading = ref(false);
const logPage = ref(1);
const logPages = ref(0);
const logTotal = ref(0);
const logPer = 20;
const logKeyword = ref('');
const logResult = ref('');
const logChannel = ref('');
const logDays = ref(30);
const clearingLogs = ref(false);
const logResultOptions = [
  { label: '全部结果', value: '' },
  { label: '仅成功', value: 'success' },
  { label: '仅失败', value: 'fail' },
];
const logChannelOptions = [
  { label: '全部通道', value: '' },
  { label: 'Gotify', value: 'gotify' },
  { label: 'ntfy', value: 'ntfy' },
  { label: '邮件', value: 'email' },
  { label: 'Webhook', value: 'webhook' },
  { label: '微信 ClawBot', value: 'wechat_clawbot' },
];
const clearDaysOptions = [
  { label: '清理 30 天前', value: 30 },
  { label: '清理 7 天前', value: 7 },
  { label: '清理 1 天前', value: 1 },
  { label: '全部清空', value: 0 },
];

const channelOrder = ['gotify', 'ntfy', 'email', 'webhook'];

function normalizeChannels(list: any[]) {
  const map: Record<string, any> = {
    gotify: { enable: false, server: '', token: '', priority: 5, title: '新订单通知', template: '' },
    ntfy: { enable: false, server: '', topic: '', token: '', priority: 'high', tags: '', title: '新订单通知', template: '' },
    email: { enable: false, host: '', port: 465, secure: 'ssl', user: '', pass: '', from: '', to: '', from_name: '', title: '新订单通知', template: '' },
    webhook: { enable: false, url: '', method: 'POST', content_type: 'application/json', headers: '', body_template: '', title: '新订单通知', template: '' },
  };
  for (const ch of Array.isArray(list) ? list : []) {
    const key = String(ch?.key || ch?.type || '');
    if (!key || !map[key]) continue;
    map[key] = { ...map[key], ...ch, enable: Number(ch?.enable ?? 0) === 1 || ch?.enable === true };
    if (!String(map[key].template || '').trim() && push.value.template) map[key].template = String(push.value.template);
  }
  channels.value = {
    gotify: { ...map.gotify },
    ntfy: { ...map.ntfy },
    email: { ...map.email },
    webhook: { ...map.webhook },
  };
}

async function loadConfig() {
  loading.value = true;
  loaded.value = false;
  try {
    const res = await getShopPushApi();
    const p = res.push || {};
    push.value = {
      enable: Number(p.enable ?? 0) === 1,
      on_events: Array.isArray(p.on_events) ? p.on_events : [],
      title: String(p.title ?? ''),
      template: String(p.template ?? ''),
    };
    normalizeChannels(p.channels || []);
    queue.value = res.queue || {};
    logCount.value = Number(res.log_count || 0);
    markClean();
    loaded.value = true;
    return true;
  } catch {
    message.error('推送配置加载失败');
    return false;
  } finally {
    loading.value = false;
  }
}

async function loadLogs() {
  logLoading.value = true;
  try {
    const res = await getShopPushLogsApi({
      page: logPage.value,
      per: logPer,
      q: logKeyword.value.trim(),
      result: logResult.value,
      channel: logChannel.value,
    });
    logs.value = Array.isArray(res?.rows) ? res.rows : [];
    logTotal.value = Number(res?.total || 0);
    logPage.value = Number(res?.page || 1);
    logPages.value = Number(res?.pages || 0);
    logCount.value = Number(res?.log_count ?? res?.total ?? 0);
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    logLoading.value = false;
  }
}

async function load() {
  const [configOk, logsOk] = await Promise.all([loadConfig(), loadLogs()]);
  return !!configOk && !!logsOk;
}

function searchLogs() {
  logPage.value = 1;
  loadLogs();
}

function changeLogPage(next: number) {
  if (next < 1 || (logPages.value > 0 && next > logPages.value)) return;
  logPage.value = next;
  loadLogs();
}

function channelPayload(key: string) {
  const ch = channels.value[key] || {};
  const base = { key, type: key, enable: !!ch.enable };
  if (key === 'gotify') {
    return { ...ch, ...base, name: 'Gotify（自建，安卓 App，推荐）' };
  }
  if (key === 'ntfy') {
    return { ...ch, ...base, name: 'ntfy 推送（自建，安卓 App）' };
  }
  if (key === 'email') {
    return { ...ch, ...base, name: '邮件推送（SMTP）' };
  }
  return { ...ch, ...base, name: '通用 Webhook（企业微信/钉钉/飞书/Bark/Gotify/PushMe）' };
}

async function save(): Promise<boolean> {
  if (!loaded.value) {
    message.warning('配置尚未加载成功，请先刷新重试');
    return false;
  }
  saving.value = true;
  try {
    const res = await saveShopPushApi({
      push: {
        enable: push.value.enable,
        on_events: push.value.on_events || [],
        title: push.value.title,
        template: push.value.template,
        channels: channelOrder.map((key) => channelPayload(key)),
      },
    });
    const p = res || {};
    push.value = {
      enable: Number(p.enable ?? 0) === 1,
      on_events: Array.isArray(p.on_events) ? p.on_events : [],
      title: String(p.title ?? ''),
      template: String(p.template ?? ''),
    };
    normalizeChannels(p.channels || []);
    markClean();
    message.success('推送设置已保存');
    return true;
  } catch {
    // 统一错误提示
    return false;
  } finally {
    saving.value = false;
  }
}

const { markClean } = useUnsavedGuard({
  reload: load,
  save,
  snapshot: () =>
    stableSnapshot({
      channels: channels.value,
      push: push.value,
    }),
});

function toggleEvent(ev: string, checked: boolean) {
  const list = Array.isArray(push.value.on_events) ? [...push.value.on_events] : [];
  if (checked) {
    if (!list.includes(ev)) list.push(ev);
  } else {
    const idx = list.indexOf(ev);
    if (idx >= 0) list.splice(idx, 1);
  }
  push.value.on_events = list;
}

async function testChannel(key: string) {
  // 测试接口从服务端已保存配置读取目标/密钥，先保存再测，避免测到旧配置。
  if (!(await save())) return;
  try {
    const res = await shopPushTestApi(key);
    message.success(res.message || '测试推送已发送');
  } catch {
    // 统一错误提示
  }
}

async function processQueue() {
  try {
    const res = await shopPushProcessApi();
    message.success(`已处理重试队列，成功发送 ${res.sent ?? 0} 条`);
    try {
      const cfgRes = await getShopPushApi();
      queue.value = cfgRes.queue || {};
    } catch {
      // 忽略队列统计刷新失败
    }
    await loadLogs();
  } catch {
    // 统一错误提示
  }
}

function clearLogs() {
  const days = Number(logDays.value || 0);
  const text = days <= 0 ? '清空全部推送记录' : `清理 ${days} 天前的推送记录`;
  Modal.confirm({
    title: '清理推送日志',
    content: `确定${text}吗？清理后无法恢复。`,
    okText: '清理',
    okType: 'danger',
    cancelText: '取消',
    async onOk() {
      clearingLogs.value = true;
      try {
        const res = await shopPushLogClearApi(days);
        message.success(res?.message || `已清理 ${res?.cleared ?? 0} 条推送记录`);
        logPage.value = 1;
        await loadLogs();
      } catch {
        // 统一错误提示
      } finally {
        clearingLogs.value = false;
      }
    },
  });
}

onMounted(load);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="flex flex-wrap items-center gap-1 border-b border-border">
      <button v-for="tab in [{ k: 'records', t: '消息推送记录' }, { k: 'clawbot', t: '微信 ClawBot' }, { k: 'gotify', t: 'Gotify' }, { k: 'ntfy', t: 'ntfy' }, { k: 'email', t: '邮箱 SMTP' }, { k: 'webhook', t: '通用 Webhook' }]" :key="tab.k" class="border-b-2 px-3 py-2 text-sm font-medium transition" :class="activeTab === tab.k ? 'border-primary text-primary' : 'border-transparent text-muted-foreground hover:text-foreground'" type="button" @click="setTab(tab.k)">{{ tab.t }}</button>
    </div>
    <div v-if="activeTab !== 'clawbot'" class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <div class="text-lg font-semibold">消息推送</div>
        <div class="mt-1 text-sm text-muted-foreground">新订单通知的推送通道与模板</div>
      </div>
      <div class="flex items-center gap-2">
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="refreshWithToast(() => load(), '刷新成功')">
          <IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />
          刷新
        </button>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" :disabled="saving || loading || !loaded" type="button" @click="save">
          <IconifyIcon class="size-4" icon="lucide:save" />
          保存推送设置
        </button>
      </div>
    </div>

    <div v-if="['gotify', 'ntfy', 'email', 'webhook'].includes(activeTab)" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:file-pen-line" />消息模板</div>
      <div>
        <label class="mb-1.5 block text-sm font-medium">消息正文模板</label>
        <textarea v-model="channels[activeTab].template" class="min-h-[150px] w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-xs outline-none focus:border-primary" placeholder="在此填写该通道的消息格式"></textarea>
        <div class="mt-1 text-xs leading-6 text-muted-foreground">可用变量：{site} {event_label} {order_no} {pay_code} {items} {amount} {name} {wechat} {phone} {mode} {book_time} {remark} {status} {created_at}。换行会原样发送到该通道。</div>
      </div>
    </div>
    <div v-if="false" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center gap-6">
        <label class="inline-flex items-center gap-2 text-sm font-medium">
          <input v-model="push.enable" class="size-4 accent-primary" type="checkbox" />
          启用消息推送
        </label>
        <div class="flex flex-wrap items-center gap-4 text-sm">
          <span class="text-muted-foreground">触发事件：</span>
          <label class="inline-flex items-center gap-1.5">
            <input class="size-4 accent-primary" type="checkbox" :checked="(push.on_events || []).includes('created')" @change="toggleEvent('created', ($event.target as HTMLInputElement).checked)" />
            客户新下单
          </label>
          <label class="inline-flex items-center gap-1.5">
            <input class="size-4 accent-primary" type="checkbox" :checked="(push.on_events || []).includes('paid')" @change="toggleEvent('paid', ($event.target as HTMLInputElement).checked)" />
            客户已标记付款
          </label>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4">
        <div>
          <label class="mb-1.5 block text-sm font-medium">通知标题模板</label>
          <input v-model="push.title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">通知正文模板</label>
          <textarea v-model="push.template" class="min-h-[150px] w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-xs outline-none focus:border-primary"></textarea>
          <div class="mt-1 text-xs text-muted-foreground">
            可用变量：{site} {event_label} {order_no} {pay_code} {items} {amount} {name} {wechat} {phone} {mode} {book_time} {remark} {status} {created_at}
          </div>
        </div>
      </div>
    </div>

    <!-- Gotify -->
    <div v-if="activeTab === 'gotify'" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:bell" />
          Gotify（自建，安卓 App，推荐）
        </div>
        <div class="flex items-center gap-3">
          <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="channels.gotify.enable" class="size-4 accent-primary" type="checkbox" />
            启用
          </label>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs" type="button" @click="testChannel('gotify')">测试推送</button>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium">服务地址</label>
          <input v-model="channels.gotify.server" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="https://gotify.example.com" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">应用 Token</label>
          <input v-model="channels.gotify.token" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">默认标题</label>
          <input v-model="channels.gotify.title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">优先级（0-10）</label>
          <input v-model="channels.gotify.priority" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" min="0" max="10" />
        </div>
      </div>
    </div>

    <!-- ntfy -->
    <div v-if="activeTab === 'ntfy'" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:message-square" />
          ntfy 推送（自建，安卓 App）
        </div>
        <div class="flex items-center gap-3">
          <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="channels.ntfy.enable" class="size-4 accent-primary" type="checkbox" />
            启用
          </label>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs" type="button" @click="testChannel('ntfy')">测试推送</button>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium">服务地址</label>
          <input v-model="channels.ntfy.server" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="https://ntfy.sh" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Topic</label>
          <input v-model="channels.ntfy.topic" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Token（可选）</label>
          <input v-model="channels.ntfy.token" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">优先级</label>
          <input v-model="channels.ntfy.priority" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Tags</label>
          <input v-model="channels.ntfy.tags" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">默认标题</label>
          <input v-model="channels.ntfy.title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
      </div>
    </div>

    <!-- 邮件 -->
    <div v-if="activeTab === 'email'" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:mail" />
          邮件推送（SMTP）
        </div>
        <div class="flex items-center gap-3">
          <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="channels.email.enable" class="size-4 accent-primary" type="checkbox" />
            启用
          </label>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs" type="button" @click="testChannel('email')">测试推送</button>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div>
          <label class="mb-1.5 block text-sm font-medium">SMTP 服务器</label>
          <input v-model="channels.email.host" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div class="grid grid-cols-2 gap-4">
          <div>
            <label class="mb-1.5 block text-sm font-medium">端口</label>
            <input v-model="channels.email.port" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" type="number" />
          </div>
          <div>
            <label class="mb-1.5 block text-sm font-medium">加密方式</label>
            <AdminSelect v-model="channels.email.secure" :options="mailSecureOptions" />
          </div>
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">账号</label>
          <input v-model="channels.email.user" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">密码 / 授权码</label>
          <input v-model="channels.email.pass" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">发件人地址</label>
          <input v-model="channels.email.from" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">收件人地址</label>
          <input v-model="channels.email.to" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">发件人名称</label>
          <input v-model="channels.email.from_name" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
      </div>
    </div>

    <!-- Webhook -->
    <div v-if="activeTab === 'webhook'" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex items-center justify-between">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:webhook" />
          通用 Webhook
        </div>
        <div class="flex items-center gap-3">
          <label class="inline-flex items-center gap-2 text-sm">
            <input v-model="channels.webhook.enable" class="size-4 accent-primary" type="checkbox" />
            启用
          </label>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs" type="button" @click="testChannel('webhook')">测试推送</button>
        </div>
      </div>
      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <div class="lg:col-span-2">
          <label class="mb-1.5 block text-sm font-medium">Webhook 地址</label>
          <input v-model="channels.webhook.url" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">请求方法</label>
          <AdminSelect v-model="channels.webhook.method" :options="webhookMethodOptions" />
        </div>
        <div>
          <label class="mb-1.5 block text-sm font-medium">Content-Type</label>
          <input v-model="channels.webhook.content_type" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" />
        </div>
        <div class="lg:col-span-2">
          <label class="mb-1.5 block text-sm font-medium">自定义请求头（每行 Key: Value）</label>
          <textarea v-model="channels.webhook.headers" class="min-h-[70px] w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-xs outline-none focus:border-primary"></textarea>
        </div>
        <div class="lg:col-span-2">
          <label class="mb-1.5 block text-sm font-medium">请求体模板</label>
          <textarea v-model="channels.webhook.body_template" class="min-h-[90px] w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-xs outline-none focus:border-primary"></textarea>
        </div>
      </div>
    </div>

    <!-- 日志 -->
    <div v-if="activeTab === 'records'" class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2 text-base font-semibold">
          <IconifyIcon class="size-5 text-primary" icon="lucide:scroll-text" />
          推送记录（共 {{ logTotal || logCount }} 条）
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <span class="text-xs text-muted-foreground">队列：等待 {{ queue.pending ?? 0 }} / 失败 {{ queue.failed ?? 0 }}</span>
          <button class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs" type="button" @click="processQueue">处理重试队列</button>
          <AdminSelect v-model="logDays" :options="clearDaysOptions" />
          <button
            class="inline-flex h-8 items-center rounded-md border border-destructive/30 bg-background px-3 text-xs text-destructive disabled:opacity-60"
            :disabled="clearingLogs"
            type="button"
            @click="clearLogs"
          >清理日志</button>
        </div>
      </div>
      <div class="mb-4 flex flex-wrap items-center gap-2">
        <AdminSelect
          v-model="logChannel"
          :options="logChannelOptions"
          @update:model-value="searchLogs"
        />
        <AdminSelect
          v-model="logResult"
          :options="logResultOptions"
          @update:model-value="searchLogs"
        />
        <input
          v-model="logKeyword"
          class="h-9 w-60 rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary"
          placeholder="搜索订单号 / 事件 / 通道 / 响应"
          @keydown.enter="searchLogs"
        />
        <button
          class="inline-flex h-9 items-center rounded-md bg-primary px-4 text-sm text-primary-foreground"
          type="button"
          @click="searchLogs"
        >搜索</button>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full min-w-[880px] table-fixed border-collapse text-xs">
          <thead>
            <tr class="border-b border-border bg-muted/50 text-left text-muted-foreground">
              <th class="w-40 px-3 py-2 font-medium">时间</th>
              <th class="w-40 px-3 py-2 font-medium">订单号</th>
              <th class="w-24 px-3 py-2 font-medium">事件</th>
              <th class="w-24 px-3 py-2 font-medium">通道</th>
              <th class="w-32 px-3 py-2 font-medium">结果</th>
              <th class="px-3 py-2 font-medium">响应</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="logs.length === 0">
              <td class="px-3 py-8 text-center text-muted-foreground" colspan="6">
                {{ logLoading ? '加载中...' : '暂无推送记录' }}
              </td>
            </tr>
            <tr v-for="(log, index) in logs" :key="index" class="border-b border-border/70 last:border-b-0">
              <td class="px-3 py-2 text-muted-foreground">
                <div class="truncate" :title="String(log.created_at || log.at || '')">{{ log.created_at || log.at || '-' }}</div>
              </td>
              <td class="px-3 py-2">
                <div class="truncate" :title="String(log.order_no || '')">{{ log.order_no || '-' }}</div>
              </td>
              <td class="px-3 py-2">
                <div class="truncate">{{ log.event || '-' }}</div>
              </td>
              <td class="px-3 py-2">
                <div class="truncate">{{ log.channel || '-' }}</div>
              </td>
              <td class="px-3 py-2">
                <span class="rounded px-1.5 py-0.5" :class="Number(log.success) === 1 ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-700'">
                  {{ Number(log.success) === 1 ? '成功' : '失败' }} {{ log.http_code ?? '' }}
                </span>
              </td>
              <td class="px-3 py-2 text-muted-foreground">
                <div class="truncate" :title="String(log.response || '')">{{ log.response || '-' }}</div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div class="mt-4 flex items-center justify-between text-sm text-muted-foreground">
        <div>共 {{ logTotal }} 条 · 第 {{ logPage }} / {{ Math.max(logPages, 1) }} 页</div>
        <div class="flex gap-2">
          <button
            class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50"
            :disabled="logPage <= 1 || logLoading"
            type="button"
            @click="changeLogPage(logPage - 1)"
          >上一页</button>
          <button
            class="inline-flex h-8 items-center rounded-md border border-border bg-background px-3 text-xs disabled:opacity-50"
            :disabled="logPage >= logPages || logLoading"
            type="button"
            @click="changeLogPage(logPage + 1)"
          >下一页</button>
        </div>
      </div>
    </div>
    <ClawbotView v-if="activeTab === 'clawbot'" />
  </div>
</template>
