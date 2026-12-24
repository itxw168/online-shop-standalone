<script lang="ts" setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';

import { IconifyIcon } from '@vben/icons';
import QRCode from 'qrcode';

import { message } from 'ant-design-vue';

import {
  createShopClawbotQrApi,
  getShopClawbotApi,
  getShopClawbotStatusApi,
  saveShopClawbotApi,
  testShopClawbotApi,
} from '#/api';

defineOptions({ name: 'ShopClawbot' });

const loading = ref(false);
const loaded = ref(false);
const saving = ref(false);
const generating = ref(false);
const qrUrl = ref('');
const qrMessage = ref('');
const status = ref<Record<string, any>>({});
let timer: ReturnType<typeof setInterval> | undefined;

function stopPolling() {
  if (timer) {
    clearInterval(timer);
    timer = undefined;
  }
}

const defaultClawTemplate = `🛒 {event_label}
订单号：{order_no}
备注码：{pay_code}
商品：{items}
金额：￥{amount}
称呼：{name}
微信：{wechat}
电话：{phone}
类型：{mode}
预约：{book_time}
备注：{remark}
状态：{status}
时间：{created_at}`;

const form = ref({
  enable: 0,
  bridge_url: 'http://clawbot:3200',
  to: '',
  token: '',
  title: '新订单通知',
  include_title: 0,
  template: defaultClawTemplate,
});

function applyConfig(c: Record<string, any>) {
  form.value = {
    enable: Number(c?.enable || 0) ? 1 : 0,
    bridge_url: String(c?.bridge_url || 'http://clawbot:3200'),
    to: String(c?.to || ''),
    token: String(c?.token || ''),
    title: String(c?.title || '新订单通知'),
    include_title: Number(c?.include_title || 0) ? 1 : 0,
    template: String(c?.template || defaultClawTemplate),
  };
}

async function load() {
  loading.value = true;
  loaded.value = false;
  try {
    const res = await getShopClawbotApi();
    applyConfig(res?.config || {});
    status.value = res?.status || {};
    loaded.value = true;
  } catch {
    message.error('ClawBot 配置加载失败');
  } finally {
    loading.value = false;
  }
}

async function save(showMessage = true) {
  if (!loaded.value) {
    message.warning('配置尚未加载成功，请先重新加载');
    return false;
  }
  saving.value = true;
  try {
    const res = await saveShopClawbotApi({ ...form.value });
    applyConfig(res?.config || form.value);
    status.value = res?.status || status.value;
    if (showMessage) message.success('ClawBot 设置已保存');
    return true;
  } catch {
    return false;
  } finally {
    saving.value = false;
  }
}

async function refreshStatus() {
  try {
    const res = await getShopClawbotStatusApi();
    status.value = res || {};
    const accounts = Array.isArray(status.value.accounts) ? status.value.accounts : [];
    if (!form.value.to && accounts.length) {
      const first = accounts.find((a: any) => a.userId) || accounts[0];
      if (first?.userId) form.value.to = String(first.userId);
    }
    if (status.value.connected || ['confirmed', 'expired'].includes(String(status.value.phase || ''))) {
      stopPolling();
    }
  } catch {
    // 桥接服务不可达时保留当前状态，由页面显示提示
  }
}

async function generateQr() {
  generating.value = true;
  try {
    if (!(await save(false))) return;
    const res = await createShopClawbotQrApi();
    const raw = String(res?.url || res?.img || '');
    qrMessage.value = String(res?.message || '请使用微信扫码绑定');
    if (!raw) {
      message.error('桥接服务没有返回二维码链接');
      return;
    }
    // iLink 返回的是 liteapp.weixin.qq.com 绑定链接，不是图片地址；必须在前端生成二维码。
    if (/^data:image\//i.test(raw) || /\.(png|jpe?g|gif|webp)(\?|$)/i.test(raw)) {
      qrUrl.value = raw;
    } else {
      qrUrl.value = await QRCode.toDataURL(raw, { width: 420, margin: 2, errorCorrectionLevel: 'M' });
    }
    message.success('绑定二维码已生成，请使用微信扫码');
    stopPolling();
    timer = setInterval(refreshStatus, 2000);
    refreshStatus();
  } catch {
    qrUrl.value = '';
    qrMessage.value = '二维码生成失败，请检查桥接服务地址与状态';
  } finally {
    generating.value = false;
  }
}

async function testPush() {
  if (!(await save(false))) return;
  try {
    const res = await testShopClawbotApi();
    message.success(res?.message || '测试消息已发送');
  } catch {
    message.error('测试消息发送失败，请检查 ClawBot 是否已绑定并建立会话');
  }
}

const statusLabel = () => {
  const s = status.value || {};
  if (s.connected) return '已连接';
  if (s.phase === 'scanned') return '已扫码，等待微信确认';
  if (s.phase === 'qr') return '等待扫码';
  if (s.phase === 'expired') return '二维码已过期，请重新生成';
  if (s.phase === 'confirmed') return '绑定已确认';
  if (s.reachable === false) return '桥接服务不可达';
  return '未连接';
};

onMounted(async () => {
  await load();
  await refreshStatus();
});
onBeforeUnmount(stopPolling);
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="rounded-xl border border-border bg-card px-6 py-5 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
          <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:qr-code" />微信绑定 · ClawBot</div>
          <div class="mt-1 text-sm text-muted-foreground">通过 ClawBot 桥接服务扫码绑定微信，订单创建/付款时接收网站推送。</div>
        </div>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm" type="button" :disabled="loading" @click="load"><IconifyIcon class="size-4" :class="{ 'animate-spin': loading }" icon="lucide:refresh-cw" />重新加载</button>
      </div>
      <div class="mt-4 rounded-lg border border-amber-300/60 bg-amber-50 px-3 py-3 text-sm leading-7 text-amber-800 dark:border-amber-500/30 dark:bg-amber-950/30 dark:text-amber-300">
        <strong>重要：</strong>建议使用<strong>域名访问网站后台</strong>进行绑定，并确保部署的商城服务<strong>支持公网访问</strong>。仅内网使用时，微信端扫码/会话或桥接服务可能无法访问，导致消息无法推送。
        <br />扫码绑定后，请先在微信里给该 ClawBot 发送一条消息（如「绑定」），建立会话上下文；之后订单通知才能主动推送。
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:settings-2" />桥接配置</div>
        <div class="mt-4 space-y-4">
          <div><label class="mb-1.5 block text-sm font-medium">ClawBot 桥接服务地址</label><input v-model="form.bridge_url" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="http://clawbot:3200 或 http://局域网IP:3200" /><div class="mt-1 text-xs text-muted-foreground">部署 weixin-clawbot-bridge / weclaw-bridge 后填写其 HTTP 地址；商城服务器必须能访问它。</div></div>
          <div><label class="mb-1.5 block text-sm font-medium">桥接访问 Token（可选）</label><input v-model="form.token" type="password" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="桥接服务若启用鉴权则填写" /></div>
          <div><label class="mb-1.5 block text-sm font-medium">微信接收人 ID（扫码后可自动填入）</label><input v-model="form.to" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="桥接服务 /api/account 返回的 userId" /><div class="mt-1 text-xs text-muted-foreground">若桥接服务需要先有上下文，请先在微信给 ClawBot 发一条消息。</div></div>
          <label class="inline-flex items-center gap-2 text-sm"><input v-model="form.enable" type="checkbox" class="size-4 accent-primary" :checked="!!form.enable" />启用 ClawBot 推送</label>
        </div>
        <div class="mt-5 flex flex-wrap gap-2">
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="saving || !loaded" @click="save()"><IconifyIcon class="size-4" :class="{ 'animate-spin': saving }" icon="lucide:save" />{{ saving ? '保存中...' : '保存设置' }}</button>
          <button class="inline-flex h-9 items-center gap-1.5 rounded-md border border-border bg-background px-4 text-sm disabled:opacity-60" type="button" :disabled="!!saving" @click="testPush"><IconifyIcon class="size-4" icon="lucide:send" />测试推送</button>
        </div>
      </div>

      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center justify-between gap-2"><div class="flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:smartphone" />扫码绑定</div><span class="rounded-full bg-muted px-2.5 py-1 text-xs text-muted-foreground">{{ statusLabel() }}</span></div>
        <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-border bg-background p-5">
          <img v-if="qrUrl" :src="qrUrl" alt="微信 ClawBot 绑定二维码" class="size-56 rounded-lg bg-white object-contain p-2" />
          <div v-else class="flex size-56 flex-col items-center justify-center text-center text-sm text-muted-foreground"><IconifyIcon class="mb-2 size-10 opacity-35" icon="lucide:qr-code" />点击下方按钮生成微信绑定二维码</div>
          <div v-if="qrMessage" class="mt-2 text-xs text-muted-foreground">{{ qrMessage }}</div>
          <button class="mt-4 inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground disabled:opacity-60" type="button" :disabled="generating" @click="generateQr"><IconifyIcon class="size-4" :class="{ 'animate-spin': generating }" icon="lucide:qr-code" />{{ generating ? '生成中...' : qrUrl ? '重新生成二维码' : '生成绑定二维码' }}</button>
        </div>
        <div class="mt-4 space-y-2 text-xs text-muted-foreground">
          <div>桥接服务：{{ status.reachable ? '可达' : '不可达' }} · 已连接账号：{{ status.connected ? '是' : '否' }} · 阶段：{{ status.phase || 'idle' }}</div>
          <div v-if="status.message" class="text-red-500">{{ status.message }}</div>
          <div v-if="status.accounts?.length">检测到账号：<span v-for="a in status.accounts" :key="a.id" class="mr-2">{{ a.userId || a.id }}（{{ a.status }}）</span></div>
        </div>
        <button class="mt-3 inline-flex h-8 items-center gap-1.5 rounded-md border border-border bg-background px-3 text-xs" type="button" @click="refreshStatus"><IconifyIcon class="size-3.5" icon="lucide:refresh-cw" />刷新状态</button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="mb-3 flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:file-pen-line" />ClawBot 消息模板</div>
      <textarea v-model="form.template" rows="10" class="w-full rounded-md border border-border bg-background px-3 py-2 font-mono text-xs leading-6 outline-none focus:border-primary"></textarea>
      <div class="mt-1 text-xs leading-5 text-muted-foreground">支持占位符：<code>{event_label}</code>、<code>{order_no}</code>、<code>{pay_code}</code>、<code>{items}</code>、<code>{amount}</code>、<code>{name}</code>、<code>{wechat}</code>、<code>{phone}</code>、<code>{mode}</code>、<code>{book_time}</code>、<code>{remark}</code>、<code>{status}</code>、<code>{created_at}</code>。换行会原样发送到微信。</div>
      <div class="mt-4 flex flex-wrap items-center gap-5">
        <label class="inline-flex items-center gap-2 text-sm"><input v-model="form.include_title" type="checkbox" class="size-4 accent-primary" :checked="!!form.include_title" />在消息开头附带推送标题</label>
        <div class="min-w-64 flex-1"><input v-model="form.title" class="h-9 w-full rounded-md border border-border bg-background px-3 text-sm outline-none focus:border-primary" placeholder="推送标题（仅勾选附带标题时使用）" /></div>
      </div>
    </div>
    <div class="rounded-xl border border-border bg-card p-6 text-sm leading-7 text-muted-foreground shadow-sm">
      <div class="mb-2 text-base font-semibold text-foreground">ClawBot 配置与使用说明</div>
      <ol class="list-decimal space-y-2 pl-5">
        <li>本版本已内置 <strong>clawbot</strong> 桥接服务，与商城一起启动；地址默认 <code>http://clawbot:3200</code>，一般无需修改。</li>
        <li>ClawBot 页签内勾选「启用 ClawBot 推送」即可；每个推送通道有独立启用开关。</li>
        <li>点击「生成绑定二维码」，手机微信扫码并按提示确认绑定；页面会自动显示扫码状态。</li>
        <li>绑定后请在微信里给 ClawBot 发送一条任意消息（如「绑定」），建立会话上下文；等待页面显示已连接并自动填入接收人 ID。</li>
        <li>点击「保存设置」，再点击「测试推送」；收到测试消息后即可接收后续订单通知。消息模板可在此页下方单独配置。</li>
      </ol>
      <div class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs leading-6 text-amber-800 dark:bg-amber-950/30 dark:text-amber-300">建议使用域名访问网站后台进行绑定，并确保部署的商城服务支持公网访问；仅内网使用时可能出现二维码无法加载、微信无法确认或消息无法推送。ClawBot 为第三方能力，消息会经过你配置的桥接服务与微信，请遵守相关服务条款并妥善保管登录态数据。</div>
      <div class="mt-2 text-xs leading-6">如桥接服务未启动，可检查 Docker Compose 中 <code>clawbot</code> 容器状态；若自行部署桥接服务，可把「ClawBot 桥接服务地址」改为实际可访问的 HTTP 地址。</div>
    </div>
  </div>
</template>
