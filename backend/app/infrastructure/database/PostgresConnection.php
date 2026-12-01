<?php
declare(strict_types=1);

namespace app\infrastructure\database;

use think\db\BaseQuery;
use think\db\connector\Pgsql;
use think\db\Raw;

/** 为项目固定 PostgreSQL 模式，并适配 Think ORM 的自增主键回读。 */
final class PostgresConnection extends Pgsql
{
    public function __construct(array $config = [])
    {
        // Think ORM 通过连接器类名实例化，内部仍需使用 pgsql 方言。
        $config['type'] = 'pgsql';
        parent::__construct($config);
    }

    protected function createPdo($dsn, $username, $password, $params)
    {
        $pdo = parent::createPdo($dsn, $username, $password, $params);
        // Think ORM 按 public 探测字段，实际查询与建表也固定使用同一模式。
        $pdo->exec("SET search_path TO public; SET client_encoding TO 'UTF8'; SET standard_conforming_strings TO on");
        return $pdo;
    }

    /** 普通分页的总数聚合不需要行排序，PostgreSQL 也不允许按未聚合列排序。 */
    public function aggregate(BaseQuery $query, string $aggregate, string | Raw $field, bool $force = false)
    {
        if (!$query->getOption('group')) {
            $query = (clone $query)->removeOption('order');
        }
        return parent::aggregate($query, $aggregate, $field, $force);
    }

    /** 无自增列的关联表不会推进序列，调用 LASTVAL 会使当前事务失效。 */
    public function getLastInsID(BaseQuery $query, ?string $sequence = null)
    {
        $column = $query->getAutoInc();
        if (!is_string($column) || $column === '') {
            return '';
        }
        $data = $query->getOption('data');
        if (isset($data[$column])) {
            return $this->autoInsIDType($query, (string) $data[$column]);
        }
        if ($sequence === null) {
            $table = $query->getTable();
            if (is_array($table)) {
                $table = key($table) ?: current($table);
            }
            // 按目标列获取序列，避免触发器推进其他序列时回读了其他表的 ID。
            $rows = $this->query('SELECT pg_get_serial_sequence(?, ?) AS sequence_name', [$table, $column]);
            $sequence = $rows[0]['sequence_name'] ?? null;
        }
        return $sequence === null ? '' : parent::getLastInsID($query, $sequence);
    }
}
