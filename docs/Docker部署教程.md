# Docker 部署教程

本教程适用于 VPS、NAS、软路由或任何安装了 Docker 的 Linux / Windows / macOS 机器。
商城使用 PHP 8.3 + Nginx（php-fpm）+ SQLite，数据全部保存在本地目录，不依赖 MySQL。

---

## 当前版本 1.3.5 提示

- 1.3.5 升级兼容修复：修复旧版本直接覆盖升级时被新版安装前脚本错误拦截的问题。升级流程或已有旧数据时跳过仅适用于全新安装的向导字段校验；旧版用户可直接覆盖升级，无需卸载重装，原有订单、配置和上传图片保留。已自行修改管理员密码的保持不变；仍使用旧默认 `admin123` 的账号按既有安全策略轮换并写入首次启动日志。
- 1.3.4 安全与隐私更新：订单查询必须同时输入订单号和联系方式；本机最近订单号自动填入并支持多选；查询改 POST 且凭证不进入 URL/访问日志；初始管理员账号和密码由安装向导填写（密码至少 6 位，只允许英文大小写字母、数字、常见英文符号，不能含中文/空格或连续、重复数字段），旧默认密码升级重启时自动轮换并撤销旧会话；内部管理员备注不再下发；外部推送默认校验证书；在线 IP 归属地默认关闭且可在后台开关；后台「协议与隐私」可开关、编辑隐私政策和用户协议并选择前台/后台页脚展示，默认使用内置完整文本，不强制下单勾选；查询页与前台各页页脚同一行显示“返回商城、订单查询、联系我们、隐私政策、用户协议”等可用入口；修复备份导入失败未回滚等问题。
- 1.3.3 修复应用商店审核拒绝项：fnOS 包内置 Docker Compose 不再默认新建 `online-shop_default` 自定义 bridge，改为声明 `external: true` 复用系统已有的 `trim-default` 网络，不额外申请或占用 IP 网段。商城与内置 ClawBot 仍接入同一 `trim-default` 网络并通过服务名通信。独立 Docker 部署使用的根目录 Compose 不属于应用商店包。
- 1.3.2 优化提交订单弹窗的预约时段下拉框：改为与后台一致的自绘浮层下拉，支持鼠标、触屏、键盘（方向键/Home/End/Enter/Esc）、选中高亮、自动避让视口边缘、明暗主题，提交的预约时段值保持不变。
- 1.3.1 修复 IPv4/IPv6 监听设置：IPv4 始终监听 `0.0.0.0`；IPv6 改为单独开关，默认关闭公网 IPv6，开启后为 IPv4+IPv6 双栈，IPv4 不再被关闭。从旧版升级后如需 IPv6，请在安装向导或应用设置中重新选择「开启 IPv6 双栈监听」。
- 1.3.0 新增 Markdown 编辑模式：后台富文本编辑器可在“富文本 / Markdown”间切换，支持标题、加粗、斜体、列表、引用、链接、图片、代码块和表格；粘贴 Markdown 源文也会自动识别并安全转换，前台统一渲染。同步修复纯文本重复转义、换码后复制旧码、预约与商品可售校验、支付归属校验、审计操作人等审计发现的问题。
- 1.2.4 修复订单管理批量确认弹窗：此前“批量确认已付款/批量转处理中/批量标记完成”的确认按钮使用了无效按钮类型，显示为无主色、无边框的纯文字；现在恢复主按钮样式，批量删除继续使用红色危险按钮。
- 1.2.3 修复后台富文本编辑：公告/页脚说明、商品描述、付款提示、下单提示、查询提示不再把 `<p></p>`、`<h3 style="…">` 等整段 HTML 源码显示到前台；前后台统一白名单清洗，粘贴外来富文本时自动去掉 `style`、脚本、事件属性和危险链接，标题等纯文本字段自动剥离混入的 HTML。
- 管理后台为 Vben，首次登录默认进入「使用教程」；侧边栏已改为平铺菜单（仪表盘、订单、商品、分类、首页配置、版权配置、联系方式、收款配置、消息推送、消息通知、限流记录、操作日志、备份迁移等）。
- 消息推送拆分为记录、微信 ClawBot、Gotify、ntfy、邮箱 SMTP、通用 Webhook 独立页签，每个通道有独立启用开关与模板。
- 根目录 Docker Compose 会同时启动 `shop` 和内置 `clawbot` 桥接 sidecar；需要在 `uploads`、`clawbot-data` 保留持久化目录。ClawBot 扫码绑定与排查见后台「消息推送 → 微信 ClawBot」。
- 飞牛 FPK 的安装向导包含使用说明/免责声明确认，卸载向导支持保留数据或删除所有数据；详见 `fnos/README.md`。

---
## 1. 前置条件

- Docker Engine 20.10+（Docker Desktop 也可以）
- Docker Compose v2（命令是 `docker compose`，不是旧的 `docker-compose`）
- 一个可访问的端口，默认 `1688`
- 建议 1GB 以上内存、1GB 以上磁盘空间

检查版本：

```bash
docker --version
docker compose version
```

---

## 2. 获取源码

任选一种：

```bash
git clone https://github.com/itxw168/online-shop-standalone.git
cd online-shop-standalone
```

或从 [Releases](https://github.com/itxw168/online-shop-standalone/releases) 下载源码包并解压。

---

## 3. 配置 `.env`

```bash
cp .env.example .env
```

编辑 `.env`：

```dotenv
# 宿主机访问端口
SHOP_PORT=1688

# 构建用基础镜像；国内拉取慢时改成镜像加速地址
PHP_IMAGE=php:8.3-fpm-alpine

# 使用已发布镜像时改成下面这行；从源码构建则保留 online-shop:local
SHOP_IMAGE=itxw888/online-shop:1.3.5

# 首次启动创建的后台账号（可自定义；2-32 位英文/数字/下划线/短横线）；已有 data/account.php 时不会覆盖
# 密码至少 6 位，只能英文大小写字母+数字+常见英文符号，不能含中文/空格/连续数字或 admin123；留空时生成随机初始密码并打印到首次启动日志
SHOP_ADMIN_USER=admin
SHOP_ADMIN_PASSWORD=
```

> `SHOP_ADMIN_USER` / `SHOP_ADMIN_PASSWORD` 只在第一次启动、`data/account.php` 还不存在时生效。密码至少 6 位，只能使用英文大小写字母、数字和常见英文符号，不能包含中文、空格或 123/321/111 这类连续、重复数字段；留空时首次启动会生成随机密码，请用 `docker compose logs shop` 查看并妥善保存。不能使用 `admin123` 等公开默认口令。

### IPv4 / IPv6 双栈监听

- `SHOP_IPV4_BIND` 只控制 IPv4，默认 `0.0.0.0`，**始终监听，不提供关闭 IPv4 的选项**。旧变量 `SHOP_BIND_IP` 已停用；升级后请改用 `SHOP_IPV4_BIND`，不要把旧环境里的 `SHOP_BIND_IP=::` 带过来。
- `SHOP_IPV6_BIND` 单独控制 IPv6，默认 `::1`：IPv6 只监听本机回环，公网 IPv6 无法访问。
- 需要 IPv6 时把 `SHOP_IPV6_BIND` 改成 `::`，同一个 `SHOP_PORT` 会同时监听 IPv4 和 IPv6，IPv4 仍然正常可用。不要把 `::` 填进 `SHOP_IPV4_BIND`。
- 开启公网 IPv6 后 1688/TCP 可能直接暴露，请先配置 HTTPS 反向代理、防火墙、来源限制和强密码。修改 `.env` 后执行 `docker compose up -d` 重建容器生效。

fnOS 应用设置中的「IPv6 监听方式」做同样的事：默认关闭公网 IPv6；选择「开启 IPv6 双栈监听」后同时保留 IPv4，不会出现只监听 IPv6 导致 IPv4 无法访问的情况。升级旧版本后如仍需 IPv6，请重新开启一次。

---

## 4. 启动

### 方式 A：使用已发布镜像（推荐）

```bash
docker compose pull
docker compose up -d --no-build
```

### 方式 B：从源码构建

```bash
docker compose up -d --build
```

### 方式 C：不使用 Compose，直接 `docker run`

```bash
docker run -d \
  --name online-shop \
  --restart unless-stopped \
  -p 1688:80 \
  -e TZ=Asia/Shanghai \
  -e SHOP_ADMIN_USER=admin \
  -v "$PWD/data:/var/www/html/data" \
  -v "$PWD/secret:/var/www/html/secret" \
  -v "$PWD/uploads:/var/www/html/uploads" \
itxw888/online-shop:1.3.5
```

---

## 5. 访问

- 前台：`http://服务器IP:1688/`
- 后台：`http://服务器IP:1688/manage/`（Vben 后台；旧 `admin.php` 保留）
- 后台账号：`admin`；密码为 `.env` / 环境变量中的 `SHOP_ADMIN_PASSWORD`。若未设置，请查看首次启动日志中的 24 位随机初始密码。

首次启动日志应包含：

```text
shop-init generated secret/config.secret.php
seeded data/shop.json with demo data
created admin account: admin
generated random initial password: <仅未设置 SHOP_ADMIN_PASSWORD 时出现，请立即保存>
```

查看日志：

```bash
docker compose logs -f shop
```

健康状态：

```bash
docker compose ps
```

---

## 6. Compose 文件说明

完整文件在仓库根目录：[docker-compose.yml](../docker-compose.yml)。

核心结构：

```yaml
name: online-shop

services:
  shop:
    build: .
    image: ${SHOP_IMAGE:-online-shop:local}
    container_name: online-shop
    restart: unless-stopped
    ports:
      - "${SHOP_PORT:-1688}:80"
    environment:
      TZ: Asia/Shanghai
      SHOP_ADMIN_USER: ${SHOP_ADMIN_USER:-admin}
      SHOP_ADMIN_PASSWORD: ${SHOP_ADMIN_PASSWORD:-}
    volumes:
      - ./data:/var/www/html/data
      - ./secret:/var/www/html/secret
```

| 配置 | 作用 |
|---|---|
| `ports` | 宿主机端口映射到容器 80；只改左边 |
| `volumes` | `data/` 存配置、订单库、后台账号；`secret/` 存 AES 密钥 |
| `environment` | 首次启动创建管理员账号；`TZ` 固定时区 |
| `image` | 已发布镜像地址；从源码构建时可用本地 tag |
| `build` | 源码构建配置；只拉镜像时用 `--no-build` |

> `data/` 和 `secret/` 必须持久化。删掉它们等于清空商城和密钥。

---

## 7. 数据、备份与恢复

| 路径 | 内容 |
|---|---|
| `data/shop.json` | 商品、页面文案、支付与推送配置（AES 加密） |
| `data/shop.db` | 订单、推送队列、审计日志（SQLite） |
| `data/account.php` | 后台账号与密码哈希 |
| `secret/config.secret.php` | AES-256 密钥 |

备份：

```bash
tar czf online-shop-backup-$(date +%F).tar.gz data secret uploads clawbot-data
```

恢复：

```bash
docker compose down
tar xzf online-shop-backup-2026-01-01.tar.gz
docker compose up -d --no-build
```

注意：

- `secret/` 丢失后，已加密的 `data/shop.json` 无法解密；备份时必须一起备份。
- 不要把 `data/`、`secret/` 提交到 Git，也不要放进公开镜像。

---

## 8. 反向代理与 HTTPS

生产环境建议只暴露 80/443，把 `1688` 收到防火墙后面。

### Nginx

```nginx
server {
    listen 80;
    server_name shop.example.com;

    location / {
        proxy_pass http://127.0.0.1:1688;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

使用以上反向代理时，请在 `.env` 中同时设置 `SHOP_TRUST_PROXY=1`，再把宿主机 `1688` 端口限制为仅本机/代理可访问，避免客户端绕过代理伪造转发头。程序会读取 `X-Forwarded-For` 最后一个有效地址，支持 Nginx `$proxy_add_x_forwarded_for` 追加式配置。FnOS 安装包可在安装向导或应用设置中选择“位于可信反向代理后”。

### Caddy

```caddyfile
shop.example.com {
    reverse_proxy 127.0.0.1:1688
}
```

说明：

- 不需要 WebSocket。
- 反向代理要传 `X-Forwarded-Proto`，后台才能正确判断 HTTPS。
- 容器内 Nginx 已经拒绝访问 `data/`、`secret/`、`inc/`、`cron/`；反向代理不要额外暴露这些目录。
- 公开商城建议开启 HTTPS；后台不要直接裸露在公网，至少加 IP 白名单或 Basic Auth。

---

## 9. 升级

```bash
# 1. 先备份
tar czf online-shop-backup-$(date +%F).tar.gz data secret

# 2. 修改 .env 里的 SHOP_IMAGE 到新版本
#    SHOP_IMAGE=itxw888/online-shop:1.3.5

# 3. 拉取并重建容器
docker compose pull
docker compose up -d --no-build
```

从源码升级：

```bash
git pull
docker compose up -d --build
```

升级不会删除 `data/` 与 `secret/`；如果版本说明要求迁移，按 Release Notes 操作。

---

## 10. 停止与卸载

停止：

```bash
docker compose down
```

停止并删除容器（保留数据）：

```bash
docker compose down
```

彻底删除（**会丢数据，先备份**）：

```bash
docker compose down
rm -rf data secret
```

---

## 11. 飞牛 fnOS

fnOS 用户可以直接安装 `.fpk`：

1. 下载 [online-shop-1.3.5-signed.fpk](https://github.com/itxw168/online-shop-standalone/releases/download/v1.3.5/online-shop-1.3.5-signed.fpk)
2. 打开 fnOS「应用中心 → 手动安装」，选择 `.fpk`
3. 安装后从桌面「在线商城 / 商城后台」进入
4. 数据保存在 `/var/apps/online-shop/var/`

`.fpk` 内部仍然使用 Docker 镜像 `itxw888/online-shop:1.3.5`，所以 NAS 需要能拉取该镜像。

---

## 12. 常见问题

| 问题 | 处理 |
|---|---|
| `docker compose` 命令不存在 | 安装 Compose v2；旧版请用 `docker-compose` 并自行转换 |
| 端口被占用 | 改 `.env` 的 `SHOP_PORT`，再 `docker compose up -d` |
| 拉取镜像失败 | 检查 NAS/VPS 到 Docker Hub 的网络；国内可配置 registry mirror |
| 前台提示「下单功能正在维护中」 | 镜像已内置 `pdo_sqlite`；自建镜像请确认扩展 |
| 后台登录失败 | 确认 `data/account.php` 是否存在；删掉它并重启会按 `.env` 重新生成 |
| 页面 403 | 不要直接访问 `data/`、`secret/`、`inc/`、`cron/`；这些目录本身禁止访问 |
| 时区不对 | 确认 `TZ=Asia/Shanghai`，并重启容器 |
| 推送失败重试不执行 | 容器内后台循环每 30 秒运行 `cron/push_retry.php`；也可手动 `docker compose exec shop php cron/push_retry.php` |
| ARM 设备无法运行 | 当前发布镜像为 `linux/amd64`；ARM 需自行 `docker build` 或使用多架构镜像 |

---

## 13. 安全清单

- [ ] 已为 `admin` 设置仅自己知道的合规初密码（至少 6 位，只含英文/数字/常见英文符号，不含连续或重复数字段，不是 `admin123`）；如使用随机初始密码已从首次日志保存
- [ ] 完整备份 `data/`、`secret/`、`uploads/`、`clawbot-data/`
- [ ] 配置 HTTPS
- [ ] 不要把 `1688` 直接暴露到公网
- [ ] 不要把 `data/`、`secret/` 提交到 Git
- [ ] 定期更新镜像版本，不使用 `latest`
- [ ] 后台路径建议加 IP 白名单或额外认证
