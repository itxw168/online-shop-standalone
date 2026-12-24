# 在线商城 · 独立服务站

**一套零依赖、单目录部署的自助下单商城（PHP + SQLite）**

> ✅ **独立部署** — 不依赖主站、不需要 MySQL、不需要 Composer / Node
> ✅ **Docker 化** — 一条 `docker compose up -d --build` 即可运行
> ✅ **飞牛 fnOS** — 提供 Docker 应用包（`.fpk`）骨架，可安装到 fnOS 应用中心
> ✅ **可二次开发** — 原生 PHP + SQLite + MIT 协议

![PHP 7.4+](https://img.shields.io/badge/PHP-7.4%2B-blue)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED)
![fnOS](https://img.shields.io/badge/fnOS-fpk-00A4FF)
![License MIT](https://img.shields.io/badge/License-MIT-green)

> **演示数据说明**：仓库自带的是虚构演示商品与占位联系方式，不含任何真实订单、客户资料或收款码。正式上线前请在后台替换为你的商品与收款信息。
>
> 工作区里的 `secret/config.secret.php` 是演示密钥；正式部署时请删除它，让 Docker 首次启动重新生成。`data/shop.json` 当前是演示明文，后台保存一次配置后会自动加密。

---

## 📖 项目介绍

在线商城 · 独立服务站是一套面向个人服务者与小微团队的「自助下单 + 订单管理」系统：

**客户选服务 → 下单 → 扫码付款 → 商家核对到账 → 交付**

客户无需注册即可下单、查询进度；商家只需要一个 PHP 环境或一台装了 Docker 的 NAS，就能把整套商城跑起来。

系统采用单目录结构、零外部依赖设计：不依赖框架，不需要 Composer / Node，不需要 MySQL，订单存本地 SQLite 文件，商品配置使用 AES-256 加密 JSON。

> 🧭 **管理后台技术栈**：商城管理后台（中后台）基于开源项目 [Vue Vben Admin](https://github.com/vbenjs/vue-vben-admin) 构建，该仓库地址为 <https://github.com/vbenjs/vue-vben-admin>。本项目在其开源版本基础上完成商城接口、页面与品牌适配；Vben 及相关权利归其原作者所有。

> 🛠 **1.3.5 升级兼容修复**：修复旧版本直接覆盖升级时，被新版安装前脚本错误拦截的问题。旧版用户可直接覆盖升级到 1.3.5，无需卸载重装，原有订单、配置和上传图片继续保留。

### 适用场景

- 电脑技术服务 / 远程维修接单
- 虚拟商品、软件资源、素材包销售
- 预约类服务（到店、上门、指定时间交付）
- 培训咨询、工作室课程报名与收款
- 任何「先收款后交付」的小微生意

### 三种部署方式

| 方式 | 适合谁 | 说明 |
|---|---|---|
| **Docker Compose**（推荐） | NAS、VPS、有 Docker 的服务器 | 镜像内置 PHP 8.3 + Nginx（php-fpm），数据挂载到本地目录 |
| **传统 PHP 部署** | 虚拟主机、已有 PHP 站点 | 上传目录即可，支持 PHP 7.4+ |
| **飞牛 fnOS 应用** | 飞牛 NAS 用户 | 通过 `.fpk` 安装，Docker 容器运行，数据保存在应用数据目录 |

---

## 📥 下载

| 内容 | 下载 | 说明 |
|---|---|---|
| **源码** | [GitHub main 分支](https://github.com/itxw168/online-shop-standalone) | 当前仓库版本 1.3.5；Docker 首次启动会自动生成 `data/` 与 `secret/` |
| **飞牛 fnOS 安装包** | [GitHub Releases](https://github.com/itxw168/online-shop-standalone/releases) | 以 Release 页面上已发布的最新签名 FPK 为准；在 fnOS 应用中心「手动安装」 |
| **Docker 镜像** | [itxw888/online-shop](https://hub.docker.com/r/itxw888/online-shop) | `docker pull itxw888/online-shop:1.3.5` |
| **Docker 部署教程** | [docs/Docker部署教程.md](docs/Docker部署教程.md) | Compose 配置、反向代理、升级与备份 |

---

## ✨ 功能特性

### 前台（客户侧）

- 🛍 **分类 + 商品展示**：分类卡片、商品列表、价格、标签、图标，支持搜索
- 🧾 **多选下单**：一次勾选多件商品合并下单，单商品也可直接下单
- 📝 **下单表单可配置**：微信 / 电话 / 预约时间 / 备注，必填项后台开关控制
- 💰 **收款码收款**：聚合码（一码收款）或微信 / 支付宝分开收款
- 🔖 **自动备注码**：自动生成并按全部历史订单查重，支持客户自助更换（人工对账时请以订单号为准）
- 🔍 **订单查询**：客户凭订单号 + 下单手机号/微信号自助查询，无需注册；本机多个订单号自动填入并可选择
- 🌙 **深色主题 + 响应式**：手机 / 平板 / 电脑都可用

### 后台（管理侧）

- 📊 **仪表盘**：订单统计、收入、最近订单与常用入口；首次进入后台默认显示使用教程
- 📋 **订单管理**：状态流转、订单详情、备注、批量操作、CSV 导出
- 🧾 **商品 / 分类管理**：排序、图标、标签、库存、价格、上下架，商品图片支持在线 URL 或本地上传
- 💳 **版权与站点配置**：首页文案、联系方式、品牌 Logo/favicon、版权公司名
- ✍️ **富文本 / Markdown 编辑**：公告、提示、商品内容和协议正文等可在富文本与 Markdown 模式间切换，支持标题、加粗、列表、引用、链接、图片、代码块、表格；粘贴的 Markdown 自动识别，样式和脚本统一过滤，前台只渲染白名单安全 HTML
- 🔔 **消息推送**：微信 ClawBot、Gotify、ntfy、邮箱 SMTP、通用 Webhook 独立页签；每通道独立启停、独立模板、测试、日志与失败重试
- 🔐 **备份迁移**：完整备份导出/导入、导入前自动回滚、旧版 `shop.json`/`shop.db` 导入
- 🛡 **限流记录**：IP 限流、蜜罐、同 IP 未付款订单上限、超时失效
- 📋 **操作日志**：登录/退出、配置修改、商品订单与推送等后台写操作留痕
- 📖 **使用教程**：后台内置从首次登录到公网安全的完整中文教程
- ✨ **Vben 管理后台**：基于 [Vue Vben Admin](https://github.com/vbenjs/vue-vben-admin) 构建，支持明暗主题、响应式和错误页

### 安全设计

- 🔐 商品配置 AES-256 加密存储，密钥独立目录保管
- 🚦 接口限流 + 同源校验 + 蜜罐字段
- 🧱 自带 Web 防护规则：`data/`、`secret/`、`inc/`、`cron/` 禁止直接访问
- 👤 后台账号 + CSRF 双重校验；初始密码由安装向导设置或首次启动随机生成；旧版公开默认密码在容器启动时自动轮换并写入首次日志，传统 PHP 用 CLI 重置
- 🧼 富文本白名单过滤、危险链接拦截、支付/改码操作订单归属校验、旧版后台写操作 CSRF 校验
- 📦 订单数据为本地 SQLite 文件，数据完全自己掌控
- 📜 后台「协议与隐私」可分别开关并编辑《隐私政策》《用户协议》，默认使用内置完整文本；可选择在前台页脚和/或管理后台页脚展示（不强制下单勾选）。订单查询要求“订单号 + 手机号/微信号”，不在 URL 中携带凭证；后台内部备注不会展示给客户，在线 IP 归属地默认关闭并可在后台开关

---

> 详细架构、数据库表结构、数据流、核心实现与安全边界见 [docs/技术架构与安全设计.md](docs/技术架构与安全设计.md)。

## 🐳 Docker 部署（推荐）

> 完整步骤（预构建镜像、Compose 配置、反向代理、升级、备份与排错）见 **[Docker 部署教程](docs/Docker部署教程.md)**。

### 1. 准备

```bash
cp .env.example .env
# 按需修改端口与初始账号
```

`.env` 主要配置：

| 变量 | 默认值 | 说明 |
|---|---|---|
| `SHOP_PORT` | `1688` | 宿主机访问端口 |
| `SHOP_IPV4_BIND` | `0.0.0.0` | IPv4 监听地址，始终生效；只填写 IPv4 地址。旧变量 `SHOP_BIND_IP` 已停用，避免旧值 `::` 导致只监听 IPv6 |
| `SHOP_IPV6_BIND` | `::1` | IPv6 监听地址；默认仅本机回环（关闭公网 IPv6），设为 `::` 开启 IPv4+IPv6 双栈，IPv4 不会被关闭 |
| `SHOP_IMAGE` | `online-shop:local` | 镜像名；发布后可改为仓库地址 |
| `PHP_IMAGE` | `php:8.3-fpm-alpine` | 构建用基础镜像；国内拉取慢时可改成镜像加速地址 |
| `SHOP_ADMIN_USER` | `admin` | 首次启动创建的后台账号 |
| `SHOP_ADMIN_PASSWORD` | 随机生成 | 首次启动的管理员密码，至少 6 位；只能用英文大小写字母、数字、常见英文符号，不能有中文/空格或 123/321/111 等连续、重复数字段；禁止 `admin123` 等公开默认口令。留空则生成随机密码并输出到 `docker compose logs shop` |
| `SHOP_TRUST_PROXY` | `0` | 仅当 1688 只允许可信反向代理访问、由代理写入/追加真实客户端 IP 时设为 `1`；直连保持 `0`。程序取 XFF 最后一个有效地址 |
| `SHOP_ALLOW_INSECURE_TLS` | `0` | 默认校验证书；仅自签证书等受控环境显式设为 `1`，公网不要关闭 |

### 2. 启动

```bash
docker compose up -d --build
```

- 前台：`http://服务器IP:1688/`
- 后台：`http://服务器IP:1688/manage/`（新版 Vben 后台；旧 `admin.php` 仍保留作兼容）
- 后台登录账号：`SHOP_ADMIN_USER`（默认 `admin`）；初始密码：若 `.env` 的 `SHOP_ADMIN_PASSWORD` 留空，会随机生成并和登录账号一起打印在首次启动日志中。查看日志：`docker compose logs shop | grep -E "created admin account|generated random administrator password"`

首次启动日志示例：

```text
[shop-init] created admin account: admin
[shop-init] generated random administrator password: <随机初始密码>
```

随机初始密码只会在首次创建账号时输出，请立即保存。如果已设置 `SHOP_ADMIN_PASSWORD`，则直接使用你设置的密码；`data/account.php` 已存在时不会覆盖已有账号或密码。旧版遗留的公开默认密码会自动停用/轮换，升级后无法登录时请查看首次启动日志。

### 3. 微信 ClawBot 推送需要配套容器

`itxw888/online-shop` 是商城主镜像，**不含微信 ClawBot 桥接服务**。需要微信 ClawBot 接收订单通知时，请同时部署配套镜像 `itxw888/online-shop-clawbot:1.0.2`：

- 根目录 [`docker-compose.yml`](docker-compose.yml) 已包含 `shop` 和 `clawbot` 两个服务，`docker compose up -d --build` 会一起启动它们；`clawbot` 服务的容器名为 `online-shop-clawbot`。
- 如使用已发布镜像自行编排，请确保 `online-shop-clawbot:1.0.2` 与 `online-shop:1.3.5` 在同一个 Compose 网络，服务名为 `clawbot`，并将 `./clawbot-data` 挂载到桥接容器的 `/data` 保存登录态；完整示例见 [Docker Hub 页面说明](DOCKER_HUB_README.md)。
- ClawBot 桥接地址默认 `http://clawbot:3200`，一般无需修改；**不需要也不要把 3200 端口映射到公网**。后台「消息推送 → 微信 ClawBot」扫码绑定后即可接收订单通知。
- 仅运行商城主镜像时，下单与人工收款不受影响，Gotify、ntfy、SMTP、Webhook 等其他推送通道也可正常使用；但微信 ClawBot 推送不可用。

### 4. 数据与备份

| 路径 | 内容 |
|---|---|
| `./data/` | `shop.json` 配置、`shop.db` 订单库、`account.php` 后台账号 |
| `./secret/` | `config.secret.php` AES 密钥 |
| `./uploads/` | 商品图片、品牌图、上传文件（文件备份/迁移时不要遗漏） |
| `./clawbot-data/` | ClawBot 桥接登录态和 Token（敏感，需妥善保管） |

完整备份请同时保留 `data/`、`secret/`、`uploads/`、`clawbot-data/`；只备份前两个会丢失图片和 ClawBot 登录态。容器重启不会重置数据；这些运行目录不进入镜像。

新版后台还提供「备份迁移」页面（`/manage/#/shop/backup`）：

- **完整备份**：导出单个 `.shopbak.json`，包含商城配置、`shop.db` 在线快照（订单/推送/审计）、`uploads/shop/` 图片和后台账号哈希；导入时自动用新站密钥重新加密配置，并先写入 `data/backups/preimport-*.shopbak.json` 回滚备份。
- **旧版数据导入**：兼容旧版独立商城的原始 `data/shop.json`、`data/shop.db`、`data/account.php`、旧站 `secret/config.secret.php` 及 `uploads/shop/` 图片；旧 `shop.json` 若加密，导入时同时选择旧站 `config.secret.php` 即可解密。
- 备份文件含客户订单、联系方式和收款/推送配置，请勿公开；Nginx/PHP 上传限制已按 64MB 配置。

### 5. 发布镜像（上架/多机部署时）

```bash
docker build --build-arg PHP_IMAGE="${PHP_IMAGE:-php:8.3-fpm-alpine}" \
  -t itxw888/online-shop:1.3.5 .
docker push itxw888/online-shop:1.3.5
```

当前已发布 `itxw888/online-shop:1.3.5`（Docker Hub，amd64）。在 `.env` 中设置 `SHOP_IMAGE=itxw888/online-shop:1.3.5`，或修改 `fnos/app/docker/docker-compose.yaml` 中的镜像地址。

> 已推送的 Docker Hub 仓库如果是私有的，飞牛安装时无法匿名拉取；请把仓库可见性设为 Public，或改用可匿名拉的仓库。

> 建议使用阿里云 ACR、腾讯云 TCR、华为云 SWR 或 GHCR 等可匿名/可登录拉取的仓库，并固定版本 tag，不要用 `latest`。

---

## 🐘 传统 PHP 部署

1. **上传**：把项目目录上传到网站根目录（或子目录）
2. **权限**：`data/` 可写；`secret/` 建议仅 Web 用户可读
3. **访问保护**：
   - Apache：保持 `.htaccess`，并开启 `AllowOverride`
   - Nginx：按 [部署说明.md](部署说明.md) 添加 `data/`、`secret/`、`inc/`、`cron/` 的 deny 规则
4. **初始化与登录后台**：传统 PHP 部署请先在命令行设置 `SHOP_ADMIN_PASSWORD='你的合规密码' php docker/init.php` 初始化/轮换账号、密钥和演示数据（之后访问 `manage/`）；全新 Docker/飞牛安装会由安装向导设置密码（至少 6 位，只允许英文大小写字母、数字、常见英文符号，不含中文/空格或连续、重复数字段）。旧版遗留的 `admin/admin123` 已不可登录：Docker/飞牛升级重启时会自动轮换为随机强密码并打印到启动日志；传统 PHP 用上面的 CLI 命令重置。
5. **配置商店**：收款码 → 商品 → 推送（可选）

计划任务（可选）：每 5 分钟执行一次推送失败重试。

```bash
php /path/to/cron/push_retry.php
```

---

## 🧩 飞牛 fnOS 应用

`fnos/` 是可直接用 `fnpack` 打包的 Docker 应用工程：

```bash
cd fnos
./build.sh
# 生成 online-shop-<version>.fpk（具体文件名以 fnpack 输出为准）
```

安装前注意：

1. 先把镜像构建并推送到 NAS 可访问的仓库；
2. 修改 `fnos/app/docker/docker-compose.yaml` 的 `image`，或设置构建环境变量；
3. 在 fnOS 应用中心「手动安装」选择 `.fpk`，端口默认 `1688`；
4. 数据保存在 `/var/apps/online-shop/var/`，升级/卸载默认保留。

详见 [fnos/README.md](fnos/README.md)。

---

## 📂 目录结构

```text
在线商城独立服务站/
├── index.php                前台首页
├── query.php                订单查询
├── contact.php              联系方式
├── api.php                  下单 / 查询 / 标记付款接口
├── admin-vben/              Vben 后台源码（仅商城模块）
├── manage/                  Vben 后台构建产物，访问 /manage/
├── admin.php                旧版后台入口（兼容保留）
├── inc/                     核心逻辑与后台视图
│   ├── shop_store.php       数据层（配置 / 订单 / 风控）
│   ├── admin_view.php       后台页面
│   ├── push.php             推送通道
│   ├── crypt.php            AES 加密
│   ├── ip_geo.php           IP 归属地
│   ├── contact_view.php     联系方式页
│   └── guide.php            后台使用说明
├── cron/                    推送重试 / IP 库 / 环境自检
├── data/                    ★ 运行数据（不提交、不进入镜像）
├── secret/                  ★ AES 密钥（不提交、不进入镜像）
├── docker/                  Docker 构建与初始化文件
├── fnos/                    飞牛 fnOS 应用包工程
├── assets/                  演示占位图
├── docs/                    部署教程与技术文档
├── Dockerfile
├── docker-compose.yml
└── 部署说明.md
```

---

## ❓ 常见问题

- **前台提示「下单功能正在维护中」** → 缺少 `pdo_sqlite` 扩展；Docker 镜像已内置
- **收不到推送** → 在「消息推送 → 测试推送」逐个通道验证
- **忘记后台密码** → Docker：在 `.env` 设置新的 `SHOP_ADMIN_PASSWORD` 并删除 `data/account.php`，重启后按新密码创建账号；若 `.env` 留空则查看首次启动日志中的随机密码。传统 PHP：设置 `SHOP_ADMIN_PASSWORD` 后运行 `php docker/init.php`（仅在账号文件不存在时创建）
- **Docker 镜像拉取失败** → 检查 NAS 能否访问镜像仓库；国内环境建议使用国内 registry
- **端口被占用** → 修改 `.env` 的 `SHOP_PORT`，同时同步 `fnos/app/ui/config` 的 `port`
- **如何备份** → 完整备份 `data/`、`secret/`、`uploads/`、`clawbot-data/`；后台「备份迁移」生成的完整备份文件已包含配置、订单、上传图片和账号哈希，请同样妥善保管

---

## ⚠️ 安全提醒

1. 初始管理员密码只应交付给站长本人；**不要使用 admin123 等公开默认口令**。旧版遗留默认密码会被启动初始化自动轮换为随机强密码（查看首次启动日志），传统 PHP 用 CLI 重置
2. `secret/` 是配置加密密钥：**部署后不可更换**，否则历史加密配置无法解密；备份时与 `data/` 一起备份
3. 生产环境请配置 HTTPS；公开商城不要把后台直接暴露在公网
4. 仓库自带演示数据，正式使用前请在后台替换商品、收款码与联系方式，并阅读前台《隐私政策》《用户协议》模板后按实际经营者补充
5. Nginx 用户必须手动配置 `data/`、`secret/`、`inc/`、`cron/` 的拒绝规则

---

## 📜 开源协议

[MIT License](LICENSE)

欢迎 Issue / PR 反馈，也欢迎基于本项目做二次开发。
