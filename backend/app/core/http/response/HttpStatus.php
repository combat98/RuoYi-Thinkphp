<?php
declare(strict_types=1);

namespace app\core\http\response;

class HttpStatus
{
    public const SUCCESS = 200;
    public const UNAUTHORIZED = 401;
    public const FORBIDDEN = 403;
    public const NOT_FOUND = 404;
    public const ERROR = 500;
    public const WARN = 601;
}
