<?php
declare(strict_types=1);

namespace app\infrastructure\database;

use think\db\BaseQuery;
use think\facade\Db;

/** PostgreSQL public 模式的表结构和运行指标，供代码生成与数据库监控复用。 */
final class PostgresCatalog
{
    /** 返回可继续筛选、计数和分页的表元数据查询。 */
    public static function tables(): BaseQuery
    {
        $sql = <<<'SQL'
            SELECT c.relname AS table_name,
                   COALESCE(obj_description(c.oid, 'pg_class'), '') AS table_comment,
                   am.amname AS engine,
                   GREATEST(c.reltuples, 0)::bigint AS table_rows,
                   pg_table_size(c.oid) AS data_length,
                   pg_indexes_size(c.oid) AS index_length
            FROM pg_catalog.pg_class c
            JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
            LEFT JOIN pg_catalog.pg_am am ON am.oid = c.relam
            WHERE n.nspname = 'public' AND c.relkind IN ('r', 'p')
            SQL;
        return Db::table('(' . $sql . ') AS table_metadata');
    }

    /** 将系统目录字段转为生成器已有的列元数据格式。 */
    public static function columns(string $tableName): array
    {
        return Db::query(<<<'SQL'
            SELECT a.attname AS column_name,
                   format_type(a.atttypid, a.atttypmod) AS column_type,
                   COALESCE(col_description(c.oid, a.attnum), '') AS column_comment,
                   CASE WHEN a.attnotnull THEN 'NO' ELSE 'YES' END AS is_nullable,
                   CASE WHEN EXISTS (
                       SELECT 1 FROM pg_catalog.pg_constraint p
                       WHERE p.conrelid = c.oid AND p.contype = 'p' AND a.attnum = ANY(p.conkey)
                   ) THEN 'PRI' ELSE '' END AS column_key,
                   CASE WHEN pg_get_serial_sequence(format('%I.%I', n.nspname, c.relname), a.attname) IS NOT NULL
                        THEN 'auto_increment' ELSE '' END AS extra
            FROM pg_catalog.pg_attribute a
            JOIN pg_catalog.pg_class c ON c.oid = a.attrelid
            JOIN pg_catalog.pg_namespace n ON n.oid = c.relnamespace
            WHERE n.nspname = 'public' AND c.relname = ? AND c.relkind IN ('r', 'p')
                AND a.attnum > 0 AND NOT a.attisdropped
            ORDER BY a.attnum
            SQL, [$tableName]);
    }

    /** 查询当前库的会话数和累计连接数，与全实例的连接上限配合展示。 */
    public static function status(): array
    {
        $rows = Db::query(<<<'SQL'
            SELECT current_database() AS db,
                   current_setting('max_connections')::int AS max_connections,
                   (SELECT sessions FROM pg_catalog.pg_stat_database WHERE datname = current_database()) AS sessions,
                   COUNT(*) AS open_connections,
                   COUNT(*) FILTER (WHERE state = 'active') AS active_connections
            FROM pg_catalog.pg_stat_activity
            WHERE datname = current_database() AND backend_type = 'client backend'
            SQL);
        return $rows[0] ?? [];
    }
}
