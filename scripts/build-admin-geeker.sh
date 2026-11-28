#!/usr/bin/env bash
# 安装并构建 Geeker 后台（admin-geeker）：使用 pnpm 锁文件，生产构建为 build:pro。
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIR="$ROOT/admin-geeker"

if [[ ! -f "$DIR/package.json" ]]; then
  echo "缺少 $DIR/package.json" >&2
  exit 1
fi

cd "$DIR"
echo "==> 安装 admin-geeker 依赖"
if command -v pnpm >/dev/null 2>&1; then
  pnpm install --frozen-lockfile
else
  npx pnpm install --frozen-lockfile
fi

echo "==> 构建 admin-geeker (build:pro)"
if command -v pnpm >/dev/null 2>&1; then
  pnpm run build:pro
else
  npx pnpm run build:pro
fi
echo "==> admin-geeker 完成"
