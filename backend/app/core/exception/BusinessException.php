<?php
declare(strict_types=1);

namespace app\core\exception;

use app\core\http\response\HttpStatus;
use RuntimeException;
use Throwable;

/**
 * 可预期的业务失败：由 ExceptionHandle 转成 AjaxResult，不记错误日志。
 */
class BusinessException extends RuntimeException
{
    public function __construct(
        string $message = '业务异常',
        private int $businessCode = HttpStatus::ERROR,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $businessCode, $previous);
    }

    public function getBusinessCode(): int
    {
        return $this->businessCode;
    }

    public static function of(string $message, int $code = HttpStatus::ERROR, ?Throwable $previous = null): self
    {
        return new self($message, $code, $previous);
    }
}
