<?php
declare(strict_types=1);

namespace app\common\utils;

class CamelCase
{
    /** 需要输出为 int 的字段（snake / camel 均可） */
    private const INT_FIELDS = [
        'id', 'total', 'page_num', 'page_size', 'pageNum', 'pageSize',
        'cost_time', 'costTime', 'business_type', 'businessType',
        'operator_type', 'operatorType', 'table_id', 'tableId',
        'column_id', 'columnId', 'sort', 'order_num', 'orderNum',
        'role_sort', 'roleSort', 'post_sort', 'postSort',
        'dict_sort', 'dictSort', 'config_id', 'configId',
        'notice_id', 'noticeId', 'info_id', 'infoId', 'oper_id', 'operId',
        'user_id', 'userId', 'role_id', 'roleId', 'dept_id', 'deptId',
        'menu_id', 'menuId', 'post_id', 'postId', 'parent_id', 'parentId',
        'dict_code', 'dictCode', 'dict_id', 'dictId',
    ];

    public static function convert(mixed $data, ?string $parentKey = null): mixed
    {
        if (!is_array($data)) {
            return $data;
        }
        $result = [];
        foreach ($data as $key => $value) {
            $camelKey = is_string($key) ? self::toCamel($key) : $key;
            if (is_array($value)) {
                // 列表下标没有字段名，沿用父级 key（如 roleIds）以便正确转 int
                $childParent = is_string($key) ? $key : $parentKey;
                $result[$camelKey] = self::convert($value, $childParent);
            } else {
                $fieldKey = is_string($key) ? $key : (string) ($parentKey ?? $camelKey);
                $result[$camelKey] = self::castValue($fieldKey, $value);
            }
        }
        return $result;
    }

    private static function castValue(string $key, mixed $value): mixed
    {
        if (!is_string($value) || $value === '' || !preg_match('/^-?\d+$/', $value)) {
            return $value;
        }
        // 过长数字保持字符串，避免精度丢失
        if (strlen(ltrim($value, '-')) > 15) {
            return $value;
        }
        $snake = self::toSnake($key);
        $camel = self::toCamel($key);
        if (
            in_array($key, self::INT_FIELDS, true)
            || in_array($snake, self::INT_FIELDS, true)
            || in_array($camel, self::INT_FIELDS, true)
            || str_ends_with($snake, '_id')
            || str_ends_with($snake, '_ids')
            || str_ends_with($snake, '_sort')
        ) {
            return (int) $value;
        }
        return $value;
    }

    public static function toCamel(string $key): string
    {
        return lcfirst(str_replace(' ', '', ucwords(str_replace('_', ' ', $key))));
    }

    public static function toSnake(string $key): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $key));
    }

    public static function requestToSnake(array $data): array
    {
        $result = [];
        foreach ($data as $key => $value) {
            $snake = self::toSnake((string) $key);
            $result[$snake] = is_array($value) && array_is_list($value) === false
                ? self::requestToSnake($value)
                : $value;
        }
        return $result;
    }
}
