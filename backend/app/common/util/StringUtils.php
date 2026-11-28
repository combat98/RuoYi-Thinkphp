<?php
declare(strict_types=1);

namespace app\common\util;

use app\common\gen\GenUtils;
use app\common\http\CamelCase;

/**
 * 字符串与命名转换工具类
 */
class StringUtils
{
    public static function toCamelCase(string $value): string
    {
        return GenUtils::camel($value);
    }

    public static function toPascalCase(string $value): string
    {
        return GenUtils::studly($value);
    }

    public static function toSnakeCase(string $value): string
    {
        return CamelCase::snakeKey($value);
    }

    public static function keysToCamel(mixed $data): mixed
    {
        return CamelCase::keysToCamel($data);
    }

    public static function keysToSnake(mixed $data): mixed
    {
        return CamelCase::keysToSnake($data);
    }
}
