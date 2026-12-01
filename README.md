# RuoYi-ThinkPHP

若依管理系统的 ThinkPHP 8 版本：一套后端 + 三套 Vue3 管理后台 + 微信小程序。

- 后端：ThinkPHP 8 / MySQL 或 PostgreSQL / JWT / RBAC
- 管理端：`admin-ruoyi`（经典若依）、`admin-geeker`（Geeker Admin）、`admin-shadcn`（Shadcn Vue）
- 小程序：`miniprogram`（原生）与 `mobile-uniapp`（UniApp），用户表为独立 `mp_user`

默认管理员：`admin` / `admin123`（上线前务必修改）。

## 界面预览

三套管理端各截取：登录、首页、用户管理；另附原生小程序与 UniApp H5 登录页。

### 1. admin-ruoyi（经典若依 · 5173）

登录入口：http://localhost:5173/login?redirect=/index

**登录**

![ruoyi-login](docs/screenshots/ui-ruoyi-login.png)

**首页**

![ruoyi-home](docs/screenshots/ui-ruoyi-home.png)

**用户管理**

![ruoyi-user](docs/screenshots/ui-ruoyi-user.png)

### 2. admin-geeker（Geeker Admin · 5175）

**登录**

![geeker-login](docs/screenshots/ui-geeker-login.png)

**首页**

![geeker-home](docs/screenshots/ui-geeker-home.png)

**用户管理**

![geeker-user](docs/screenshots/ui-geeker-user.png)

### 3. admin-shadcn（Shadcn Vue · 5176）

**登录**

![shadcn-login](docs/screenshots/ui-shadcn-login.png)

**首页**

![shadcn-home](docs/screenshots/ui-shadcn-home.png)

**用户管理**

![shadcn-user](docs/screenshots/ui-shadcn-user.png)

### 4. 原生微信小程序（miniprogram）

微信开发者工具打开 `miniprogram/`，对接后端 `/mp` 接口。

**登录**

![mp-login](docs/screenshots/ui-mp-login.png)

**首页**

![mp-home](docs/screenshots/ui-mp-home.png)

**我的**

![mp-profile](docs/screenshots/ui-mp-profile.png)

### 5. UniApp H5（mobile-uniapp）

H5 登录入口示例：http://localhost:5173/login?redirect=/index（端口以实际 `npm run dev:h5` 为准；与 admin-ruoyi 并行时请错开端口）

**登录**

![uniapp-login](docs/screenshots/ui-uniapp-login.png)

## 目录结构

```text
RuoYi-Thinkphp/
├── backend/          # ThinkPHP 后端（站点根目录 public/）
├── admin-ruoyi/      # 若依 Vue3 后台
├── admin-geeker/     # Geeker Admin 后台
├── admin-shadcn/     # Shadcn Vue 后台
├── miniprogram/      # 原生微信小程序
├── mobile-uniapp/    # UniApp 小程序
├── docs/screenshots/ # README 截图
└── scripts/          # 拉取更新与构建脚本
```

## 环境要求

- PHP >= 8.2（扩展：`mbstring`、`openssl`、`gd`、`fileinfo`、`curl`、`zip`、`dom`、`xml`）
- Composer 2，数据库可选 MySQL 8（`pdo_mysql`）或 PostgreSQL 15+（`pdo_pgsql`）
- Node.js 22 LTS（前端构建）；`admin-geeker` / `admin-shadcn` 推荐 pnpm
- 可选 Redis；本地可用 `CACHE_DRIVER=file`

## 本地运行

以下命令均从仓库根目录理解；进入子目录时会写明 `cd`。

### 1. 数据库

**MySQL**

```bash
mysql -h 127.0.0.1 -P 3306 -u root -p -e 'CREATE DATABASE IF NOT EXISTS `ry-thinkphp` DEFAULT CHARACTER SET utf8mb4;'
mysql -h 127.0.0.1 -P 3306 -u root -p ry-thinkphp < backend/sql/ry_20260417.sql
```

**PostgreSQL**

```bash
createdb -h 127.0.0.1 -p 5432 -U postgres -E UTF8 ry_thinkphp
psql -h 127.0.0.1 -p 5432 -U postgres -d ry_thinkphp -v ON_ERROR_STOP=1 -f backend/sql/ruoyi_postgresql.sql
```

PostgreSQL 对应的 `backend/.env` 配置如下。若原配置显式设置了 `DB_DRIVER`，将其改为 `pgsql` 或移除该行。

```dotenv
DB_TYPE = pgsql
DB_HOST = 127.0.0.1
DB_PORT = 5432
DB_NAME = ry_thinkphp
DB_USER = postgres
DB_PASS = 替换为数据库密码
DB_CHARSET = utf8
DB_PREFIX =
```

全量 SQL 仅用于空库。PostgreSQL 脚本一次导入即可安装后台、小程序和业务模块。MySQL 新库及两种数据库的已有库，在安装依赖并配置 `.env` 后运行以下升级命令。已有 MySQL 数据需要单独迁移。

```bash
cd backend && php think db:upgrade
```

### 2. 后端（8080）

```bash
cd backend
[ -f .env ] || cp .example.env .env
composer install
```

编辑 `backend/.env`：填好 `DB_*`、`JWT_SECRET`。本地可设：

```dotenv
APP_DEBUG = true
APP_ENV = local
CACHE_DRIVER = file
CAPTCHA_ENABLED = false
CORS_ORIGINS = http://localhost:5173,http://127.0.0.1:5173,http://localhost:5175,http://127.0.0.1:5175,http://localhost:5176,http://127.0.0.1:5176
```

生成密钥：

```bash
php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

启动：

```bash
php think run -p 8080
```

校验：

```bash
curl http://127.0.0.1:8080/captchaImage
```

### 3. 三套管理端（任选 / 可并行）

| 项目 | 端口 | 启动 |
| --- | --- | --- |
| admin-ruoyi | http://localhost:5173 | `cd admin-ruoyi && npm ci && npm run dev -- --port 5173 --strictPort` |
| admin-geeker | http://localhost:5175 | `cd admin-geeker && pnpm install && VITE_PORT=5175 pnpm run dev` |
| admin-shadcn | http://localhost:5176 | `cd admin-shadcn && pnpm install && pnpm run dev -- --port 5176 --strictPort` |

开发代理统一把 `/dev-api` 转到 `http://127.0.0.1:8080`。登录账号：`admin` / `admin123`。

### 4. 小程序

**原生小程序：**

```bash
cd miniprogram
npm ci
npm run build:npm
```

用微信开发者工具导入仓库里的 `miniprogram/` 目录。接口地址在 `miniprogram/miniprogram/utils/config.js`：

- `DEV_BASE_URL` / `PROD_BASE_URL`
- `CURRENT_ENV = 'develop' | 'release'`（手动切换）

**UniApp：**

```bash
# HBuilderX 打开 mobile-uniapp/
# 接口配置：mobile-uniapp/config/index.js（同样用 CURRENT_ENV 切换开发/正式）
```

后端需配置 `WECHAT_MP_APPID`、`WECHAT_MP_SECRET`；本地联调可关域名校验。真机勿用手机自己的 `127.0.0.1`。

## 生产构建（摘要）

```bash
./scripts/pull-update.sh
./scripts/build-admin-ruoyi.sh    # 或 geeker / shadcn
```

推荐 HTTPS 同域：

- 后台静态：`https://admin.example.com/`
- 接口：`https://admin.example.com/prod-api/`（Nginx 去掉前缀反代到 PHP-FPM）
- 上传：`https://admin.example.com/storage/`

**Gitee + 宝塔自动部署**（Git 创建站点 + WebHook 推送构建）：见 [docs/deploy-gitee-bt.md](docs/deploy-gitee-bt.md)，钩子脚本 `scripts/bt-deploy.sh`。

日常开发以「本地运行」为准。小程序细节见 [miniprogram/README.md](miniprogram/README.md)；安全说明见 [SECURITY.md](SECURITY.md)（若仓库中存在）。

## 常见问题

- **数据库连不上**：核对 `backend/.env` 的 `DB_*`
- **前端请求失败**：确认后端 8080 已启动，Vite 代理指向正确
- **跨域**：把前端源写入 `CORS_ORIGINS`（直连后端时）；走 `/dev-api` 代理一般不需改
- **默认密码被拒**：非 local 环境禁止默认密码，先改管理员密码
- **小程序组件缺失**：在外层 `miniprogram` 执行 `npm ci && npm run build:npm` 后重新编译

## 许可证

- 本仓库默认 [MIT](LICENSE)
- 基于 [RuoYi-Vue](https://gitee.com/y_project/RuoYi-Vue)、[ThinkPHP](https://www.thinkphp.cn/) 等，见 [NOTICE](NOTICE)
