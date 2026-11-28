#!/usr/bin/env bash
# 宝塔 Git Webhook 部署钩子：代码已由面板同步后执行本脚本。
# 用法（宝塔「Git 管理 → 仓库 → 脚本」示例）:
#   bash scripts/bt-deploy.sh
#   ADMIN=ruoyi bash scripts/bt-deploy.sh
#   ADMIN=geeker bash scripts/bt-deploy.sh
#   ADMIN=shadcn bash scripts/bt-deploy.sh
#   ADMIN=none bash scripts/bt-deploy.sh   # 只更新后端依赖，不构建前台
set -euo pipefail

ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

# 默认构建经典若依前台；按站点实际使用的管理端改 ADMIN
ADMIN="${ADMIN:-ruoyi}"

log() {
  printf '\n==> [%s] %s\n' "$(date '+%F %T')" "$*"
}

log "仓库目录: $ROOT"
log "构建目标: ADMIN=$ADMIN"

# 按 lock 安装后端依赖（不升级版本，避免生产漂移）
if [[ -f backend/composer.json ]]; then
  log "composer install"
  (cd backend && composer install --no-interaction --prefer-dist --optimize-autoloader)
else
  echo "缺少 backend/composer.json" >&2
  exit 1
fi

# 清理 ThinkPHP 运行时缓存（保留 .env / 上传目录）
if [[ -d backend/runtime ]]; then
  log "清理 runtime 缓存"
  find backend/runtime -mindepth 1 -maxdepth 1 \
    ! -name '.gitignore' \
    ! -name 'storage' \
    -exec rm -rf {} +
fi

case "$ADMIN" in
  ruoyi)
    bash "$ROOT/scripts/build-admin-ruoyi.sh"
    ;;
  geeker)
    bash "$ROOT/scripts/build-admin-geeker.sh"
    ;;
  shadcn)
    bash "$ROOT/scripts/build-admin-shadcn.sh"
    ;;
  none|"")
    log "跳过前台构建"
    ;;
  *)
    echo "未知 ADMIN=$ADMIN（支持: ruoyi | geeker | shadcn | none）" >&2
    exit 1
    ;;
esac

log "部署完成"
