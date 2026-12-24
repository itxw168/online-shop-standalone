<script lang="ts" setup>
import { ref } from 'vue';

import { IconifyIcon } from '@vben/icons';

defineOptions({ name: 'ShopAbout' });

const logoUrl = '/manage/logo.png';
const paymentUrl = '/manage/support/sponsor-payment.jpg';
const rewardUrl = '/manage/support/sponsor-reward.jpg';
const preview = ref<null | { caption: string; src: string }>(null);

function openCode(src: string, caption: string) {
  preview.value = { src, caption };
}
</script>

<template>
  <div class="mx-auto max-w-5xl space-y-5 p-5">
    <div class="rounded-2xl border border-border bg-card p-7 shadow-sm">
      <div class="flex flex-col gap-5 sm:flex-row sm:items-center">
        <img :src="logoUrl" alt="在线商城" class="size-20 rounded-2xl object-contain shadow-sm" />
        <div class="min-w-0 flex-1">
          <div class="text-2xl font-bold">在线商城 · 小魏技术服务</div>
          <div class="mt-1 text-sm text-muted-foreground">独立服务站 · 自助下单 · 本机存储 · 开源可自部署</div>
          <div class="mt-3 flex flex-wrap gap-2 text-xs">
            <span class="rounded-full bg-primary/10 px-3 py-1 text-primary">独立商城</span>
            <span class="rounded-full bg-primary/10 px-3 py-1 text-primary">飞牛 fnOS</span>
            <span class="rounded-full bg-primary/10 px-3 py-1 text-primary">PHP 8.3 + SQLite</span>
          </div>
        </div>
        <a class="inline-flex h-10 items-center gap-2 rounded-lg bg-primary px-5 text-sm font-medium text-primary-foreground" href="https://github.com/itxw168/online-shop-standalone" target="_blank" rel="noopener"><IconifyIcon class="size-4" icon="lucide:github" />GitHub 开源项目</a>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
      <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:user-round" />开发者</div>
        <div class="mt-4 divide-y divide-border text-sm">
          <div class="flex items-center justify-between gap-4 py-3"><span class="text-muted-foreground">开发者</span><strong>小魏技术服务</strong></div>
          <div class="flex items-center justify-between gap-4 py-3"><span class="text-muted-foreground">官网</span><a class="text-primary hover:underline" href="https://www.itxw.cc/" target="_blank" rel="noopener">www.itxw.cc</a></div>
          <div class="flex items-center justify-between gap-4 py-3"><span class="text-muted-foreground">GitHub</span><a class="text-primary hover:underline" href="https://github.com/itxw168" target="_blank" rel="noopener">github.com/itxw168</a></div>
          <div class="flex items-center justify-between gap-4 py-3"><span class="text-muted-foreground">技术支持</span><span>在线商城 · 小魏技术服务</span></div>
        </div>
        <p class="mt-3 text-xs leading-6 text-muted-foreground">本项目代码开源，欢迎提交问题与建议。商城数据由你自行保存在自己的服务器或 NAS 上，作者不托管、不收集你的订单数据。</p>
      </div>

      <div class="rounded-2xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-base font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:heart-handshake" />支持作者</div>
        <div class="mt-3 rounded-lg bg-muted/50 px-3 py-2 text-xs leading-6 text-muted-foreground">如果这个项目对你有帮助，欢迎请作者喝杯咖啡。赞赏完全自愿，不影响任何功能使用，也不代表购买了额外服务或授权。</div>
        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <button class="group overflow-hidden rounded-xl border border-border bg-background text-left transition hover:border-primary/60 hover:shadow-md" type="button" @click="openCode(paymentUrl, '支持作者 · 聚合收款码（微信 / 支付宝 / 云闪付）')">
            <img :src="paymentUrl" alt="支持作者聚合收款码" class="aspect-square w-full object-contain bg-white" />
            <div class="flex items-center justify-between px-3 py-2 text-xs"><span class="font-medium">聚合收款码</span><span class="text-muted-foreground">点击放大</span></div>
          </button>
          <button class="group overflow-hidden rounded-xl border border-border bg-background text-left transition hover:border-primary/60 hover:shadow-md" type="button" @click="openCode(rewardUrl, '支持作者 · 赞赏码')">
            <img :src="rewardUrl" alt="支持作者赞赏码" class="aspect-square w-full object-contain bg-white" />
            <div class="flex items-center justify-between px-3 py-2 text-xs"><span class="font-medium">赞赏码</span><span class="text-muted-foreground">点击放大</span></div>
          </button>
        </div>
      </div>
    </div>

    <div class="rounded-2xl border border-border bg-card p-6 text-xs leading-7 text-muted-foreground shadow-sm">
      <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-foreground"><IconifyIcon class="size-4 text-primary" icon="lucide:scale" />使用与免责声明</div>
      <p>在线商城仅用于合法的商品展示、自助下单、订单管理与消息通知。请勿用于违法违规、欺诈、侵犯他人权利或任何违反所在地法律法规的商业行为；因使用本程序产生的订单、收款、交付、售后及合规责任由使用者自行承担。</p>
      <p class="mt-2">程序代码开源。商城数据保存在部署者自己的服务器/NAS 上，作者不提供云端托管，也不主动收集或上传数据。商城配置等敏感内容在本地加密存储；订单数据库、备份文件和上传图片仍属于本地敏感数据，请自行做好权限控制与备份。启用第三方消息推送（包括微信 ClawBot、Webhook、SMTP 等）时，相应的消息内容会发送到你配置的第三方服务，请自行阅读并遵守其规则。</p>
      <p class="mt-2">微信 ClawBot 是第三方能力，需要单独部署兼容桥接服务并遵守微信相关规则；仅内网可能需要公网域名、HTTPS 与稳定网络。程序按现状提供，不保证绝对无故障或适合特定目的，重要数据请自行保留可用的回滚备份。</p>
    </div>

    <div class="flex flex-wrap gap-2 text-xs text-muted-foreground">
      <span class="rounded-md border border-border px-3 py-1.5">在线商城 · 独立服务站</span>
      <span class="rounded-md border border-border px-3 py-1.5">感谢每一位支持开源的朋友</span>
    </div>

    <div v-if="preview" class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4" @click="preview = null">
      <div class="w-full max-w-md rounded-2xl bg-card p-5 shadow-2xl" @click.stop>
        <div class="mb-3 flex items-center justify-between gap-3"><div class="font-semibold">{{ preview.caption }}</div><button class="rounded-md px-2 py-1 text-sm text-muted-foreground hover:bg-accent" type="button" @click="preview = null">关闭</button></div>
        <img :src="preview.src" :alt="preview.caption" class="mx-auto max-h-[65vh] w-full rounded-xl bg-white object-contain" />
      </div>
    </div>
  </div>
</template>
