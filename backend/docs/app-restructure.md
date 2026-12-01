# 后端目录重构迁移清单

此次重构以 ThinkPHP 8.1.4、Think ORM 4.0.51 和既有 Composer PSR-4 规则为基础，由原入口继续扫描业务模块。

## 职责与依赖

- Core 负责框架调用边界。后台用户模型经由认证身份契约提供 ID 和名称。
- Infrastructure 管理缓存、数据库、日志、存储、Excel 与请求来源解析。账号会话和权限继续由业务模块掌管。
- Common 保留可独立复用的纯工具。命名转换由 StringUtils 提供给生成器。
- Modules 保留后台账号、监控、小程序等各自的业务归属，通过 Controller、Service、Model 和 Validate 协作。
- 静态导入检查显示 auth、monitor、mp、generator 指向 system，业务模块之间没有直接导入环。通过运行时测试核对了路由、容器绑定和生成模块的自动加载。

## 最终目录树

```text
backend/app/
├── core/
│   ├── auth/
│   ├── exception/
│   ├── http/
│   │   ├── middleware/
│   │   └── response/
│   ├── BaseController.php
│   └── BaseService.php
├── infrastructure/
│   ├── cache/
│   ├── database/
│   ├── excel/
│   ├── http/
│   ├── logging/
│   │   └── model/
│   └── storage/
├── common/
│   └── utils/
├── modules/
│   ├── auth/       controller, service, validate, route.php
│   ├── system/     controller, service, model, validate, middleware, security, support, route.php
│   ├── monitor/    controller, service, model, validate, scheduler, route.php
│   ├── generator/  controller, service, model, validate, openapi/spec, support, route.php
│   └── mp/        controller, service, model, validate, middleware, route.php
├── command/
├── job/
├── event.php
├── middleware.php
├── provider.php
└── service.php
```

## 迁移的 55 个 PHP 文件

以下路径相对于 `backend/app`。

```text
common/attribute/OperLog.php → infrastructure/logging/OperLog.php
common/auth/AddressUtils.php → infrastructure/http/AddressUtils.php
common/auth/CaptchaService.php → modules/auth/service/CaptchaService.php
common/auth/LoginGuard.php → modules/system/security/LoginGuard.php
common/auth/Password.php → modules/system/security/Password.php
common/auth/TokenService.php → modules/system/security/TokenService.php
common/cache/CacheDriver.php → infrastructure/cache/CacheDriver.php
common/cache/CacheInspect.php → infrastructure/cache/CacheInspect.php
common/cache/CacheLock.php → infrastructure/cache/CacheLock.php
common/cache/FileMonitor.php → infrastructure/cache/FileMonitor.php
common/cache/RedisMonitor.php → infrastructure/cache/RedisMonitor.php
common/database/PostgresCatalog.php → infrastructure/database/PostgresCatalog.php
common/database/PostgresConnection.php → infrastructure/database/PostgresConnection.php
common/excel/ExcelExport.php → infrastructure/excel/ExcelExport.php
common/excel/ExcelImport.php → infrastructure/excel/ExcelImport.php
common/gen/GenCodeBuilder.php → modules/generator/support/GenCodeBuilder.php
common/gen/GenUtils.php → modules/generator/support/GenUtils.php
common/http/AjaxResult.php → core/http/response/AjaxResult.php
common/http/AuditFields.php → common/utils/AuditFields.php
common/http/CamelCase.php → common/utils/CamelCase.php
common/http/DateRange.php → infrastructure/database/DateRange.php
common/http/HttpStatus.php → core/http/response/HttpStatus.php
common/job/JobExecutor.php → modules/monitor/scheduler/JobExecutor.php
common/job/JobInvoker.php → modules/monitor/scheduler/JobInvoker.php
common/job/QuartzCron.php → modules/monitor/scheduler/QuartzCron.php
common/job/RyTask.php → modules/monitor/scheduler/RyTask.php
common/log/OperLogRecorder.php → infrastructure/logging/OperLogRecorder.php
common/security/DataScope.php → modules/system/security/DataScope.php
common/security/MenuBuilder.php → modules/system/support/MenuBuilder.php
common/security/PermissionService.php → modules/system/security/PermissionService.php
common/security/TreeTraversal.php → common/utils/TreeTraversal.php
common/storage/StorageManager.php → infrastructure/storage/StorageManager.php
common/swagger/OpenApiBuilder.php → modules/generator/openapi/OpenApiBuilder.php
common/swagger/openapi/AuthPaths.php → modules/generator/openapi/spec/AuthPaths.php
common/swagger/openapi/MonitorPaths.php → modules/generator/openapi/spec/MonitorPaths.php
common/swagger/openapi/OpenApiRoot.php → modules/generator/openapi/spec/OpenApiRoot.php
common/swagger/openapi/SystemPaths.php → modules/generator/openapi/spec/SystemPaths.php
common/swagger/openapi/ToolPaths.php → modules/generator/openapi/spec/ToolPaths.php
common/util/DateUtils.php → common/utils/DateUtils.php
common/util/StringUtils.php → common/utils/StringUtils.php
core/AppService.php → infrastructure/cache/CacheServiceProvider.php
core/BaseModel.php → infrastructure/database/BaseModel.php
core/ExceptionHandle.php → core/exception/ExceptionHandle.php
core/Request.php → core/http/Request.php
exception/BusinessException.php → core/exception/BusinessException.php
exception/InputException.php → core/exception/InputException.php
middleware/AuthMiddleware.php → modules/system/middleware/AuthMiddleware.php
middleware/CorsMiddleware.php → core/http/middleware/CorsMiddleware.php
middleware/MpAuthMiddleware.php → modules/mp/middleware/MpAuthMiddleware.php
middleware/MpLoginThrottleMiddleware.php → modules/mp/middleware/MpLoginThrottleMiddleware.php
middleware/OperLogMiddleware.php → infrastructure/logging/OperLogMiddleware.php
middleware/PermissionMiddleware.php → modules/system/middleware/PermissionMiddleware.php
modules/monitor/model/SysLogininfor.php → infrastructure/logging/model/SysLogininfor.php
modules/monitor/model/SysOperLog.php → infrastructure/logging/model/SysOperLog.php
modules/system/service/SchemaUpgradeService.php → infrastructure/database/SchemaUpgradeService.php
```

## 新增及合并

- `app/core/auth/AuthenticatedUser.php` 是 BaseController 使用的身份契约，由 SysUser 实现。
- 旧 `app/common/gen/GenTableOps.php` 已移除，调用方直接使用 `app/modules/generator/service/GenService.php`。
- `app/modules/monitor/service/DatabaseMonitorService.php` 接管 DruidController 中的数据库访问和统计汇总。
- `docs/app-restructure.md` 记录此次重构的文件和路径。

## 原路径修改清单

以下文件在原路径更新。此次任务开始前已有的 `config/log.php` 注释不计入重构清单。

```text
README.md
app/command/DbUpgradeCommand.php
app/command/GenerateCommand.php
app/command/JobRunCommand.php
app/command/JobScheduleCommand.php
app/command/MpInstallCommand.php
app/command/RuntimeCleanCommand.php
app/core/BaseController.php
app/job/ExportJob.php
app/middleware.php
app/modules/auth/controller/AuthController.php
app/modules/auth/route.php
app/modules/auth/service/AuthService.php
app/modules/auth/validate/AuthValidate.php
app/modules/generator/controller/GenController.php
app/modules/generator/controller/SwaggerController.php
app/modules/generator/model/GenTable.php
app/modules/generator/model/GenTableColumn.php
app/modules/generator/route.php
app/modules/generator/service/GenService.php
app/modules/monitor/controller/CacheController.php
app/modules/monitor/controller/DruidController.php
app/modules/monitor/controller/JobController.php
app/modules/monitor/controller/JobLogController.php
app/modules/monitor/controller/LogininforController.php
app/modules/monitor/controller/OnlineController.php
app/modules/monitor/controller/OperlogController.php
app/modules/monitor/model/SysJob.php
app/modules/monitor/model/SysJobLog.php
app/modules/monitor/route.php
app/modules/monitor/service/JobService.php
app/modules/monitor/service/MonitorLogService.php
app/modules/mp/controller/AuthController.php
app/modules/mp/controller/UserController.php
app/modules/mp/model/MpUser.php
app/modules/mp/route.php
app/modules/mp/service/MpAuthService.php
app/modules/mp/service/MpTokenService.php
app/modules/mp/service/MpUserService.php
app/modules/mp/service/WechatMpService.php
app/modules/system/controller/CommonController.php
app/modules/system/controller/ConfigController.php
app/modules/system/controller/DeptController.php
app/modules/system/controller/DictController.php
app/modules/system/controller/MenuController.php
app/modules/system/controller/ModuleController.php
app/modules/system/controller/NoticeController.php
app/modules/system/controller/PostController.php
app/modules/system/controller/RoleController.php
app/modules/system/controller/UserController.php
app/modules/system/model/SysConfig.php
app/modules/system/model/SysDept.php
app/modules/system/model/SysDictData.php
app/modules/system/model/SysDictType.php
app/modules/system/model/SysMenu.php
app/modules/system/model/SysModule.php
app/modules/system/model/SysNotice.php
app/modules/system/model/SysNoticeRead.php
app/modules/system/model/SysPost.php
app/modules/system/model/SysRole.php
app/modules/system/model/SysUser.php
app/modules/system/route.php
app/modules/system/service/ConfigService.php
app/modules/system/service/DeptService.php
app/modules/system/service/DictService.php
app/modules/system/service/MenuService.php
app/modules/system/service/ModuleService.php
app/modules/system/service/NoticeService.php
app/modules/system/service/PostService.php
app/modules/system/service/RoleService.php
app/modules/system/service/UserService.php
app/modules/system/validate/UserValidate.php
app/provider.php
app/service.php
composer.json
config/database.php
docs/architecture.md
route/app.php
tests/architecture_regression.php
tests/auth_regression.php
tests/gen_dict_regression.php
tests/job_cron_regression.php
tests/login_guard_regression.php
tests/module_regression.php
tests/mp_regression.php
tests/postgres_regression.php
tests/proxy_notice_regression.php
tests/role_auth_regression.php
tests/schema_upgrade_regression.php
tests/security_boundaries_regression.php
tests/system_write_regression.php
tests/user_gen_regression.php
```

## 验证

- `composer validate --strict --no-check-publish`、`composer dump-autoload -o --strict-psr`、`composer check-platform-reqs` 均通过。
- `composer lint` 检查 182 个 PHP 文件，`composer test` 执行 14 个回归脚本，均通过。回归包含 MySQL 8 与 PostgreSQL 15 的独立测试数据库。
- 逐文件比较了 6 个路由入口及 161 条声明，改动限于迁移后的类引用。MySQL 与 PostgreSQL 各通过 23 项实际 HTTP 检查，覆盖后台登录鉴权、动态菜单、系统管理、操作日志、数据库监控、OpenAPI、定时任务和小程序模拟登录。
- 验证了 `AppInit` 与队列处理事件、同步队列、临时 SQLite 数据库队列入队及执行，还有 `db:upgrade`、`mp:install`、`job:schedule --once`、`job:run` 和 `gen:code`。

## 兼容和部署

- 部署时运行 `composer dump-autoload -o --strict-psr`，并重启常驻 PHP 进程、队列 Worker 和调度器，使它们加载新命名空间。
- 旧生成代码或自定义扩展引用了迁移前的类时，需要按迁移清单更新导入路径。
- 当前 PHP 缺少 Redis 队列驱动所需的 `redis` 扩展。Redis 队列、正式环境的 Worker 配置及真实微信凭证留待对应环境联调。

[返回后端架构说明](architecture.md)
