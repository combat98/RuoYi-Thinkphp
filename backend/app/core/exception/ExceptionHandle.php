<?php
declare(strict_types=1);

namespace app\core\exception;

use app\core\http\response\AjaxResult;
use app\core\http\response\HttpStatus;
use app\core\exception\BusinessException;
use app\core\exception\InputException;
use think\db\exception\DataNotFoundException;
use think\db\exception\ModelNotFoundException;
use think\exception\Handle;
use think\exception\HttpException;
use think\exception\HttpResponseException;
use think\exception\ValidateException;
use think\Response;
use Throwable;

/**
 * 应用异常处理类
 */
class ExceptionHandle extends Handle
{
    protected $ignoreReport = [
        HttpException::class,
        HttpResponseException::class,
        ModelNotFoundException::class,
        DataNotFoundException::class,
        ValidateException::class,
        BusinessException::class,
        InputException::class,
    ];

    public function report(Throwable $exception): void
    {
        // 包装基础设施错误的业务异常仍需记录根因，客户端仅看到稳定业务提示。
        if ($exception instanceof BusinessException && $exception->getPrevious() !== null) {
            parent::report($exception->getPrevious());
        }
        parent::report($exception);
    }

    public function render($request, Throwable $e): Response
    {
        if ($e instanceof HttpResponseException) {
            return $e->getResponse();
        }

        if ($e instanceof BusinessException) {
            return AjaxResult::error($e->getMessage(), $e->getBusinessCode());
        }

        if ($e instanceof InputException) {
            return AjaxResult::error($e->getMessage(), HttpStatus::ERROR);
        }

        if ($e instanceof ValidateException) {
            return AjaxResult::error($e->getError(), HttpStatus::ERROR);
        }

        if ($e instanceof HttpException) {
            $code = $e->getStatusCode();
            $msg = match ($code) {
                401 => '认证失败，无法访问系统资源',
                403 => '没有权限，请联系管理员授权',
                404 => '资源不存在',
                default => ($e->getMessage() ?: '请求异常'),
            };
            $biz = $code === 401 ? HttpStatus::UNAUTHORIZED : ($code === 403 ? HttpStatus::FORBIDDEN : HttpStatus::ERROR);
            return AjaxResult::error($msg, $biz);
        }

        // API 始终返回 JSON；调试细节写入日志，避免调试开关改变接口契约或泄露堆栈。
        return AjaxResult::error('系统繁忙，请稍后再试', HttpStatus::ERROR);
    }
}
