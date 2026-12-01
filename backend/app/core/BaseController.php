<?php
declare(strict_types=1);

namespace app\core;

use app\core\http\response\AjaxResult;
use app\common\utils\AuditFields;
use app\common\utils\CamelCase;
use app\core\http\response\HttpStatus;
use app\core\exception\BusinessException;
use app\core\auth\AuthenticatedUser;
use think\App;
use think\exception\ValidateException;
use think\Response;
use think\Validate;

/**
 * 控制器基础类（统一验证器解析与若依 API 响应辅助）
 *
 * 依赖注入约定（ThinkPHP 原生容器）：
 * - 子类通过构造函数注入 Service / 基础设施，并调用 parent::__construct($app)
 * - 禁止在业务方法中随意 new XxxService；Model / DTO / Exception / 临时值对象可直接 new
 * - 不强制 Interface；具体类由容器自动解析，不在 AppService 重复封装容器
 * - Service 须无请求态可变状态，避免跨请求共享脏数据（尤其 php think run 常驻进程）
 */
abstract class BaseController
{
    /**
     * 当前请求实例（由容器注入的 App 提供）
     * @var \think\Request
     */
    protected $request;

    /**
     * 应用实例，用于解析容器与验证器类名
     * @var \think\App
     */
    protected $app;

    /**
     * 是否默认开启批量验证（子类可覆盖）
     * @var bool
     */
    protected $batchValidate = false;

    /**
     * 控制器级中间件（ThinkPHP 约定属性）
     * @var array
     */
    protected $middleware = [];

    /**
     * 注入应用并挂载请求，随后调用子类 initialize
     *
     * @param App $app 应用对象（子类额外注入的依赖须写在 $app 之后，并调用 parent::__construct($app)）
     */
    public function __construct(App $app)
    {
        $this->app     = $app;
        $this->request = $this->app->request;

        $this->initialize();
    }

    /**
     * 子类可选初始化钩子（构造完成后执行，默认空实现）
     */
    protected function initialize()
    {
    }

    /**
     * 按规则或验证器校验请求数据，失败抛 ValidateException
     *
     * @param array        $data     待校验数据
     * @param string|array $validate 验证器类名、模块点分路径或规则数组（如 UserValidate::class、system.User.add、Auth.login）
     * @param array        $message  自定义错误提示
     * @param bool         $batch    是否批量收集全部错误
     * @return array|string|true
     * @throws ValidateException
     */
    protected function validate(array $data, string|array $validate, array $message = [], bool $batch = false)
    {
        if (is_array($validate)) {
            $v = new Validate();
            $v->rule($validate);
        } else {
            $scene = '';
            // 场景取最后一个点号之后：system.User.add 或 UserValidate::class . '.add'
            if (is_string($validate) && str_contains($validate, '.')) {
                $pos = strrpos($validate, '.');
                $maybeScene = substr($validate, $pos + 1);
                $maybeClass = substr($validate, 0, $pos);
                if ($maybeScene !== '' && !str_contains($maybeScene, '/') && !str_contains($maybeScene, '\\')) {
                    $scene = $maybeScene;
                    $validate = $maybeClass;
                }
            }
            $class = $this->resolveValidateClass($validate);
            $v     = new $class();
            if ($scene !== '') {
                $v->scene($scene);
            }
        }

        $v->message($message);

        if ($batch || $this->batchValidate) {
            $v->batch(true);
        }

        return $v->failException(true)->check($data);
    }

    /**
     * 解析模块化验证器类名，兼容完整命名空间、点分简写与无模块名搜索
     *
     * @param string $validate 验证器标识（如 app\modules\system\validate\UserValidate、system.User、User）
     */
    protected function resolveValidateClass(string $validate): string
    {
        if (str_contains($validate, '\\')) {
            if (class_exists($validate)) {
                return $validate;
            }
            if (!str_ends_with($validate, 'Validate') && class_exists($validate . 'Validate')) {
                return $validate . 'Validate';
            }
            return $validate;
        }

        if (str_contains($validate, '.')) {
            [$module, $name] = explode('.', $validate, 2);
            $moduleMap = ['tool' => 'generator'];
            $mod = $moduleMap[$module] ?? $module;
            $base = str_ends_with($name, 'Validate') ? $name : ($name . 'Validate');
            $candidate = "app\\modules\\{$mod}\\validate\\{$base}";
            if (class_exists($candidate)) {
                return $candidate;
            }
            $legacy = "app\\modules\\{$mod}\\validate\\{$name}";
            if (class_exists($legacy)) {
                return $legacy;
            }
        } else {
            $base = str_ends_with($validate, 'Validate') ? $validate : ($validate . 'Validate');
            foreach (['auth', 'system', 'monitor', 'generator', 'mp'] as $mod) {
                $candidate = "app\\modules\\{$mod}\\validate\\{$base}";
                if (class_exists($candidate)) {
                    return $candidate;
                }
            }
        }

        return $this->app->parseClass('validate', $validate);
    }

    /**
     * 捕获到的异常走统一上报与渲染，避免接口自行泄露底层信息或漏记日志
     * （仅 BusinessException / InputException 等允许展示原始提示）
     */
    protected function exceptionResponse(\Throwable $exception): Response
    {
        $handler = $this->app->make(\think\exception\Handle::class);
        $handler->report($exception);
        return $handler->render($this->request, $exception);
    }

    /**
     * 返回成功响应；可只传提示文案，或传数据（可选再带 msg）
     */
    protected function success(mixed $msgOrData = '操作成功', mixed $data = null): Response
    {
        if ($data !== null) {
            return AjaxResult::data($data, is_string($msgOrData) ? $msgOrData : '操作成功');
        }
        if (is_string($msgOrData)) {
            return AjaxResult::success($msgOrData);
        }
        if ($msgOrData === null) {
            return AjaxResult::success();
        }
        return AjaxResult::data($msgOrData);
    }

    /**
     * 返回失败响应（默认业务错误码，可附带额外字段）
     */
    protected function error(string $msg = '操作失败', int $code = HttpStatus::ERROR, array $extra = []): Response
    {
        return AjaxResult::error($msg, $code, $extra);
    }

    /**
     * 返回带 data 的成功响应（固定 msg + data 结构）
     */
    protected function data(mixed $data, string $msg = '操作成功'): Response
    {
        return AjaxResult::data($data, $msg);
    }

    /**
     * 按影响行数或布尔结果映射为成功/失败 Ajax 响应（写操作常用）
     */
    protected function toAjax(int|bool $result): Response
    {
        if (is_bool($result)) {
            return $result ? $this->success() : $this->error();
        }
        return $result > 0 ? $this->success() : $this->error();
    }

    /**
     * 返回若依分页表格结构（rows + total）
     */
    protected function table(array $rows, int $total): Response
    {
        return AjaxResult::table($rows, $total);
    }

    /**
     * 原样包装数组为 JSON 响应（仍走 AjaxResult 统一出口）
     */
    protected function raw(array $payload): Response
    {
        return AjaxResult::raw($payload);
    }

    /**
     * 严格按给定载荷输出，不做额外字段归一化（兼容特殊前端契约）
     */
    protected function rawExact(array $payload): Response
    {
        return AjaxResult::rawExact($payload);
    }

    /**
     * 读取页码参数 pageNum，最小为 1
     */
    protected function pageNum(): int
    {
        return max(1, (int) ($this->request->param('pageNum', 1)));
    }

    /**
     * 读取每页条数 pageSize，非法时回退默认值并限制上限
     */
    protected function pageSize(int $default = 10, int $max = 100): int
    {
        $size = (int) ($this->request->param('pageSize', $default));
        if ($size <= 0) {
            $size = $default;
        }
        return min($size, $max);
    }

    /**
     * 从请求中取当前登录用户模型（未登录或类型不符时返回 null）
     */
    protected function getAuthUser(): ?AuthenticatedUser
    {
        $user = $this->request->authUser ?? null;
        return $user instanceof AuthenticatedUser ? $user : null;
    }

    /**
     * 写操作必须取得登录用户；缺失时抛出未授权业务异常，避免空操作人绕过数据权限
     */
    protected function requireAuthUser(): AuthenticatedUser
    {
        return $this->getAuthUser()
            ?? throw new BusinessException('登录已失效，请重新登录', HttpStatus::UNAUTHORIZED);
    }

    /**
     * 取登录上下文数组（权限、角色等），非数组时返回 null
     */
    protected function getLoginUser(): ?array
    {
        $loginUser = $this->request->loginUser ?? null;
        return is_array($loginUser) ? $loginUser : null;
    }

    /**
     * 当前登录用户 ID，未登录为 0
     */
    protected function getUserId(): int
    {
        return $this->getAuthUser()?->getAuthId() ?? 0;
    }

    /**
     * 当前登录用户名，未登录为空字符串（审计字段常用）
     */
    protected function getUsername(): string
    {
        return $this->getAuthUser()?->getAuthUsername() ?? '';
    }

    /**
     * 合并 create_by；create_time 由 BaseModel 在 save() 时自动写入
     */
    protected function fillCreateAudit(array $data, ?string $operator = null): array
    {
        return AuditFields::mergeCreate($data, $operator ?? $this->getUsername());
    }

    /**
     * 合并 update_by；update_time 由 BaseModel 在 save() 时自动写入
     */
    protected function fillUpdateAudit(array $data, ?string $operator = null): array
    {
        return AuditFields::mergeUpdate($data, $operator ?? $this->getUsername());
    }

    /**
     * 按新增/修改场景合并操作人审计字段（时间戳仍由 BaseModel 写入）
     */
    protected function fillAudit(array $data, bool $creating, ?string $operator = null): array
    {
        return AuditFields::merge($data, $operator ?? $this->getUsername(), $creating);
    }

    /**
     * 将请求参数从驼峰转为下划线，便于写入数据库字段
     */
    protected function inputSnake(): array
    {
        return CamelCase::requestToSnake($this->request->param());
    }
}
