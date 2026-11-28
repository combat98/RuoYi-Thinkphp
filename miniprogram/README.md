# RuoYi ThinkPHP 微信小程序：配置、运行与发布

微信小程序代码来自 Laravel 版本，后端已适配 ThinkPHP，使用独立 `mp_user` 表和 `/mp/*` 接口。当前已实现微信登录、昵称修改、头像上传、微信手机号绑定、个人中心、退出，以及管理后台的小程序用户查询、编辑、停用和删除。

后端、数据库与 Nginx 的完整部署步骤见 [项目 README](../README.md)。本文件重点解释小程序端怎么配置和发布。

## 一、哪些文件需要配置

- **后端 `backend/.env`**：MySQL、Redis、JWT、小程序 AppID/AppSecret 和模拟登录开关。
- **当前目录 `project.config.json`**：开发者工具使用的 `appid`。开源仓库默认为占位值 `touristappid`，本地请改成自己的 AppID，并与后端 `WECHAT_MP_APPID` 一致。

- **当前目录 `miniprogram/utils/config.ts`**：小程序请求的 `baseUrl`。
- **当前目录 `package.json`**：TDesign 依赖及构建、类型检查命令；无需为部署修改依赖版本。

这里的“当前目录”指仓库的外层 `miniprogram/`。微信开发者工具也导入这一层；内层 `miniprogram/` 是源码目录，由 `project.config.json` 中的 `miniprogramRoot` 指向。

AppID 可以出现在小程序项目配置中；**AppSecret 只写入后端 `.env`**，不写入小程序、Git 或前端构建环境变量。

## 二、本地运行

### 1. 准备 ThinkPHP 后端

先按项目 README 安装后端依赖、导入新库并配置数据库和缓存。已有数据库新增此模块时，在仓库根目录执行：

```bash
cd backend
php think mp:install
```

该命令创建 `mp_user` 表和后台菜单，补齐旧表的 `token_version` 字段，可重复执行。要求 MySQL、空 `DB_PREFIX`，以及建表/修改表/写菜单权限。最新全量 SQL 已包含该模块，不需要重复导入全量 SQL。

后端 `.env` 的真实微信配置示例：

```dotenv
APP_ENV = local
WECHAT_MP_APPID = 替换为自己的小程序AppID
WECHAT_MP_SECRET = 替换为该小程序AppSecret
WECHAT_MP_MOCK = false
WECHAT_MP_TOKEN_EXPIRE = 1440
WECHAT_MP_LOGIN_LIMIT = 30
```

数据库、缓存和 `JWT_SECRET` 同样必须配置完成；微信配置不能替代这些基础配置。PHP CLI/PHP-FPM 需要 cURL 扩展；头像上传需要 `gd`、`fileinfo` 和可写的 `backend/public/storage`。

然后启动并保持后端终端运行：

```bash
php think run -p 8080
```

### 2. 只联调接口时启用模拟登录

没有真实微信配置时，可显式设置：

```dotenv
APP_ENV = local
WECHAT_MP_MOCK = true
```

重启后端。模拟模式不调用微信，按 `code` 生成模拟 OpenID；同一 code 复用同一用户，不同 code 创建不同用户。`wx.login` 获取的 code 每次会变化，因此模拟模式不保证每次进入同一账号。手机号接口也返回模拟号码，不能作为真实身份数据。

真实微信联调和上线前必须改为 `WECHAT_MP_MOCK=false`；生产环境不允许模拟模式。

### 3. 安装和构建小程序依赖

从仓库根目录，在另一个终端执行：

```bash
cd miniprogram
npm ci
npm run build:npm
npm run typecheck
```

`build:npm` 将 TDesign 生成到内层 `miniprogram/miniprogram_npm`，这是构建产物。TypeScript 和 SCSS 由微信开发者工具编译，项目不需要运行 Vite。

### 4. 设置接口地址并导入项目

编辑当前目录的 `miniprogram/utils/config.ts`：

```ts
export const config = {
  baseUrl: 'http://127.0.0.1:8080',
  timeout: 15000,
}
```

`baseUrl` 是**后端根地址**：不带末尾 `/`，也不附加 `/dev-api`、`/prod-api` 或 `/mp`。例如工具会把 `/mp/login` 拼成 `http://127.0.0.1:8080/mp/login`。

修改 `project.config.json` 的 `appid` 后，用微信开发者工具导入当前外层目录，在本地开发设置里关闭合法域名校验，编译后尝试登录。

更改端口时同时修改后端启动参数和 `baseUrl`。手机真机上的 `127.0.0.1` 指手机自身，不能访问电脑后端；真机验证优先使用已部署的 HTTPS 域名。

## 三、生产部署与发布

### 1. 先部署服务器接口

参照 [主 README 的生产部署示例](../README.md#三生产服务器部署)，准备有效 HTTPS 证书和 Nginx/PHP-FPM 站点。示例对外地址是 `https://admin.example.com`，配置需覆盖：

- `/mp/`：转发到 ThinkPHP，保留请求路径。
- `/storage/`：访问上传文件，头像 URL 使用此路径。
- `/prod-api/`：管理后台接口，去掉该前缀再转发；小程序不使用这个前缀。

后端 `.env` 使用：

```dotenv
APP_DEBUG = false
APP_ENV = production
WECHAT_MP_APPID = 替换为自己的小程序AppID
WECHAT_MP_SECRET = 替换为该小程序AppSecret
WECHAT_MP_MOCK = false
WECHAT_MP_TOKEN_EXPIRE = 1440
WECHAT_MP_LOGIN_LIMIT = 30
```

其他数据库、Redis、JWT 配置使用服务器实际值。修改配置后重启 PHP-FPM；使用队列和调度器时也重启相关进程。

### 2. 配置微信公众平台

在该小程序的微信公众平台配置 `https://admin.example.com` 为请求 `request` 和上传 `uploadFile` 合法域名。不要填写 `http://127.0.0.1` 或路径 `/mp/login`；以公众平台对域名和账号能力的实际校验结果为准。

微信手机号授权需该小程序账号具备对应能力。“微信登录”与“获取手机号”是两个不同流程；手机号使用 `getPhoneNumber` 返回的 code，由服务器换取号码，不使用 `wx.login` 的 code。

发布前将项目中的示例用户协议、隐私政策换成自己的内容，并按实际收集的头像、昵称、手机号完善微信平台的隐私配置。

### 3. 切换小程序到线上接口

编辑当前目录 `miniprogram/utils/config.ts`：

```ts
export const config = {
  baseUrl: 'https://admin.example.com',
  timeout: 15000,
}
```

确认 `project.config.json` 的 AppID 与后端一致，重新执行 `npm ci`、`npm run build:npm`。开发者工具重新编译；改接口地址不会通过重启服务器同步到已经发布的小程序。

### 4. 真机验收、审核、发布

依次验证：

1. 点击微信一键登录，后台“小程序用户”列表出现对应账号。
2. “我的”页面修改昵称后刷新仍能看到新昵称。
3. 选择头像能上传，返回的 `/storage/...` 地址可通过 HTTPS 访问。
4. 手机号授权成功后显示号码，取消授权时能正常返回页面。
5. 退出后清除本地会话；重新进入需登录。
6. 后台停用或删除该账号后，小程序请求失效；重新启用不会恢复原令牌，需要再次登录。

验收后，在微信开发者工具上传版本，再按微信公众平台的版本管理流程提交审核和发布。本仓库没有自动上传或发布小程序的命令。

## 四、后台管理和接口

后台菜单为“小程序 → 小程序用户”。新增菜单后重新登录后台加载路由；普通管理员需授予以下权限：

- `mp:user:list`：列表查询。
- `mp:user:query`：用户详情。
- `mp:user:edit`：资料编辑、停用/启用。
- `mp:user:remove`：删除用户。

小程序端接口：

- `POST /mp/login`：提交 `{ code, nickName?, avatarUrl? }`，返回 `token` 和 `user`。
- `GET /mp/user/info`：读取本人资料。
- `PUT /mp/user/profile`：更新昵称等允许修改的资料。
- `POST /mp/user/avatar`：上传头像，multipart 字段名为 `file`，上限 2MB，支持 jpg/png/webp。
- `POST /mp/user/phone`：提交微信 `getPhoneNumber` 的 `{ code }` 绑定手机号。
- `POST /mp/logout`：撤销当前会话。

除登录外，小程序接口使用 `Authorization: Bearer <token>`。管理后台使用 `sys_user` 的令牌，小程序使用 `mp_user` 的令牌，不能互换。小程序令牌默认 24 小时，到期需重新登录。

管理后台接口是 `/mp/user/list`、`/mp/user/:mpUserId`、`PUT /mp/user`、`PUT /mp/user/changeStatus`、`DELETE /mp/user/:mpUserIds`，由后台专用鉴权和权限中间件保护。

## 五、验证命令与问题排查

```bash
# 当前外层 miniprogram 目录
npm run typecheck
npm run build:npm

# 从当前目录进入后端
cd ../backend
php tests/mp_regression.php
```

回归测试使用 SQLite 内存库和独立缓存，需要 PHP `pdo_sqlite`，不修改业务数据库；测试通过不代表已完成真实微信或真机验证。

- **组件不存在**：确认导入的是外层目录，再执行 `npm ci && npm run build:npm` 并重新编译。
- **接口返回 HTML/404**：核对 `baseUrl` 不带 `/prod-api`，以及 Nginx `/mp/` 代理保留路径。
- **无法获取 token**：核对数据库、JWT、Redis/File 缓存、AppID/AppSecret 和模拟开关；后端日志位于 `backend/runtime`。
- **生产环境禁止模拟登录**：设置 `WECHAT_MP_MOCK=false`，配置真实凭据并重启 PHP-FPM。
- **头像上传失败/无法显示**：核对文件不超过 2MB、存储目录可写、Nginx/PHP 上传大小限制、HTTPS 和 `uploadFile` 合法域名。
- **手机号绑定失败**：核对微信账号权限、授权 code 类型、后端能否访问微信接口；取消授权不应作为系统故障处理。
- **真机不能连接本地服务**：不要使用手机自身的回环地址，改用可访问的 HTTPS 后端。

## 当前范围

首页统计仍为演示数据，任务/数据看板/设置入口和部分个人中心入口仍是占位功能。本次迁移功能和代码，不导入 Laravel 数据库中的用户数据。业务功能与示例协议需按实际项目补全后再正式发布。
