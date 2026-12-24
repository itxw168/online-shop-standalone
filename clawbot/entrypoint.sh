#!/bin/sh
set -eu
cat /opt/bun-parts/bun.part-* > /tmp/bun
chmod 0755 /tmp/bun
exec /tmp/bun run /app/node_modules/weixin-clawbot-bridge/src/cli/index.ts start --adapter echo --port 3200
