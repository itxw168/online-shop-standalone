# 在线商城 · 独立服务站

自托管在线商城，适合个人服务者、小微团队、NAS 与 VPS 自行部署。镜像基于 PHP 8.3 + SQLite，当前版本 `1.3.5`（linux/amd64）。

管理后台（中后台）基于开源项目 [Vue Vben Admin](https://github.com/vbenjs/vue-vben-admin) 构建，仓库地址：<https://github.com/vbenjs/vue-vben-admin>。

## 主要功能

- **前台**：商品与分类展示、多选下单、立即下单/提前预约、微信/支付宝收款码、订单查询、深色主题与响应式页面。
- **订单查询**：必须同时填写订单号与下单手机号/微信号；自动填入本机最近订单号，并可从下拉框选择其他本机订单。
- **后台**：订单、商品、分类、收款、限流记录、操作日志、备份迁移、富文本/Markdown 编辑、使用教程。
- **消息推送**：支持微信 ClawBot、Gotify、ntfy、邮箱 SMTP、通用 Webhook，可独立启停、配置模板、测试并查看重试日志。
- **协议与隐私**：后台「协议与隐私」可开关、编辑《隐私政策》《用户协议》，并选择在前台/后台页脚展示；默认文本已内置。
- **安全**：管理员改密后其他旧登录失效；在线 IP 归属地查询默认关闭并可在后台开关；外部服务请求默认校验 TLS 证书。

## 1.3.5 更新

- 修复旧版本直接覆盖升级时，新版安装前校验错误要求旧版不存在的安装向导字段而失败的问题。
- 旧版用户可直接升级到 1.3.5，无需卸载重装，原有数据、订单和配置继续保留。

## 1.3.4 更新

- 付款窗口改版：收款码/付款备注码与订单信息分栏展示，倒计时、金额与操作按钮布局更紧凑，电脑和手机均更清晰。
- 订单查询改为订单号 + 手机号/微信号，自动填入本机最近订单号并支持多选。
- 后台新增「协议与隐私」管理；管理员账号与初始密码由安装向导设置，旧默认密码停用。
- 修复订单信息展示、备份导入、支付方式、预约时段和后台操作相关问题。

## 快速部署

### 商城 + 微信 ClawBot（推荐，Docker Compose）

`itxw888/online-shop` 是商城主程序，不内置 ClawBot。需要微信 ClawBot 接收订单推送时，必须同时部署配套容器 `itxw888/online-shop-clawbot:1.0.2`；两者放在同一个 Compose 网络中，ClawBot 的服务名必须为 `clawbot`。

```yaml
services:
  shop:
    image: itxw888/online-shop:1.3.5
    container_name: online-shop
    restart: unless-stopped
    ports:
      - "1688:80"
    environment:
      TZ: Asia/Shanghai
      SHOP_ADMIN_USER: admin
      # SHOP_ADMIN_PASSWORD: 可选；留空则首次启动随机生成，请在日志查看
    volumes:
      - ./data:/var/www/html/data
      - ./secret:/var/www/html/secret
      - ./uploads:/var/www/html/uploads
    depends_on:
      - clawbot

  clawbot:
    image: itxw888/online-shop-clawbot:1.0.2
    container_name: online-shop-clawbot
    restart: unless-stopped
    environment:
      TZ: Asia/Shanghai
      WEIXIN_CLAWBOT_BRIDGE_STATE_DIR: /data
    volumes:
      - ./clawbot-data:/data
```

保存为 `docker-compose.yml` 后执行 `docker compose up -d`。ClawBot 容器不需要对外映射端口；请在后台「消息推送 → 微信 ClawBot」生成二维码并扫码绑定。默认桥接地址为 `http://clawbot:3200`，请勿把 3200 端口暴露到公网。其他推送通道不需要此配套容器。

仓库根目录的 `docker-compose.yml` 已包含 `shop` 与 `clawbot` 两个服务；克隆源码后也可以执行 `docker compose up -d --build` 一起构建启动。完整源码与教程：<https://github.com/itxw168/online-shop-standalone>。

### 只运行商城主镜像

不需要微信 ClawBot 推送时，可以只部署 `itxw888/online-shop:1.3.5`，并挂载 `data`、`secret`、`uploads` 三个目录：

```bash
docker run -d --name online-shop --restart unless-stopped \
  -p 1688:80 -e TZ=Asia/Shanghai \
  -v "$PWD/data:/var/www/html/data" \
  -v "$PWD/secret:/var/www/html/secret" \
  -v "$PWD/uploads:/var/www/html/uploads" \
  itxw888/online-shop:1.3.5
```

- 前台：`http://服务器IP:1688/`
- 后台：`http://服务器IP:1688/manage/`

### 首次启动查看管理员账号与密码

首次启动仅创建一次管理员账号。**未设置 `SHOP_ADMIN_USER` 时登录账号为 `admin`；未设置 `SHOP_ADMIN_PASSWORD` 时会生成随机初始密码。**

```bash
# 使用 docker compose 时
docker compose logs shop | grep -E "created admin account|generated random administrator password|legacy default admin"
# 使用 docker run 时
docker logs online-shop | grep -E "created admin account|generated random administrator password|legacy default admin"
```

日志中的 `created admin account: ...` 是管理员登录账号，`generated random administrator password: ...` 是随机初始密码，请立即保存。若已在启动前设置 `SHOP_ADMIN_PASSWORD`，则使用你设置的密码（至少 6 位，只允许英文字母、数字和常见英文符号，不能包含中文、空格或 123/321/111 这类连续、重复数字段）。已存在 `data/account.php` 时不会覆盖账号密码。

旧版本遗留的公开默认密码会在启动时自动停用/轮换，升级重启后如无法登录请查看首次启动日志。生产环境请通过 HTTPS 反向代理访问并限制后台入口。

## 数据与备份

| 挂载目录 | 内容 |
|---|---|
| `./data/` | `shop.json` 配置、`shop.db` 订单库、管理员账号 |
| `./secret/` | AES 配置加密密钥 |
| `./uploads/` | 商品图、品牌图等上传文件 |
| `./clawbot-data/` | 微信 ClawBot 桥接登录态（仅配套容器使用） |

完整备份请同时保留以上目录。升级前请备份，并固定镜像版本标签，避免使用 `latest`。
