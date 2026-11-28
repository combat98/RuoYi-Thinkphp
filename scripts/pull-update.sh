#!/usr/bin/env bash
# 拉取最新代码并更新后端依赖。
# 前台请分别执行：
#   ./scripts/build-admin-ruoyi.sh
#   ./scripts/build-admin-geeker.sh
#   ./scripts/build-admin-shadcn.sh
# 首次与后续拉取共用：默认 composer install；加 --update 才升级依赖版本。
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

COMPOSER_UPDATE=0
SKIP_PULL=0

usage() {
  cat <<'EOF'
用法: scripts/pull-update.sh [选项]

  --update        后端执行 composer update（默认 composer install）
  --skip-pull     跳过 git pull，只更新后端依赖
  -h, --help      显示帮助

前台构建（各自独立脚本）:
  ./scripts/build-admin-ruoyi.sh
  ./scripts/build-admin-geeker.sh
  ./scripts/build-admin-shadcn.sh

示例:
  ./scripts/pull-update.sh
  ./scripts/pull-update.sh --update
  ./scripts/pull-update.sh && ./scripts/build-admin-ruoyi.sh
EOF
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --update)
      COMPOSER_UPDATE=1
      shift
      ;;
    --skip-pull)
      SKIP_PULL=1
      shift
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "未知参数: $1" >&2
      usage >&2
      exit 1
      ;;
  esac
done

log() {
  printf '\n==> %s\n' "$*"
}

if [[ "$SKIP_PULL" -eq 0 ]]; then
  log "拉取代码"
  git pull --ff-only
else
  log "跳过 git pull"
fi

log "更新后端依赖"
if [[ ! -f backend/composer.json ]]; then
  echo "缺少 backend/composer.json" >&2
  exit 1
fi
if [[ "$COMPOSER_UPDATE" -eq 1 ]]; then
  # 二次/主动升级：按 composer.json 刷新 lock 与 vendor
  (cd backend && composer update --no-interaction)
else
  # 常规拉取：按 lock 安装，已有 vendor 时只补齐变更
  (cd backend && composer install --no-interaction)
fi

log "后端依赖完成；前台请按需执行 build-admin-*.sh"
