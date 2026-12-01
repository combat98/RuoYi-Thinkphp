<?php
declare(strict_types=1);

namespace app\core\exception;

/**
 * 可直接展示给用户的输入校验失败。
 * 继承 InvalidArgumentException，兼容工具类原有的异常捕获约定。
 */
class InputException extends \InvalidArgumentException
{
}
