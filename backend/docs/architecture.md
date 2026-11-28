# 后端架构说明

## 分层

```text
Controller  →  参数绑定 / 权限注解 / 调用 Service
Service     →  业务逻辑 / 事务 / 数据权限
Model       →  数据库访问（Think ORM）
common/*    →  跨模块技术能力（认证、缓存、安全、HTTP 辅助）
```

控制器保持薄：只做请求转换与响应封装。业务规则落在 `app/modules/*/service`。

## 依赖注入（ThinkPHP 原生 IoC）

优先使用框架容器与**构造函数注入**，不重复封装容器，不强制 Interface。

| 场景 | 做法 |
| --- | --- |
| Controller → Service | 构造函数注入，`parent::__construct($app)` 保留 BaseController 初始化 |
| Service → Service / 基础设施 | 构造函数注入 |
| Model / DTO / Exception / 临时值对象 | 允许直接 `new` |
| 业务方法内 | **禁止**随意 `new XxxService`；避免滥用 `app()` |
| AppService::register | 默认不 bind 业务类；仅接口别名或无法自动构造的对象才显式绑定 |

示例：

```php
class UserController extends BaseController
{
    public function __construct(
        App $app,
        protected UserService $service,
    ) {
        parent::__construct($app);
    }
}

class AuthService extends BaseService
{
    public function __construct(
        private TokenService $tokenService = new TokenService(),
        private ModuleService $moduleService = new ModuleService(),
    ) {
    }
}
```

参数上的 `= new Concrete()` 仅方便测试/命令行直接 `new`；线上由容器解析具体类。

约束：

- Service、中间件依赖对象须**无请求态可变状态**（不要把当前用户、Request 存成共享属性），尤其 `php think run` 进程常驻时容器可能复用实例。
- 用户 / 请求上下文从方法参数或 `$request->authUser` 传入，不放入单例字段。

## 模块划分

业务代码统一在 `app/modules`：

| 模块 | 目录 | 职责 |
| --- | --- | --- |
| auth | `app/modules/auth` | 后台登录、验证码、登出、登录用户信息 |
| system | `app/modules/system` | 用户、角色、公告、部门和菜单等系统管理业务 |
| monitor | `app/modules/monitor` | 定时任务、执行日志和服务器探测 |
| mp | `app/modules/mp` | 微信小程序登录、令牌、用户 |
| generator | `app/modules/generator` | 代码生成、OpenAPI 文档 |
| install | `app/modules/install`（或 command + SchemaUpgrade） | 数据库升级与安装版本记录 |

各模块路由放在同目录 `route.php`（代码生成片段可用 `routes/*.php`），由 `route/app.php` 自动扫描加载；鉴权与权限中间件在模块路由内自行声明。

跨模块能力放在 `app/common`：

- `common/auth`：Token、验证码、密码
- `common/security`：权限、菜单构建、数据权限（含 `PermissionService`）
- `common/job`、`common/cache`、`common/http` 等

## 命名空间约定

```text
app\modules\system\controller\UserController
app\modules\system\service\UserService
app\modules\system\model\SysUser

app\modules\auth\controller\AuthController
app\modules\auth\service\AuthService
```

新增业务服务时，放入与控制器同模块目录。不要在 `app/service` 根目录继续平铺业务类。

## 前端对接

`admin-ruoyi/` 为 RuoYi-Vue3 管理端；另有 `admin-geeker/`、`admin-shadcn/` 可选前端。接口路径与权限标识保持与若依约定一致，前端目录调整不影响对外 API。

## 边界与兼容

- Service 接收显式业务参数和操作人；返回数据而非 HTTP 下载响应。用户导出数据由服务准备，文件响应由控制器创建。
- `common/gen` 负责代码渲染和元数据工具；生成管理业务在 generator 模块。
- 部门与菜单的业务规则在对应 Service，树遍历复用 `common/security/TreeTraversal`，使用访问集合防止历史环数据导致死循环。
- `core` 只存放实际基础类。`app/provider.php`、`app/service.php`、`app/middleware.php` 是 ThinkPHP 硬编码入口，必须留在 `app/` 根目录，不要挪到 `core` 或做转发。
- 新生成模块同时包含 Service 和 Validate。路由放在各模块 `route.php`（或 `routes/*.php` 片段），由 `route/app.php` 自动加载。
- `BusinessException` 和 `InputException` 表示允许展示的预期失败；其他异常记录日志并返回通用 JSON，调试开关不改变接口格式。

## 验证与升级

运行 `composer lint`、`composer test`；测试运行器为每个回归脚本启动独立 PHP 进程，避免全局函数及容器状态相互污染。
数据库更新使用 `php think db:upgrade`，按字段和索引状态兼容历史补丁，版本记录在 `ruoyi_migration`。详见 [后端开发说明](../README.md)。
