# admin-vben

> 由 [create-vben-admin](https://github.com/379949990/create-vben-admin) 从 [vue-vben-admin](https://github.com/vbenjs/vue-vben-admin) 提取生成的独立前端工程。

[English README](./README.en.md)

## 概览

| 项                | 值                                      |
| ----------------- | --------------------------------------- |
| UI 模板           | `web-antd`（Ant Design Vue） |
| upstream ref      | `v5.7.0`                               |
| create-vben-admin | `1.0.1`            |

本仓库采用 **扁平布局**：业务代码在仓库根目录；构建所需的 upstream workspace 包保留在 `packages/` 与 `internal/` 中，一般无需修改。

## 快速开始

```bash
pnpm install   # 若生成时已完成可跳过
pnpm dev
```

开发服务器端口由根目录 `.env.development` 中的 `VITE_PORT` 控制（当前为 **5666**）。请以终端实际输出为准。

## 常用命令

| 命令             | 说明                |
| ---------------- | ------------------- |
| `pnpm dev`       | 开发模式            |
| `pnpm build`     | 生产构建            |
| `pnpm preview`   | 预览构建产物        |
| `pnpm typecheck` | TypeScript 类型检查 |



## Mock 服务（未包含）

生成时 **未包含** `apps/backend-mock`。本地开发请对接真实后端，或使用 Apifox / Postman 等导入下方 OpenAPI 参考文档自建 Mock。

- `.env.development` 中 `VITE_NITRO_MOCK=false`（已写入）
- 接口前缀：`VITE_GLOB_API_URL`（默认 `/api`）— 需在 Vite 代理或网关指向你的服务

## API 参考（OpenAPI）

已从 upstream `backend-mock` 路由生成 **OpenAPI 3.0** 清单（仅作接口参考，不含 handler 实现）：

- 文件：[`docs\mock-api.openapi.json`](./docs\mock-api.openapi.json)
- 默认 Mock 基址：**http://localhost:5320/api**

导入 Apifox：项目设置 → 导入 → OpenAPI → 选择上述 JSON 文件。

## 其他说明

- 未选中的其他 `apps/web-*` 模板不会出现在本仓库。
- 需要更新 vben 基线时，可使用 create-vben-admin 指定新的 upstream ref 重新生成，或手动合并 upstream 变更。
- 若需进一步裁剪 upstream 能力，可参考 [Vben 官方项目精简说明](https://doc.vben.pro/guide/introduction/thin.html)（与 Mock 移除无关）。

## 链接

- [Vben Admin 文档](https://doc.vben.pro/)
- [vue-vben-admin](https://github.com/vbenjs/vue-vben-admin)
- [create-vben-admin](https://github.com/379949990/create-vben-admin)

## License

MIT（应用代码遵循 upstream 与 create-vben-admin 生成说明；详见各文件头注释。）
