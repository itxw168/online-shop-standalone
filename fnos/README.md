# 在线商城 · 飞牛 fnOS 应用包

本目录是可直接用 `fnpack` 构建的 Docker 应用工程，安装后由 fnOS 应用中心管理容器生命周期。

## 结构

| 路径 | 作用 |
|---|---|
| `manifest` | 应用元数据（名称、版本、平台、端口、桌面入口） |
| `config/privilege` | 包运行身份（容器应用保持 package 最小权限） |
| `config/resource` | 声明 Docker Compose 项目目录 |
| `cmd/main` | 启动/停止/状态检查；`status` 用 `docker inspect` 判断容器 |
| `app/docker/docker-compose.yaml` | 容器编排、端口、数据卷；包含 `clawbot` 内置桥接 sidecar |
| `wizard/` | 安装使用说明/免责声明确认、卸载保留或删除数据向导 |
| `cmd/` | 生命周期脚本；`install_init` 校验同意，`uninstall_callback` 执行数据清理 |
| `app/ui/config` | 桌面入口（前台 / 后台）与图标 |
| `ICON.PNG` / `ICON_256.PNG` | 应用中心图标（64×64 / 256×256） |

## 构建

1. 安装 [fnpack](https://developer.fnnas.com/docs/cli/fnpack/)，确保 `fnpack` 在 `PATH` 中。
2. 在 `fnos/` 目录执行：

```bash
chmod +x build.sh
./build.sh
```

产物为当前目录下的 `.fpk`。`build.sh` 会检查必需文件并给 `cmd/main` 加执行权限。

## 安装前必须做的一件事：准备镜像

`.fpk` 不包含镜像，安装时由 Docker 从仓库拉取。默认镜像地址为：

```yaml
image: ${SHOP_IMAGE:-itxw888/online-shop:1.3.5}
```

请先在你的仓库构建并推送镜像：

```bash
docker build -t itxw888/online-shop:1.3.5 .
docker push itxw888/online-shop:1.3.5
```

当前 `itxw888/online-shop:1.3.5` 已推送。Docker Hub 新仓库若为私有，fnOS 匿名拉取会失败，请在 Docker Hub 仓库 **Settings → Visibility** 设为 **Public**。

然后修改 `app/docker/docker-compose.yaml` 中的 `image`，再重新 `./build.sh`。当前 `manifest` 为 `platform=x86`，镜像只需 `linux/amd64`；如果要在 ARM 设备安装，需构建 `linux/arm64` 镜像，并把 `manifest` 改为 `platform=all`。

## 端口监听与 IPv6

安装向导和应用设置（`wizard/config`）中的 `wizard_ipv6_bind` 只控制 IPv6，**IPv4 始终监听 `0.0.0.0`，不会因开启 IPv6 被关闭**：

- **关闭公网 IPv6（默认，推荐）**：IPv4 监听 `0.0.0.0:${TRIM_SERVICE_PORT}`；IPv6 只绑定本机回环 `[::1]:${TRIM_SERVICE_PORT}`，公网 IPv6 无法访问。
- **开启 IPv6 双栈监听（风险自担）**：同时监听 IPv4 `0.0.0.0:${TRIM_SERVICE_PORT}` 与 IPv6 `[::]:${TRIM_SERVICE_PORT}`，IPv4 和 IPv6 都能访问，适合双公网环境。公网 1688/TCP 可能直接暴露，开启前请配置 HTTPS 反向代理、防火墙、来源限制和强密码；保存设置后需重启应用生效。

升级自 1.3.0 及更早版本后，如之前启用了 IPv6，请在应用设置中重新选择「开启 IPv6 双栈监听」；IPv4 会保持可用。

根目录 `docker-compose.yml` 使用 `SHOP_IPV4_BIND`（IPv4，默认 `0.0.0.0`）和 `SHOP_IPV6_BIND`（IPv6，默认 `::1` 仅本机回环；设为 `::` 开启 IPv4+IPv6 双栈）。不要把 `::` 填进 `SHOP_IPV4_BIND`。旧变量 `SHOP_BIND_IP` 已停用，避免旧值 `::` 在升级后导致只监听 IPv6；如旧 `.env` 有该变量请改用新变量。

## Docker 网络

fnOS 安装包内的 `app/docker/docker-compose.yaml` 将默认网络声明为外部网络 `trim-default`（`name: trim-default`、`external: true`），与系统已有网络复用，不新建 `online-shop_default` 自定义 bridge，也不额外申请 IP 网段。`shop` 与内置 `clawbot` 容器都接入该网络，仍可通过服务名互相访问。

根目录 `docker-compose.yml` 供脱离 fnOS 的通用 Docker 独立部署使用，默认由 Docker Compose 创建项目专用网络；它不是应用商店 FPK 的内置 Compose，提交商店的包只使用上面的 `trim-default` 配置。
## 安装与访问

1. 打开 fnOS 应用中心 → 手动安装 → 选择 `.fpk`。
2. 安装完成后从桌面入口打开「在线商城」。
3. 默认端口 `1688`；前台 `http://NAS地址:1688/`，后台 `http://NAS地址:1688/manage/`（Vben 后台；旧 `admin.php` 保留兼容）。
4. 后台登录账号为安装向导中填写的管理员账号（输入框默认预填 `admin`，可改成自己的登录名，2-32 位英文字母/数字/下划线/短横线）；初始密码为安装向导中设置的密码（至少 6 位，只允许英文大小写字母、数字、常见英文符号，不能包含中文、空格或 123/321/111 等连续、重复数字段）。请在首次登录后再次修改并妥善保管。旧版 `admin123` 会在容器重启时自动轮换/禁用，未保留新密码时查看首次启动日志。

## 数据位置

| 路径 | 内容 |
|---|---|
| `/var/apps/online-shop/var/data/` | `shop.json`、`shop.db`、`account.php` |
| `/var/apps/online-shop/var/secret/` | `config.secret.php`（AES 密钥） |
| `/var/apps/online-shop/var/uploads/` | 商品图片、品牌 Logo/favicon 等上传文件 |
| `/var/apps/online-shop/var/clawbot/` | 微信 ClawBot 桥接登录态（不要公开） |

升级默认保留数据和上传图片；重装前请自行备份。卸载时按向导选择保留或删除全部数据。不要在容器运行中直接改数据目录里的文件。ClawBot 登录态保存在 `clawbot` 目录，不需要在后台手工配置桥接地址，默认使用同 Compose 内的 `http://clawbot:3200`。

1.3.5 修复 1.3.4 新增的安装前校验误拦旧版升级的问题：升级流程或已有旧数据时不要求旧版不存在的安装向导字段。旧版可直接覆盖升级到 1.3.5，不需要卸载重装；已有订单、配置、图片和已修改的管理员密码保留（仍使用旧默认 `admin123` 的账号按既有安全策略轮换，请查看首次启动日志）。

## 已知限制

- 必须能访问镜像仓库；离线安装需要自行把镜像导入 NAS 的 Docker。
- 应用中心入口使用独立端口，不走 fnOS 统一网关。公开商城需要域名/HTTPS 时，请在 NAS 反向代理或路由器上配置。
- 安装时会显示使用说明与免责声明；必须选择「我已阅读并同意」后才能继续，并在安装向导填写管理员登录账号与初始密码。升级时如检测到旧版 `admin123`，容器启动会禁用它并轮换为安装向导提供的密码；若向导未保留密码则生成随机密码并打印到首次启动日志（`docker logs online-shop`）。升级保留已有账号名，不会按向导账号改名。
- 后台「协议与隐私」可分别开关并编辑《隐私政策》《用户协议》，默认使用内置完整文本；可选择在前台页脚和/或管理后台页脚展示，不强制下单勾选。请站长按实际运营主体、联系方式、业务和地区法律审阅补充。后台「限流记录 → 在线 IP 归属地查询」可开关在线 IP 归属地（默认关闭）；如开启或配置第三方推送，应履行告知义务。
- 卸载向导可选择「保留数据并卸载」或「删除所有数据并卸载」；删除不可恢复，建议卸载前备份。

## 签名

`fnos/build.sh` 默认在未设置 `FNOS_KEY` / `FNOS_CERT` 时生成 unsigned 包，仅用于本地调试，**不能上架**。正式发布前先在飞牛开发者后台导入开发者证书，然后：

```bash
FNOS_KEY=/path/to/developer.key FNOS_CERT=/path/to/developer.crt ./build.sh
```

## 发布前确认

- `manifest` 的 `maintainer_url` 指向 `https://github.com/itxw168/`，`distributor_url` 指向 `https://www.itxw.cc/`；如账号或官网变化请同步修改。
- `app/docker/docker-compose.yaml` 默认指向 `itxw888/online-shop:1.3.5`；如果你的 Docker Hub 账号不同，请改这里。
- `manifest` 的 `version`、镜像 tag、`changelog` 三处版本号要一致。

## 上架前检查

- [ ] 镜像已推送到公共/可登录仓库，tag 固定且不可变
- [ ] `manifest` 的 `version` 与镜像 tag 一致
- [ ] `platform=x86` 时只需验证 x86；改为 `platform=all` 时，镜像必须同时支持 amd64 / arm64
- [ ] `.fpk` 已用开发者证书签名（不是 `--nosign`）
- [ ] 在对应架构真机安装一次，验证前台、后台、下单、查询、升级
- [ ] 卸载/重装后数据仍保留
- [ ] 初始密码不是 `admin123`（全新安装由安装向导强制设置；旧版默认密码会在容器重启时自动轮换，必要时查看启动日志）
- [ ] 前台隐私政策/用户协议已按实际经营者补充，第三方推送/IP 归属地设置已核对
- [ ] 应用中心要求：最终 `.fpk`、图标、真实截图、测试说明

参考：

- [应用框架](https://developer.fnnas.com/docs/core-concepts/framework/)
- [Manifest](https://developer.fnnas.com/docs/core-concepts/manifest/)
- [Docker 应用案例](https://developer.fnnas.com/docs/examples/docker/)
- [统一网关](https://developer.fnnas.com/docs/core-concepts/gateway-registration/)
