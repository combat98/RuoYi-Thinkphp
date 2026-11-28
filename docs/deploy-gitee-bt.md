# Gitee + 宝塔自动部署

用 [宝塔「从 Git 创建网站」](https://docs.bt.cn/practical-tutorials/create-from-git-website) 克隆本仓库，再在 [Gitee WebHook](https://help.gitee.com/webhook/how-to-add-webhook/) 里接到宝塔 Webhook，实现 `push` 后自动拉代码并构建。

适用：仓库托管在 **Gitee**，服务器用 **宝塔面板** 跑本项目的 PHP 后端 + 任选一套 Vue 管理端。

## 部署结果示意

```text
推送到 Gitee (main)
        │
        ▼
Gitee WebHook  POST  →  宝塔 Webhook 插件
        │
        ▼
同步仓库代码 → 执行 scripts/bt-deploy.sh
        │
        ├── composer install（backend）
        ├── 清理 runtime 缓存
        └── 构建 admin-ruoyi / geeker / shadcn（按 ADMIN）
```

小程序（`miniprogram` / `mobile-uniapp`）一般仍走微信侧发布，不在本 Webhook 里打包。

## 前置条件

| 项 | 说明 |
| --- | --- |
| 服务器 | 已装宝塔；PHP ≥ 8.2；Composer；Node.js 22（构建管理端） |
| 面板插件 | 首次用「Git 创建」时按提示安装 **Webhook** 插件 |
| 仓库 | Gitee 上已有本仓库；记下分支名（如 `main`） |
| 密钥 | 宝塔生成的 SSH Key 已加到 Gitee「设置 → SSH 公钥」 |
| 站点目录 | 必须为空目录才能「Git 创建」 |

生产环境密钥、数据库账号只放在服务器 `backend/.env`，**不要**提交进 Git。

## 一、宝塔：用 Git 创建站点

参考官方步骤：[克隆 Git 仓库创建网站并实现自动更新](https://docs.bt.cn/practical-tutorials/create-from-git-website)。

1. 宝塔 → **网站** → **添加站点** → **Git 创建**。
2. 复制面板给出的 **SSH Key**，到 Gitee：头像 → **设置** → **SSH 公钥** → 添加。
3. 粘贴仓库地址（推荐 SSH）：
   - `git@gitee.com:[命名空间]/[仓库名].git`
4. 选择分支（如 `main`），网站目录例：`/www/wwwroot/ruoyi-thinkphp`（目录须为空）。
5. 确认后等待克隆完成。

### 本仓库站点根目录建议

本仓库是 monorepo，克隆下来后目录大致为：

```text
/www/wwwroot/ruoyi-thinkphp/
├── backend/public/     # PHP 站点根 / 入口
├── admin-ruoyi/dist/   # 构建后的管理端静态（以实际构建产物为准）
├── scripts/
└── ...
```

建议至少两个站点（或一个站点 + 反代）：

| 用途 | 网站目录 / 配置 |
| --- | --- |
| API | 运行目录指向 `backend/public`；PHP；配置好伪静态（ThinkPHP） |
| 管理端 | 静态站点，根目录指向所选 `admin-*/dist`（或 Nginx 同域挂载） |

同域推荐（与 README 一致）：

- 后台：`https://admin.example.com/`
- 接口：`https://admin.example.com/prod-api/` → 反代到 PHP-FPM（去掉前缀）
- 上传：`https://admin.example.com/storage/`

首次部署后在服务器写好 `backend/.env`（可从 `backend/.example.env` 复制），执行一次：

```bash
cd /www/wwwroot/ruoyi-thinkphp
php backend/think  # 或按你面板里的 PHP 命令行路径
# 导入 SQL / 执行 php think db:upgrade 见 README「本地运行」
```

## 二、宝塔：配置部署脚本

1. 打开该站点 → **设置** → **Git 管理** → **仓库**。
2. 添加脚本（面板会在同步代码后执行）。推荐直接调用仓库脚本：

```bash
# 默认构建 admin-ruoyi
bash scripts/bt-deploy.sh
```

若实际跑的是 Geeker / Shadcn，改成：

```bash
ADMIN=geeker bash scripts/bt-deploy.sh
# 或
ADMIN=shadcn bash scripts/bt-deploy.sh
```

只更新后端、不构建前台：

```bash
ADMIN=none bash scripts/bt-deploy.sh
```

3. 保存后，在同一页复制 **Webhook URL**（后面贴到 Gitee）。

`scripts/bt-deploy.sh` 会：

1. `composer install`（按 lock，不随意升级）
2. 清理 `backend/runtime` 缓存（不动 `.env`、上传）
3. 按 `ADMIN` 调用对应 `scripts/build-admin-*.sh`

手动在服务器试跑：

```bash
cd /www/wwwroot/ruoyi-thinkphp
chmod +x scripts/bt-deploy.sh scripts/pull-update.sh scripts/build-admin-*.sh
ADMIN=ruoyi bash scripts/bt-deploy.sh
```

## 三、Gitee：添加 WebHook

参考官方说明：[添加 WebHook](https://help.gitee.com/webhook/how-to-add-webhook/)。

1. 仓库主页 → **管理** → **WebHooks** → 添加。
2. 填写：

| 字段 | 建议 |
| --- | --- |
| URL | 粘贴宝塔 Git 管理里复制的 Webhook 地址 |
| 密码 | 设置一段随机串（Gitee 明文带在 POST 里；宝塔侧按插件要求核对） |
| 钩子 | 勾选 **Push**（推送代码 / 分支即可；一般不必勾 Issue、评论） |

3. 保存后点 **测试**，确认宝塔能收到请求。
4. 到宝塔 **Git 管理 / Webhook 日志** 看是否执行成功；失败时对照脚本输出、Composer、Node 是否在 `PATH` 里。

说明：Gitee 文档中的「密码」用于校验来源；宝塔插件若另有 Token/密钥，以面板界面为准，两边保持一致。

## 四、日常发布流程

1. 本地开发、自测通过后推送到 Gitee 目标分支（如 `main`）。
2. Gitee 触发 Push WebHook → 宝塔拉代码 → 跑 `bt-deploy.sh`。
3. 浏览器强刷管理端；接口异常时查 `backend/runtime` 日志与 Nginx / PHP-FPM。

不要在 Webhook 脚本里写：

- `composer update`（应用 `pull-update.sh --update` 手动升级）
- 覆盖或生成生产 `.env`
- 删除 `backend/public/storage` 等上传目录

## 五、权限与安全

- 部署账号对站点目录有写权限；`backend/runtime`、`backend/public/storage` 需 PHP 可写。
- Webhook URL 相当于部署开关，勿公开传播；面板建议开 HTTPS；无 SSL 时按宝塔文档处理校验证书选项。
- 生产务必修改默认管理员密码，配置真实 `JWT_SECRET`、`WECHAT_MP_*`。
- 若仓库为私有，只能用已添加宝塔公钥的 SSH 地址克隆。

## 六、常见问题

| 现象 | 处理 |
| --- | --- |
| Git 创建失败 | 检查 SSH 公钥是否加到 Gitee、分支名、目录是否为空、服务器出网 |
| Webhook 测试失败 | 核对 URL、密码；看 Gitee「最近推送」与宝塔 Webhook 日志 |
| 代码未更新 | 确认钩子勾了 Push、推的是面板跟踪的分支 |
| composer / npm 找不到 | 在宝塔「软件商店」装好，或在脚本里写绝对路径（如 `/www/server/nodejs/.../npm`） |
| 管理端仍是旧页面 | 确认 `ADMIN` 与正在使用的前台一致，且 Nginx 根目录指向最新 `dist` |
| PHP 500 | 查 `.env`、伪静态、目录权限；看 `backend/runtime/log` |

## 相关链接

- [宝塔：克隆 Git 创建网站并自动更新](https://docs.bt.cn/practical-tutorials/create-from-git-website)
- [Gitee：添加 WebHook](https://help.gitee.com/webhook/how-to-add-webhook/)
- 仓库脚本：`scripts/bt-deploy.sh`、`scripts/pull-update.sh`、`scripts/build-admin-*.sh`
- 本地运行与生产目录约定见根目录 [README.md](../README.md)
