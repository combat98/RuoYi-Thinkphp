#!/usr/bin/env bash
# 安装并构建 Shadcn Vue 后台（admin-shadcn）：使用 pnpm 锁文件，构建脚本为 build。
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIR="$ROOT/admin-shadcn"

if [[ ! -f "$DIR/package.json" ]]; then
  echo "缺少 $DIR/package.json" >&2
  exit 1
fi

cd "$DIR"
echo "==> 安装 admin-shadcn 依赖"
if command -v pnpm >/dev/null 2>&1; then
  pnpm install --frozen-lockfile
else
  npx pnpm install --frozen-lockfile
fi

echo "==> 构建 admin-shadcn"
if command -v pnpm >/dev/null 2>&1; then
  pnpm run build
else
  npx pnpm run build
fi
echo "==> admin-shadcn 完成"
