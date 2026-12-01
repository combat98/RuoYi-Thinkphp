<?php
declare(strict_types=1);

namespace app\infrastructure\database;

/**
 * 解析若依前端 addDateRange 产生的 params[beginTime]/params[endTime]
 */
class DateRange
{
    /**
     * @param array<string,mixed> $params 已做过顶层 snake 转换的参数，或原始 param
     * @return array{0:?string,1:?string} [begin, end]
     */
    public static function extract(array $params): array
    {
        $nested = $params['params'] ?? null;
        $begin = null;
        $end = null;
        if (is_array($nested)) {
            $begin = $nested['beginTime'] ?? $nested['begin_time'] ?? null;
            $end = $nested['endTime'] ?? $nested['end_time'] ?? null;
        }
        $begin = $begin ?? $params['begin_time'] ?? $params['beginTime'] ?? null;
        $end = $end ?? $params['end_time'] ?? $params['endTime'] ?? null;
        $begin = is_string($begin) && $begin !== '' ? $begin : null;
        $end = is_string($end) && $end !== '' ? $end : null;
        return [$begin, $end];
    }

    /**
     * @param mixed $query think\db\Query
     * @param array<string,mixed> $params
     */
    public static function apply($query, array $params, string $column = 'create_time'): void
    {
        [$begin, $end] = self::extract($params);
        if ($begin) {
            $query->where($column, '>=', strlen($begin) <= 10 ? ($begin . ' 00:00:00') : $begin);
        }
        if ($end) {
            $query->where($column, '<=', strlen($end) <= 10 ? ($end . ' 23:59:59') : $end);
        }
    }
}
