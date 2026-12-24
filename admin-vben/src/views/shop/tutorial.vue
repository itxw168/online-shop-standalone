<script lang="ts" setup>
import { useRouter } from 'vue-router';

import { IconifyIcon } from '@vben/icons';

defineOptions({ name: 'ShopTutorial' });

const router = useRouter();

function go(path: string) {
  router.push(path);
}
</script>

<template>
  <div class="space-y-5 p-5">
    <div class="rounded-2xl border border-primary/20 bg-primary/5 p-6 shadow-sm">
      <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
        <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-primary text-primary-foreground"><IconifyIcon class="size-8" icon="lucide:book-open-text" /></div>
        <div class="min-w-0 flex-1">
          <div class="text-2xl font-bold">新手指引 · 在线商城后台使用教程</div>
          <div class="mt-1 text-sm leading-6 text-muted-foreground">第一次使用不用担心：按下面的顺序设置，大约 10 分钟就能把商城开起来。所有教程都可以在后台直接查看。</div>
        </div>
        <button class="inline-flex h-9 items-center gap-1.5 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground" type="button" @click="go('/shop/orders')"><IconifyIcon class="size-4" icon="lucide:play" />开始配置</button>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-3">
      <div class="space-y-3 rounded-xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center gap-2 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">1</span>登录并修改初始密码</div>
        <p class="text-sm leading-7 text-muted-foreground">首次安装请使用安装向导设置的管理员登录账号和初始密码登录，进入「个人中心」可修改密码。新密码至少 6 位，只能使用英文大小写字母、数字和常见英文符号，不能包含中文、空格或 123/321/111 这类连续、重复数字段。旧版公开默认密码已停用；修改密码后其他设备上的旧登录会失效。</p>
        <button class="text-sm text-primary hover:underline" type="button" @click="go('/profile')">前往个人中心 →</button>
      </div>
      <div class="space-y-3 rounded-xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center gap-2 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">2</span>设置商城页面</div>
        <p class="text-sm leading-7 text-muted-foreground">依次设置「版权配置」「首页配置」「联系方式」「收款配置」「协议与隐私」。协议与隐私可开关隐私政策/用户协议、设置前台与后台页脚展示，并编辑默认协议正文。</p>
        <div class="flex flex-wrap gap-3 text-sm"><button class="text-primary hover:underline" type="button" @click="go('/shop/branding')">版权配置</button><button class="text-primary hover:underline" type="button" @click="go('/shop/page')">首页配置</button><button class="text-primary hover:underline" type="button" @click="go('/shop/contact')">联系方式</button><button class="text-primary hover:underline" type="button" @click="go('/shop/pay')">收款配置</button><button class="text-primary hover:underline" type="button" @click="go('/shop/legal')">协议与隐私</button></div>
      </div>
      <div class="space-y-3 rounded-xl border border-border bg-card p-5 shadow-sm">
        <div class="flex items-center gap-2 font-semibold"><span class="flex size-7 items-center justify-center rounded-full bg-primary text-xs text-primary-foreground">3</span>添加分类和商品</div>
        <p class="text-sm leading-7 text-muted-foreground">先到「分类管理」创建分类，再到「商品管理」新增商品：填写名称、价格、库存、描述；图片可以填写在线地址，也可以点击「上传图片」上传到本地。</p>
        <button class="text-sm text-primary hover:underline" type="button" @click="go('/shop/products')">前往商品管理 →</button>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:list-checks" />推荐配置顺序</div>
      <ol class="mt-4 space-y-3 text-sm leading-7 text-muted-foreground">
        <li><strong class="text-foreground">① 分类管理：</strong>创建「软件安装」「系统维护」等分类。分类会显示在前台筛选和商品归类中。</li>
        <li><strong class="text-foreground">② 商品管理：</strong>添加商品名称、价格、图片、描述、是否支持立即下单/预约、库存与上下架状态。图片可使用在线 URL 或上传本地图片。</li>
        <li><strong class="text-foreground">③ 收款配置：</strong>上传或填写你的微信/支付宝收款码，设置备注码方式（短备注码/不使用备注码等）和收款说明。请先清空默认空码；收款码默认是空的。</li>
        <li><strong class="text-foreground">④ 联系方式：</strong>填写微信、QQ、电话、工作时间、联系说明等，方便客户下单后联系你。</li>
        <li><strong class="text-foreground">⑤ 首页配置：</strong>设置商城标题、副标题、公告、首页展示内容，并保存后到前台刷新检查效果。</li>
        <li><strong class="text-foreground">⑥ 版权配置：</strong>上传后台 Logo 和网站 favicon；版权配置只影响后台/前台图标，不会修改飞牛应用图标。</li>
        <li><strong class="text-foreground">⑦ 协议与隐私：</strong>启用/关闭隐私政策与用户协议，选择是否展示在前台和/或管理后台页脚，并编辑协议标题和正文；默认已内置完整协议文本，可随时恢复默认。关闭某份协议后，对应公开页面不可访问且页脚不显示链接。</li>
        <li><strong class="text-foreground">⑧ 消息推送：</strong>按下方说明启用推送；不想配置第三方通道时，ClawBot 可单独启用。</li>
      </ol>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:shopping-bag" />客户下单到完成订单</div>
        <ol class="mt-4 space-y-3 text-sm leading-7 text-muted-foreground">
          <li><strong class="text-foreground">1. 客户选择商品：</strong>在前台选择商品、数量、填写称呼、微信、电话、预约时间等信息后提交订单。</li>
          <li><strong class="text-foreground">2. 后台收到订单：</strong>「订单管理」出现新订单，顶部小铃铛会有新订单提醒；「订单动态」可查看用于提醒的订单记录。</li>
          <li><strong class="text-foreground">3. 客户付款：</strong>客户扫码付款并填写备注码；客户标记付款后，后台会把订单更新为“待人工核查”。</li>
          <li><strong class="text-foreground">4. 后台核对：</strong>在订单管理查看订单详情、客户备注，核对收款后在订单状态中标记已付款/已完成。</li>
          <li><strong class="text-foreground">5. 客户查询：</strong>客户必须同时输入订单号与下单时填写的手机号或微信号才能查询。“订单查询”页会自动填入本机最近订单号，说明文字下方可用鼠标、触屏或键盘从下拉中选择其他本机订单；浏览器只在当前设备保存订单号，不保存联系方式。</li>
          <li><strong class="text-foreground">6. 付款窗口：</strong>客户提交订单后会打开新版扫码付款窗口。左侧为支付方式、收款码、付款倒计时和备注码，右侧为应付金额与订单信息；客户付款后点击“已完成扫码支付”等待管理员核对。</li>
        </ol>
      </div>

      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:bell-ring" />消息推送怎么用</div>
        <ol class="mt-4 space-y-3 text-sm leading-7 text-muted-foreground">
          <li><strong class="text-foreground">通道推送：</strong>进入「消息推送 → 对应通道页签」，每个通道页内可单独配置消息模板和启用/关闭该通道，保存设置。</li>
          <li><strong class="text-foreground">通用通道：</strong>Gotify、ntfy、SMTP 邮件、Webhook 配置后都可以点击对应“测试”按钮；测试成功后再保存。</li>
          <li><strong class="text-foreground">微信 ClawBot：</strong>切换到「微信 ClawBot 绑定」页签，点击生成二维码 → 微信扫码确认 → 给 ClawBot 发一条任意消息建立会话 → 保存并点击测试推送。</li>
          <li><strong class="text-foreground">ClawBot 模板：</strong>在 ClawBot 页签可配置自己的消息模板；默认不显示标题前缀，支持真实换行，占位符可点击查看。</li>
          <li><strong class="text-foreground">排查：</strong>「消息推送记录」页签可按通道筛选日志；失败消息会自动重试（30 秒任务周期），也支持手动重试。</li>
        </ol>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:message-circle" />微信 ClawBot 使用注意</div>
      <ul class="mt-4 list-disc space-y-2 pl-5 text-sm leading-7 text-muted-foreground">
        <li>本版本已内置 ClawBot 桥接服务，通常不需要单独部署；桥接地址默认为 <code>http://clawbot:3200</code>。</li>
        <li>建议使用域名访问后台，并让商城服务支持公网访问；仅内网时可能无法扫码确认或接收消息。</li>
        <li>扫码后必须在微信里给 ClawBot 发送一条消息，建立会话上下文，之后才能主动接收订单推送。</li>
        <li>每个推送通道都可以单独启用或关闭；ClawBot 启用后会独立发送新订单通知。</li>
        <li>ClawBot 是第三方服务，订单通知会经过桥接服务与微信；请勿将敏感订单信息发送给不可信的服务。</li>
        <li>如果收不到消息：确认「消息推送」日志里 ClawBot 有发送记录；查看失败原因；检查 ClawBot 容器是否运行；重新生成二维码绑定。</li>
      </ul>
    </div>

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:database-backup" />备份与迁移</div>
        <ul class="mt-4 list-disc space-y-2 pl-5 text-sm leading-7 text-muted-foreground">
          <li>「备份迁移」可导出完整备份：配置、订单、推送/审计数据、上传图片、后台账号。</li>
          <li>导入完整备份前系统会自动生成 <code>data/backups/preimport-*.shopbak.json</code> 回滚备份。</li>
          <li>旧版飞牛商城可直接导入 <code>shop.json</code>、<code>shop.db</code>、<code>account.php</code>、<code>secret/config.secret.php</code> 和 <code>uploads/shop/</code> 图片。</li>
          <li>备份文件包含客户订单和配置，请妥善保管，不要公开分享。</li>
        </ul>
        <button class="mt-3 text-sm text-primary hover:underline" type="button" @click="go('/shop/backup')">前往备份迁移 →</button>
      </div>
      <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:shield-check" />公网部署安全提醒</div>
        <ul class="mt-4 list-disc space-y-2 pl-5 text-sm leading-7 text-muted-foreground">
          <li>首次登录后立即修改初始密码；不要使用公开默认密码，也不要把密码留在公网页面或公开聊天中。</li>
          <li>「限流记录 → 在线 IP 归属地查询」默认关闭；如确有需要再开启，并留意开启时关于第三方接收方的提示。</li>
          <li>推荐使用域名 + HTTPS（反向代理到 1688 端口），不要直接裸奔管理后台。</li>
          <li>不要把 <code>data/</code>、<code>secret/</code>、<code>uploads/</code> 数据目录暴露成可下载目录。</li>
          <li>容器数据卷 <code>data</code>、<code>secret</code>、<code>uploads</code>、<code>clawbot</code> 需要持久化；不要随意删除。</li>
          <li>定期在「备份迁移」导出备份到 NAS 外的安全位置。</li>
          <li>飞牛卸载时选择“保留数据并卸载”会保留配置和订单；“删除所有数据并卸载”不可恢复。</li>
        </ul>
      </div>
    </div>

    <div class="rounded-xl border border-border bg-card p-6 shadow-sm">
      <div class="flex items-center gap-2 text-lg font-semibold"><IconifyIcon class="size-5 text-primary" icon="lucide:circle-help" />常见问题</div>
      <div class="mt-4 divide-y divide-border text-sm leading-7">
        <div class="py-3"><strong>为什么前台没有收款码？</strong><span class="text-muted-foreground"> 默认收款码是空的，请到「收款配置」上传或填写自己的收款码。</span></div>
        <div class="py-3"><strong>为什么后台铃铛有订单但没有收到微信通知？</strong><span class="text-muted-foreground"> 铃铛显示站内订单动态提醒。微信通知需要启用 ClawBot 并完成扫码绑定、给 ClawBot 发消息建立会话，再查看推送日志。</span></div>
        <div class="py-3"><strong>在哪里看所有功能？</strong><span class="text-muted-foreground"> 左侧菜单依次包含订单、商品、分类、首页、协议与隐私、联系方式、收款、消息推送、订单动态、限流记录、操作日志、备份迁移、版权配置、关于作者。</span></div>
      </div>
    </div>
  </div>
</template>
