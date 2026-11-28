# RuoYi-ThinkPHP 后端

ThinkPHP 8 API，使用 PHP >= 8.2、MySQL 8，缓存支持 Redis 或文件。
完整环境配置、Nginx、队列、调度和小程序部署步骤见 [项目说明](../README.md)。

## 本地运行

以下命令在 `backend/` 执行：

```bash
# 已有配置时保留原文件
[ -f .env ] || cp .example.env .env
composer install
composer check-platform-reqs
php think run -p 8080
```

启动前填写数据库、缓存和 JWT 配置。新库导入 `sql/ry_20260417.sql`；已有数据库使用增量升级，不导入全量 SQL。

## 目录与职责

```text
app/
├── controller/       # 参数绑定、校验、HTTP 响应，按 system/monitor/tool/mp 分组
├── service/          # 业务规则、事务和数据权限，按模块分组
│   └── install/      # 数据库升级与安装
├── model/            # Think ORM 模型
├── validate/         # 请求校验器
├── middleware/       # 登录、权限、操作日志等
├── common/           # 可复用的技术能力、代码渲染和工具
├── core/       # 应用基础类：Request、异常处理、控制器基类等
└── command/          # 控制台入口
route/app.php         # 路由入口：自动加载各模块 route.php / routes/*.php
config/               # 应用配置
sql/                  # 新库全量结构与历史补丁
public/               # Web 站点根目录，storage 需持久保存
runtime/              # 缓存、日志与临时导出文件
tests/                # 独立进程运行的回归脚本
```

详细规范见 [架构说明](docs/architecture.md)。`app/provider.php`、`app/service.php`、`app/middleware.php` 由框架固定从 `app/` 根目录加载，定义直接写在这三个文件里，不要迁移或再包一层转发。

## 验证

```bash
composer validate --strict --no-check-publish
composer check-platform-reqs
composer lint
composer test
```

`composer test` 自动发现 `tests/*_regression.php`，各脚本独立运行；任一失败时最终退出码非零。默认回归使用 SQLite 内存库与独立临时缓存，不访问业务数据。需要 `pdo_sqlite`；存在 `pcntl` 和 `redis-server` 时会执行并发及临时 Redis 检查。

MySQL 升级回归需要显式指定**专用测试实例**；脚本创建并删除随机的 `ruoyi_test_*` 数据库，不复用现有数据库。账号需有创建数据库权限，勿将生产实例用于测试。

```bash
RUOYI_TEST_MYSQL_DSN='mysql:host=127.0.0.1;port=3306' \
RUOYI_TEST_MYSQL_USER=root \
RUOYI_TEST_MYSQL_PASSWORD='测试实例密码' \
php tests/schema_upgrade_regression.php
```

未设置 DSN 时该集成脚本显示 SKIP。GitHub Actions 在 PHP 8.2/8.4 上使用独立 MySQL 服务运行全部测试。

## 数据库升级

先备份数据库，再执行：

```bash
php think db:upgrade
```

要求 MySQL、空 `DB_PREFIX`。升级入口检查字段、索引和小程序模块，将成功版本写入 `ruoyi_migration`，重复执行不会重复应用已完成版本。数据库锁避免两个升级进程同时执行；DDL 中途失败后可修复原因并重试。重复有效用户名必须先人工处理，升级不会自动删除或合并账号。

`php think mp:install` 保留为仅安装小程序模块的兼容命令，共用同一套升级逻辑和版本记录。SQL 目录中的旧补丁仅保留供核对历史结构，不需要再次手工执行。

## 新增业务模块

以 `Controller → Service → Model` 为默认分层。控制器执行校验与响应转换，事务、组织关系和数据权限放进对应模块 Service；简单只读接口可直接查询模型。

代码生成器输出 Model、Controller、Service、Validate、模块路由及前端产物。生成的路由写入对应模块的 `app/modules/{module}/routes/{biz}.php`，由 `route/app.php` 自动扫描加载（自带登录鉴权中间件）。生成字段白名单与基本校验后，仍需补充实际业务规则与数据权限。

预期业务拒绝使用 `BusinessException`；工具输入错误使用 `InputException`。未知异常交给统一异常处理器记录日志并返回稳定 JSON；接口内部需要捕获时使用 `exceptionResponse()`，不要直接返回底层异常信息。
