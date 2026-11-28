<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\core\BaseController;
use think\facade\Db;

/**
 * 数据监控（MySQL 连接/表，兼容前端 druid 页面）
 */
class DruidController extends BaseController
{
    public function getInfo()
    {
        $healthy = false;
        try {
            Db::query('SELECT 1');
            $healthy = true;
        } catch (\Throwable) {
            $healthy = false;
        }

        $status = $this->mysqlStatus([
            'Threads_connected',
            'Threads_running',
            'Max_used_connections',
            'Aborted_connects',
            'Connections',
            'Slow_queries',
        ]);
        $maxOpen = (int) ($this->mysqlVariable('max_connections') ?: 100);
        $open = (int) ($status['Threads_connected'] ?? 0);
        $inUse = (int) ($status['Threads_running'] ?? 0);
        $dbName = $this->currentDatabase();

        return $this->data([
            'name' => $dbName ?: 'ry-thinkphp',
            'driver' => 'mysql',
            'healthy' => $healthy,
            'maxOpenConnections' => $maxOpen,
            'openConnections' => $open,
            'inUse' => $inUse,
            'idle' => max(0, $open - $inUse),
            'waitCount' => (int) ($status['Aborted_connects'] ?? 0),
            'waitDurationMs' => 0,
            'maxIdleClosed' => 0,
            'maxIdleTimeClosed' => 0,
            'maxLifetimeClosed' => (int) ($status['Max_used_connections'] ?? 0),
            'totalConnections' => (int) ($status['Connections'] ?? 0),
            'slowQueries' => (int) ($status['Slow_queries'] ?? 0),
        ]);
    }

    public function tables()
    {
        $dbName = $this->currentDatabase();
        $tableName = trim((string) $this->request->param('tableName', ''));

        $query = Db::table('information_schema.tables')
            ->whereRaw('table_schema = DATABASE()')
            ->where('table_type', 'BASE TABLE')
            ->field([
                'table_name AS tableName',
                "IFNULL(engine, '') AS engine",
                'IFNULL(table_rows, 0) AS tableRows',
                'IFNULL(data_length, 0) AS dataLength',
                'IFNULL(index_length, 0) AS indexLength',
                'IFNULL(data_free, 0) AS dataFree',
                "IFNULL(table_collation, '') AS tableCollation",
                'create_time AS createTime',
                'update_time AS updateTime',
                "IFNULL(table_comment, '') AS tableComment",
            ])
            ->orderRaw('(IFNULL(data_length, 0) + IFNULL(index_length, 0)) DESC, table_name ASC');

        if ($tableName !== '') {
            $query->whereLike('table_name', '%' . $tableName . '%');
        }

        $rows = $query->select()->toArray();
        $totalRows = 0;
        $dataSize = 0;
        $indexSize = 0;
        $tables = [];
        foreach ($rows as $row) {
            $dataLength = (int) ($row['dataLength'] ?? 0);
            $indexLength = (int) ($row['indexLength'] ?? 0);
            $tableRows = (int) ($row['tableRows'] ?? 0);
            $totalRows += $tableRows;
            $dataSize += $dataLength;
            $indexSize += $indexLength;
            $tables[] = [
                'tableName' => (string) ($row['tableName'] ?? ''),
                'engine' => (string) ($row['engine'] ?? ''),
                'tableRows' => $tableRows,
                'dataLength' => $dataLength,
                'indexLength' => $indexLength,
                'dataFree' => (int) ($row['dataFree'] ?? 0),
                'totalLength' => $dataLength + $indexLength,
                'tableCollation' => (string) ($row['tableCollation'] ?? ''),
                'createTime' => $this->formatTime($row['createTime'] ?? null),
                'updateTime' => $this->formatTime($row['updateTime'] ?? null),
                'tableComment' => (string) ($row['tableComment'] ?? ''),
            ];
        }

        return $this->data([
            'database' => $dbName,
            'tableCount' => count($tables),
            'totalRows' => $totalRows,
            'totalSize' => $dataSize + $indexSize,
            'dataSize' => $dataSize,
            'indexSize' => $indexSize,
            'tables' => $tables,
        ]);
    }

    private function currentDatabase(): string
    {
        try {
            $row = Db::query('SELECT DATABASE() AS db');
            return (string) ($row[0]['db'] ?? '');
        } catch (\Throwable) {
            return '';
        }
    }

    /** @param list<string> $names */
    private function mysqlStatus(array $names): array
    {
        $map = [];
        foreach ($names as $name) {
            if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                continue;
            }
            try {
                $rows = Db::query("SHOW GLOBAL STATUS LIKE '{$name}'");
                if (!empty($rows[0])) {
                    $map[(string) ($rows[0]['Variable_name'] ?? $name)] = (string) ($rows[0]['Value'] ?? '');
                }
            } catch (\Throwable) {
                // ignore
            }
        }
        return $map;
    }

    private function mysqlVariable(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
            return '';
        }
        try {
            $rows = Db::query("SHOW VARIABLES LIKE '{$name}'");
            return (string) ($rows[0]['Value'] ?? '');
        } catch (\Throwable) {
            return '';
        }
    }

    private function formatTime(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        $ts = strtotime((string) $value);
        return $ts ? date('Y-m-d H:i:s', $ts) : (string) $value;
    }
}
