# admin-vben

> Standalone frontend scaffold extracted from [vue-vben-admin](https://github.com/vbenjs/vue-vben-admin) via [create-vben-admin](https://github.com/379949990/create-vben-admin).

[中文 README](./README.md)

## Overview

| Field             | Value                                  |
| ----------------- | -------------------------------------- |
| UI template       | `web-antd` (Ant Design Vue) |
| upstream ref      | `v5.7.0`                              |
| create-vben-admin | `1.0.1`           |

This repo uses a **flat layout**: application code lives at the repository root; required upstream workspace packages are kept under `packages/` and `internal/` and usually do not need edits.

## Quick start

```bash
pnpm install   # skip if already done during create-vben-admin
pnpm dev
```

The dev server port is controlled by `VITE_PORT` in `.env.development` (currently **5666**). Always follow the URL printed in your terminal.

## Scripts

| Command          | Description              |
| ---------------- | ------------------------ |
| `pnpm dev`       | Development server       |
| `pnpm build`     | Production build         |
| `pnpm preview`   | Preview production build |
| `pnpm typecheck` | TypeScript check         |



## Mock server (not included)

`apps/backend-mock` was **not** copied. Use a real backend in development, or import the OpenAPI reference below into Apifox / Postman.

- `VITE_NITRO_MOCK=false` in `.env.development` (already set)
- API prefix: `VITE_GLOB_API_URL` (default `/api`) — point Vite proxy or your gateway to your service

## API reference (OpenAPI)

An **OpenAPI 3.0** route inventory was generated from upstream `backend-mock` (reference only, no handler code):

- File: [`docs\mock-api.openapi.json`](./docs\mock-api.openapi.json)
- Default mock base URL: **http://localhost:5320/api**

Import into Apifox: Project settings → Import → OpenAPI → select the JSON file.

## Notes

- Other `apps/web-*` templates from upstream are not copied.
- To refresh the vben baseline, re-run create-vben-admin with a newer upstream ref or merge upstream changes manually.
- For further upstream slimming, see the [official Vben thin guide](https://doc.vben.pro/guide/introduction/thin.html) (unrelated to mock removal).

## Links

- [Vben Admin docs](https://doc.vben.pro/)
- [vue-vben-admin](https://github.com/vbenjs/vue-vben-admin)
- [create-vben-admin](https://github.com/379949990/create-vben-admin)

## License

MIT (application code follows upstream and create-vben-admin generation notes; see file headers where applicable.)
