#!/usr/bin/env bash
# 安装并构建若依后台（admin-ruoyi）：无锁文件时用 npm install，构建脚本为 build。
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
DIR="$ROOT/admin-ruoyi"

if [[ ! -f "$DIR/package.json" ]]; then
  echo "缺少 $DIR/package.json" >&2
  exit 1
fi

cd "$DIR"
echo "==> 安装 admin-ruoyi 依赖"
if [[ -f package-lock.json ]]; then
  npm ci
else
  npm install
fi

echo "==> 构建 admin-ruoyi"
npm run build
echo "==> admin-ruoyi 完成"
