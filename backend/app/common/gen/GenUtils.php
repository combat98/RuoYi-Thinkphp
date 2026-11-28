<?php
declare(strict_types=1);

namespace app\common\gen;

/**
 * 代码生成工具
 */
class GenUtils
{
    public const BASE_ENTITY = [
        'create_by', 'create_time', 'update_by', 'update_time', 'remark',
    ];

    public const TREE_ENTITY = [
        'parent_name', 'parent_id', 'order_num', 'ancestors',
    ];

    public static function studly(string $value): string
    {
        $value = str_replace(['-', '_'], ' ', $value);
        return str_replace(' ', '', ucwords($value));
    }

    public static function camel(string $value): string
    {
        return lcfirst(self::studly($value));
    }

    public static function convertClassName(string $tableName, string $tablePrefix = 'sys_'): string
    {
        $name = $tableName;
        foreach (explode(',', $tablePrefix) as $prefix) {
            $prefix = trim($prefix);
            if ($prefix !== '' && str_starts_with($name, $prefix)) {
                $name = substr($name, strlen($prefix));
                break;
            }
        }
        return self::studly($name);
    }

    public static function businessName(string $tableName): string
    {
        $pos = strrpos($tableName, '_');
        $part = $pos === false ? $tableName : substr($tableName, $pos + 1);
        return self::camel($part);
    }

    public static function moduleName(string $packageName): string
    {
        $parts = explode('\\', trim($packageName, '\\'));
        $end = end($parts) ?: 'business';
        return strtolower((string) $end);
    }

    public static function initColumnField(array $col, int $sort = 1): array
    {
        $name = (string) ($col['column_name'] ?? '');
        $type = strtolower((string) ($col['column_type'] ?? 'varchar'));
        $comment = (string) ($col['column_comment'] ?? '');
        $isPk = (($col['column_key'] ?? '') === 'PRI') ? '1' : '0';
        $extra = strtolower((string) ($col['extra'] ?? ''));
        $nullable = strtoupper((string) ($col['is_nullable'] ?? 'YES'));

        $phpType = self::mapPhpType($type);
        $htmlType = self::mapHtmlType($name, $type, $comment);
        $queryType = self::mapQueryType($name, $htmlType);

        $isInsert = '1';
        $isEdit = '1';
        $isList = '1';
        $isQuery = '1';

        if ($isPk === '1') {
            $isInsert = '0';
            $isEdit = '0';
        }
        if (in_array($name, self::BASE_ENTITY, true)) {
            $isInsert = '0';
            $isEdit = '0';
            $isQuery = '0';
            if (in_array($name, ['create_by', 'update_by', 'update_time'], true)) {
                $isList = '0';
            }
        }

        return [
            'column_name' => $name,
            'column_comment' => $comment,
            'column_type' => (string) ($col['column_type'] ?? $type),
            'java_type' => $phpType,
            'java_field' => self::camel($name),
            'is_pk' => $isPk,
            'is_increment' => str_contains($extra, 'auto_increment') ? '1' : '0',
            'is_required' => ($nullable === 'NO' && $isPk !== '1') ? '1' : '0',
            'is_insert' => $isInsert,
            'is_edit' => $isEdit,
            'is_list' => $isList,
            'is_query' => $isQuery,
            'query_type' => $queryType,
            'html_type' => $htmlType,
            'dict_type' => self::guessDictType($name, $comment),
            'sort' => $sort,
        ];
    }

    public static function mapPhpType(string $columnType): string
    {
        $type = strtolower($columnType);
        if (str_contains($type, 'bigint') || str_contains($type, 'int')) {
            if (str_contains($type, 'tinyint(1)') || preg_match('/^tinyint\(1\)/', $type)) {
                return 'bool';
            }
            return 'int';
        }
        if (str_contains($type, 'decimal') || str_contains($type, 'numeric') || str_contains($type, 'double') || str_contains($type, 'float')) {
            return 'float';
        }
        if (str_contains($type, 'datetime') || str_contains($type, 'timestamp') || $type === 'date' || str_contains($type, 'time')) {
            return 'datetime';
        }
        return 'string';
    }

    public static function normalizePhpType(string $type): string
    {
        return match ($type) {
            'Long', 'Integer', 'int' => 'int',
            'Boolean', 'bool' => 'bool',
            'BigDecimal', 'Double', 'float' => 'float',
            'Date', 'datetime' => 'datetime',
            'String', 'string' => 'string',
            default => 'string',
        };
    }

    public static function mapPhpCast(string $phpType): ?string
    {
        return match (self::normalizePhpType($phpType)) {
            'int' => 'integer',
            'bool' => 'boolean',
            'float' => 'float',
            'datetime' => 'datetime',
            default => null,
        };
    }

    public static function isDateType(string $phpType): bool
    {
        return self::normalizePhpType($phpType) === 'datetime';
    }

    public static function mapHtmlType(string $name, string $columnType, string $comment = ''): string
    {
        $type = strtolower($columnType);
        $lower = strtolower($name);
        $cmt = strtolower($comment);

        if (str_contains($type, 'text')) {
            return 'textarea';
        }
        if (str_contains($type, 'datetime') || str_contains($type, 'timestamp') || $type === 'date') {
            return 'datetime';
        }
        if (str_ends_with($lower, 'status') || str_contains($cmt, '状态')) {
            return 'radio';
        }
        if (str_ends_with($lower, 'type') || str_ends_with($lower, 'sex') || str_contains($cmt, '类型')) {
            return 'select';
        }
        if (str_contains($lower, 'image') || str_contains($lower, 'avatar') || str_contains($cmt, '图片')) {
            return 'imageUpload';
        }
        if (str_contains($lower, 'file') || str_contains($cmt, '文件')) {
            return 'fileUpload';
        }
        if (str_contains($lower, 'content') || str_contains($cmt, '内容') || str_contains($cmt, '富文本')) {
            return (str_contains($type, 'text') || self::varcharLength($type) >= 500) ? 'editor' : 'textarea';
        }
        if (self::varcharLength($type) >= 500) {
            return 'textarea';
        }
        return 'input';
    }

    public static function mapQueryType(string $name, string $htmlType): string
    {
        $lower = strtolower($name);
        if (str_ends_with($lower, 'name') || str_contains($lower, 'title') || str_contains($lower, 'remark')) {
            return 'LIKE';
        }
        if ($htmlType === 'datetime' || str_ends_with($lower, 'time') || str_ends_with($lower, 'date')) {
            return 'BETWEEN';
        }
        return 'EQ';
    }

    public static function guessDictType(string $name, string $comment = ''): string
    {
        $lower = strtolower($name);
        if (str_ends_with($lower, 'status') || str_contains($comment, '状态')) {
            return 'sys_normal_disable';
        }
        if (str_ends_with($lower, 'sex') || str_contains($comment, '性别')) {
            return 'sys_user_sex';
        }
        if (str_ends_with($lower, 'type') && str_contains($comment, '公告')) {
            return 'sys_notice_type';
        }
        return '';
    }

    public static function varcharLength(string $columnType): int
    {
        if (preg_match('/(?:varchar|char)\((\d+)\)/i', $columnType, $m)) {
            return (int) $m[1];
        }
        return 0;
    }

    public static function pkColumn(iterable $columns): mixed
    {
        foreach ($columns as $column) {
            $isPk = is_array($column) ? ($column['is_pk'] ?? '') : ($column->is_pk ?? '');
            if ((string) $isPk === '1') {
                return $column;
            }
        }
        return null;
    }

    public static function encodeOptions(array $options): string
    {
        return json_encode($options, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
    }

    public static function decodeOptions(?string $options): array
    {
        if (!$options) {
            return [];
        }
        $decoded = json_decode($options, true);
        return is_array($decoded) ? $decoded : [];
    }

    public static function optionsFromParams(array $params, ?string $existing = null): array
    {
        $options = self::decodeOptions($existing);
        $map = [
            'tree_code' => 'treeCode',
            'treeCode' => 'treeCode',
            'tree_parent_code' => 'treeParentCode',
            'treeParentCode' => 'treeParentCode',
            'tree_name' => 'treeName',
            'treeName' => 'treeName',
            'parent_menu_id' => 'parentMenuId',
            'parentMenuId' => 'parentMenuId',
            'gen_view' => 'genView',
            'genView' => 'genView',
        ];
        foreach ($map as $from => $to) {
            if (array_key_exists($from, $params) && $params[$from] !== null && $params[$from] !== '') {
                $options[$to] = $params[$from];
            }
        }
        return $options;
    }

    public static function assertPhpIdentifier(string $value, string $label = '标识符'): string
    {
        $value = trim($value);
        if ($value === '' || !preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $value)) {
            throw new \app\exception\InputException($label . '格式不正确');
        }
        return $value;
    }

    /** 注释/展示字段：去掉可打断 PHP/SQL 注释的序列 */
    public static function sanitizeComment(string $value): string
    {
        $value = str_replace(["\0", '*/', '/*', '--'], '', $value);
        return trim(preg_replace('/[\r\n]+/', ' ', $value) ?? $value);
    }

    /** SQL 单引号字面量内容转义（MySQL：' → ''） */
    public static function escapeSqlLiteral(string $value): string
    {
        return str_replace("'", "''", $value);
    }

    /** 双引号 JS 字符串内容转义 */
    public static function escapeJsDoubleQuoted(string $value): string
    {
        return addcslashes($value, "\\\"\n\r\t");
    }

    /** 单引号 JS 字符串内容转义 */
    public static function escapeJsSingleQuoted(string $value): string
    {
        return addcslashes($value, "\\'\n\r\t");
    }

    /** 单引号 PHP 字符串内容转义 */
    public static function escapePhpSingleQuoted(string $value): string
    {
        return str_replace(['\\', '\''], ['\\\\', '\\\''], $value);
    }

    /** Vue/HTML 双引号属性值转义 */
    public static function escapeVueAttr(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function assertSafeGenPath(string $path): string
    {
        $path = trim($path);
        if ($path === '' || $path === '/') {
            return '/';
        }
        if (
            str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path)
            || str_contains($path, '..')
        ) {
            throw new \app\exception\InputException('不允许使用绝对或非法的生成路径');
        }
        return $path;
    }
}
