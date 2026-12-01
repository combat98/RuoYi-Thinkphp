<?php
declare(strict_types=1);

namespace app\common\utils;

use app\infrastructure\database\DateRange;
use DateTimeImmutable;

/**
 * 日期时间工具类
 */
class DateUtils
{
    public const FORMAT_DATETIME = 'Y-m-d H:i:s';
    public const FORMAT_DATE = 'Y-m-d';

    public static function now(string $format = self::FORMAT_DATETIME): string
    {
        return (new DateTimeImmutable('now'))->format($format);
    }

    public static function today(): string
    {
        return self::now(self::FORMAT_DATE);
    }

    public static function applyRange($query, array $params, string $column = 'create_time'): void
    {
        DateRange::apply($query, $params, $column);
    }
}
