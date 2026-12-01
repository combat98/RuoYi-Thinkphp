# 后端架构

RuoYi-ThinkPHP 是按领域组织的模块化单体。ThinkPHP 8 负责 HTTP、容器、事件与命令，Think ORM 负责模型和数据库访问。业务模块对外沿用当前的若依 API 契约。

## 目录职责

- `app/core` 提供控制器和服务基类、认证身份契约、请求对象、CORS、统一响应及异常处理。控制器通过 `AuthenticatedUser` 读取账号标识，不需要依赖后台账号模型。
- `app/infrastructure` 提供数据库连接与升级、ORM 基类、缓存、日志、文件和 Excel 适配。`http/AddressUtils.php` 管理请求来源信息的解析。审计数据模型归日志基础设施，监控模块负责对外查询。
- `app/common/utils` 保存无业务模块依赖的格式转换、树遍历、字符串、日期和审计字段工具。
- `app/modules` 存放业务实现。控制器接收参数与包装响应，服务协调业务规则和事务，模型负责 ORM 关联和持久化，验证器负责输入校验。复杂查询和数据对象可按需提取。
- `app/command` 与 `app/job` 提供 ThinkPHP 命令和队列处理器。定时任务的 Cron、调度与任务 Bean 由 `monitor/scheduler` 负责。

## 业务模块

- `auth` 编排后台登录、验证码、登出和登录后的信息查询。
- `system` 管理后台账号、组织、角色、权限、会话、菜单和系统配置。后台认证与权限中间件归该模块。
- `monitor` 提供运行监控、数据库监控、审计查询和定时任务。
- `mp` 管理小程序身份、令牌和账号。小程序认证与登录限流中间件由该模块维护。
- `generator` 负责代码生成、元数据配置与 OpenAPI。生成代码和 OpenAPI 声明都由该模块维护。

当前直接的跨模块依赖从 `auth`、`monitor`、`mp`、`generator` 指向 `system`，共用技术能力通过基础设施和核心契约访问。

## 框架入口与容器

- `app/provider.php` 绑定框架 Request 与异常处理器，`app/service.php` 注册缓存服务提供者，`app/middleware.php` 注册全局 CORS，`app/event.php` 定义事件入口。ThinkPHP 从上述固定路径加载配置。
- `route/app.php` 按原顺序扫描模块主路由与 `routes/*.php` 片段。API 权限和日志中间件在各路由组声明。
- Composer 通过 PSR-4 将 `app` 命名空间映射到 `app/`。业务依赖优先通过构造函数注入，控制器调用 `parent::__construct($app)`，命令从 ThinkPHP 容器解析业务服务。服务对象通过方法参数接收当前用户与请求数据。
- 已生成模块和自定义扩展统一使用新命名空间。若代码仍引用旧路径，按迁移清单更新导入。

## 数据库与验证

数据库升级继续使用 `php think db:upgrade`。MySQL 和 PostgreSQL 的初始化方式见后端 README。回归入口使用 `composer lint` 和 `composer test`，后者为每个脚本创建独立 PHP 进程。

[文件迁移清单](app-restructure.md)
