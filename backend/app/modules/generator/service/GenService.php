<?php
declare(strict_types=1);

namespace app\modules\generator\service;

use app\infrastructure\database\PostgresCatalog;
use app\modules\generator\support\GenCodeBuilder;
use app\modules\generator\support\GenUtils;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\generator\model\GenTable;
use app\modules\generator\model\GenTableColumn;
use think\db\PDOConnection;
use think\facade\Db;

/**
 * 代码生成业务逻辑
 */
class GenService extends BaseService
{
    public function list(array $filters, int $pageNum, int $pageSize): array
    {
        $query = GenTable::order($this->orderColumn($filters), $this->orderDir($filters));
        if (!empty($filters['table_name'])) {
            $query->whereLike('table_name', '%' . $filters['table_name'] . '%');
        }
        if (!empty($filters['table_comment'])) {
            $query->whereLike('table_comment', '%' . $filters['table_comment'] . '%');
        }
        if (!empty($filters['begin_time']) && !empty($filters['end_time'])) {
            $query->whereBetweenTime('create_time', $filters['begin_time'] . ' 00:00:00', $filters['end_time'] . ' 23:59:59');
        }
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function dbList(array $filters, int $pageNum, int $pageSize): array
    {
        $connection = Db::connect();
        $postgres = $connection->getConfig('type') === 'pgsql';
        $imported = GenTable::column('table_name') ?: [];
        $exclude = array_merge($imported, ['gen_table', 'gen_table_column']);

        $query = $postgres ? PostgresCatalog::tables() : Db::table('information_schema.tables')
            ->where('table_schema', (string) $connection->getConfig('database'))
            ->where('table_type', 'BASE TABLE');
        if ($exclude !== []) {
            $query->whereNotIn('table_name', $exclude);
        }
        if (!empty($filters['table_name'])) {
            $query->whereLike('table_name', '%' . $filters['table_name'] . '%');
        }
        if (!empty($filters['table_comment'])) {
            $query->whereLike('table_comment', '%' . $filters['table_comment'] . '%');
        }

        $total = (clone $query)->count();
        $rows = $query->field($postgres ? 'table_name, table_comment' : 'table_name, table_comment, create_time, update_time')
            ->order('table_name')
            ->page($pageNum, $pageSize)
            ->select()
            ->toArray();

        // MySQL information_schema 可能返回大写字段名
        $normalized = [];
        foreach ($rows as $row) {
            $map = [];
            foreach ($row as $k => $v) {
                $map[strtolower((string) $k)] = $v;
            }
            $normalized[] = [
                'table_name' => $map['table_name'] ?? '',
                'table_comment' => $map['table_comment'] ?? '',
                'create_time' => $map['create_time'] ?? null,
                'update_time' => $map['update_time'] ?? null,
            ];
        }
        return [$normalized, $total];
    }

    public function getInfoBundle(int $tableId): array
    {
        $table = $this->find($tableId);
        $info = $table->toArray();
        unset($info['columns']);

        $options = GenUtils::decodeOptions($table->options);
        $info['treeCode'] = $options['treeCode'] ?? null;
        $info['treeParentCode'] = $options['treeParentCode'] ?? null;
        $info['treeName'] = $options['treeName'] ?? null;
        $info['parentMenuId'] = isset($options['parentMenuId']) ? (int) $options['parentMenuId'] : null;
        $info['view'] = (($options['genView'] ?? '0') === '1' || ($options['genView'] ?? false) === true);

        $tables = GenTable::with(['columns'])->order('table_id')->select();
        $tableList = [];
        foreach ($tables as $t) {
            $row = $t->toArray();
            $row['columns'] = $t->columns ? $t->columns->toArray() : [];
            $tableList[] = $row;
        }

        $rows = [];
        foreach ($table->columns as $c) {
            $row = $c->toArray();
            $row['java_type'] = GenUtils::normalizePhpType((string) ($row['java_type'] ?? 'string'));
            $rows[] = $row;
        }

        return [
            'info' => $info,
            'rows' => $rows,
            'tables' => $tableList,
        ];
    }

    public function importTables(string $tables, string $operator): void
    {
        $names = array_unique(array_filter(array_map('trim', explode(',', $tables))));
        foreach ($names as $tableName) {
            if ($this->findTableByName($tableName)) {
                continue;
            }
            Db::startTrans();
            try {
                $this->importOne($tableName, $operator);
                Db::commit();
            } catch (\Throwable $e) {
                Db::rollback();
                throw $e;
            }
        }
    }

    public function createTable(string $sql, string $operator): void
    {
        $sql = trim($sql);
        if ($sql === '') {
            throw new BusinessException('请输入建表语句');
        }
        $connection = Db::connect();
        $postgres = $connection->getConfig('type') === 'pgsql';
        if ($postgres && preg_match('/\$(?:[a-zA-Z_][a-zA-Z0-9_]*)?\$/', $sql)) {
            throw new BusinessException('PostgreSQL 建表语句请使用普通单引号字符串');
        }

        $statements = [];
        foreach ($this->splitSqlStatements($sql) as $statement) {
            $statement = trim($statement);
            if ($statement === '') {
                continue;
            }
            if (!preg_match('/^\s*CREATE\s+TABLE\b/i', $statement)) {
                throw new BusinessException('仅允许执行 CREATE TABLE 语句');
            }
            $this->assertSafeCreateTableSql($statement);
            $statements[] = $statement;
        }

        if ($statements === []) {
            throw new BusinessException('未能解析出表名，请检查建表语句');
        }
        if ($postgres) {
            $this->createPostgresTables($connection, $statements, $operator);
            return;
        }

        $created = [];
        foreach ($statements as $statement) {
            if (!preg_match('/^\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?(?:`?([a-zA-Z0-9_]+)`?\.)?`?([a-zA-Z0-9_]+)`?/i', $statement, $m)) {
                throw new BusinessException('未能解析出有效建表定义');
            }
            if (!empty($m[1])) {
                $currentDb = (string) $connection->getConfig('database');
                if (strtolower($m[1]) !== strtolower($currentDb)) {
                    throw new BusinessException('不允许跨数据库创建数据表');
                }
            }
            $tableName = !empty($m[2]) ? $m[2] : $m[1];
            Db::execute($statement);
            $created[] = $tableName;
        }
        $this->importTables(implode(',', array_unique($created)), $operator);
    }

    /** PostgreSQL 支持事务 DDL，导入元数据失败时一并回滚建表。 */
    private function createPostgresTables(PDOConnection $connection, array $statements, string $operator): void
    {
        $connection->transaction(function () use ($connection, $statements, $operator): void {
            $names = [];
            $tablePattern = '/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?'
                . '(?:(?:public|"public")\.)?(?:"(?<quoted>[a-z_][a-z0-9_]*)"|(?<plain>[a-z_][a-z0-9_]*))\s*\(/i';
            foreach ($statements as $statement) {
                if (!preg_match($tablePattern, $statement, $match)) {
                    throw new BusinessException('仅允许在 PostgreSQL public 模式下创建普通数据表');
                }
                // PostgreSQL 会折叠未加引号的标识符。生成的 PHP 与前端按小写表名对接。
                $name = $match['quoted'] !== '' ? $match['quoted'] : strtolower($match['plain']);
                if (strlen($name) > 63 || $name !== strtolower($name)) {
                    throw new BusinessException('PostgreSQL 生成器要求表名为不超过 63 个字符的小写标识符');
                }
                $connection->execute($statement);
                $names[] = $name;
            }
            $this->importTables(implode(',', $names), $operator);
        });
    }

    public function update(array $data, string $operator): void
    {
        $table = $this->find((int) ($data['table_id'] ?? 0));
        foreach ([
            'table_name', 'table_comment', 'class_name', 'tpl_category', 'tpl_web_type',
            'package_name', 'module_name', 'business_name', 'function_name', 'function_author',
            'gen_type', 'gen_path', 'remark', 'sub_table_name', 'sub_table_fk_name', 'form_col_num',
        ] as $field) {
            if (array_key_exists($field, $data)) {
                $table->{$field} = $data[$field];
            }
        }

        if (array_key_exists('params', $data) && is_array($data['params'])) {
            $table->options = GenUtils::encodeOptions(
                GenUtils::optionsFromParams($data['params'], $table->options)
            );
        } elseif (array_key_exists('options', $data)) {
            $table->options = is_array($data['options'])
                ? GenUtils::encodeOptions($data['options'])
                : (string) $data['options'];
        }

        $table->update_by = $operator;
        // 加固：标识符与生成路径校验，防止模板注入 / 任意写文件
        if (isset($table->class_name)) {
            $table->class_name = GenUtils::assertPhpIdentifier((string) $table->class_name, '类名');
        }
        if (isset($table->module_name)) {
            $table->module_name = GenUtils::assertPhpIdentifier((string) $table->module_name, '模块名');
        }
        if (isset($table->business_name)) {
            $table->business_name = GenUtils::assertPhpIdentifier((string) $table->business_name, '业务名');
        }
        if (isset($table->function_name)) {
            $table->function_name = GenUtils::sanitizeComment((string) $table->function_name);
        }
        if (isset($table->function_author)) {
            $table->function_author = GenUtils::sanitizeComment((string) $table->function_author);
        }
        if (isset($table->gen_path)) {
            GenUtils::assertSafeGenPath((string) $table->gen_path);
        }

        Db::startTrans();
        try {
            $table->save();

            if (!empty($data['columns']) && is_array($data['columns'])) {
                $tableId = (int) $table->table_id;
                foreach ($data['columns'] as $colData) {
                    // 必须同时匹配 table_id，防止跨表篡改其他生成表的字段配置
                    $column = GenTableColumn::where('column_id', (int) ($colData['column_id'] ?? 0))
                        ->where('table_id', $tableId)
                        ->find();
                    if (!$column) {
                        continue;
                    }
                    foreach ([
                        'column_comment', 'java_type', 'java_field', 'is_pk', 'is_increment', 'is_required',
                        'is_insert', 'is_edit', 'is_list', 'is_query', 'query_type', 'html_type', 'dict_type', 'sort',
                    ] as $field) {
                        if (array_key_exists($field, $colData)) {
                            $column->{$field} = $colData[$field];
                        }
                    }
                    if (array_key_exists('column_comment', $colData)) {
                        $column->column_comment = GenUtils::sanitizeComment((string) $colData['column_comment']);
                    }
                    if (array_key_exists('java_type', $colData)) {
                        $column->java_type = GenUtils::normalizePhpType((string) $colData['java_type']);
                    }
                    $column->update_by = $operator;
                    $column->save();
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function remove(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) {
            return;
        }
        GenTableColumn::whereIn('table_id', $ids)->delete();
        GenTable::whereIn('table_id', $ids)->delete();
    }

    public function synchDb(string $tableName, string $operator): void
    {
        $table = $this->findTableByName($tableName);
        if (!$table) {
            throw new BusinessException('表配置不存在');
        }
        $dbCols = $this->dbColumns($tableName);
        if ($dbCols === []) {
            throw new BusinessException("表 {$tableName} 不存在");
        }

        Db::startTrans();
        try {
            $existing = [];
            foreach (GenTableColumn::where('table_id', $table->table_id)->select() as $col) {
                $existing[$col->column_name] = $col;
            }

            $dbNames = [];
            $sort = 1;
            foreach ($dbCols as $col) {
                $name = (string) ($col['column_name'] ?? '');
                if ($name === '') {
                    continue;
                }
                $dbNames[] = $name;
                $init = GenUtils::initColumnField($col, $sort++);
                if (isset($existing[$name])) {
                    $old = $existing[$name];
                    $old->column_type = $init['column_type'];
                    $old->java_type = $init['java_type'];
                    $old->is_pk = $init['is_pk'];
                    $old->is_increment = $init['is_increment'];
                    $old->sort = $init['sort'];
                    if ($old->column_comment === null || $old->column_comment === '') {
                        $old->column_comment = $init['column_comment'];
                    }
                    $old->update_by = $operator;
                    $old->save();
                } else {
                    $column = new GenTableColumn();
                    $column->table_id = $table->table_id;
                    foreach ($init as $k => $v) {
                        $column->{$k} = $v;
                    }
                    $column->create_by = $operator;
                    $column->save();
                }
            }
            GenTableColumn::where('table_id', $table->table_id)->whereNotIn('column_name', $dbNames)->delete();
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function preview(int $tableId): array
    {
        return (new GenCodeBuilder($this->find($tableId), (string) Db::connect()->getConfig('type')))->preview();
    }

    public function genCode(string $tableName, bool $writeDisk = false): array
    {
        $table = $this->findTableByName($tableName);
        if (!$table) {
            throw new BusinessException('表配置不存在');
        }
        $builder = new GenCodeBuilder($table, (string) Db::connect()->getConfig('type'));
        $files = $builder->files();
        $map = [];
        foreach ($files as $file) {
            $map[$file['template']] = $file['content'];
            if ($writeDisk || (string) $table->gen_type === '1') {
                $this->writeGeneratedFile($table, $file['path'], $file['content']);
            }
        }
        return $map;
    }

    /** @return list<array{path:string,content:string,template:string}> */
    public function genCodeFiles(string $tableName): array
    {
        $table = $this->findTableByName($tableName);
        if (!$table) {
            throw new BusinessException('表配置不存在');
        }
        return (new GenCodeBuilder($table, (string) Db::connect()->getConfig('type')))->files();
    }

    /**
     * 批量生成必须全部成功；任何表失败都不留下可被误下载的部分压缩包。
     *
     * @throws BusinessException 未选择表或表配置不存在
     */
    public function createArchive(string $tables, string $zipPath): void
    {
        $names = array_values(array_unique(array_filter(
            array_map('trim', explode(',', $tables)),
            static fn (string $name): bool => $name !== ''
        )));
        if ($names === []) {
            throw new BusinessException('请选择要生成的表');
        }

        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('创建代码压缩包失败');
        }

        $complete = false;
        try {
            foreach ($names as $name) {
                foreach ($this->genCodeFiles($name) as $file) {
                    if (!$zip->addFromString($file['path'], $file['content'])) {
                        throw new \RuntimeException('写入代码压缩包失败');
                    }
                }
            }
            $complete = true;
        } finally {
            $closed = $zip->close();
            if ((!$complete || !$closed) && is_file($zipPath)) {
                unlink($zipPath);
            }
        }
        if (!$closed) {
            throw new \RuntimeException('保存代码压缩包失败');
        }
    }

    public function find(int $tableId): GenTable
    {
        $table = GenTable::with(['columns'])->find($tableId);
        if (!$table) {
            throw new BusinessException('表配置不存在');
        }
        return $table;
    }

    private function findTableByName(string $tableName): ?GenTable
    {
        return GenTable::with(['columns'])->where('table_name', $tableName)->find();
    }

    private function dbColumns(string $tableName): array
    {
        $connection = Db::connect();
        if ($connection->getConfig('type') === 'pgsql') {
            return PostgresCatalog::columns($tableName);
        }
        $database = (string) $connection->getConfig('database');
        $rows = Db::table('information_schema.columns')
            ->where('table_schema', $database)
            ->where('table_name', $tableName)
            ->order('ordinal_position')
            ->select()
            ->toArray();
        $result = [];
        foreach ($rows as $col) {
            $arr = [];
            foreach ($col as $k => $v) {
                $arr[strtolower((string) $k)] = $v;
            }
            $result[] = $arr;
        }
        return $result;
    }

    private function importOne(string $tableName, string $operator): void
    {
        $dbCols = $this->dbColumns($tableName);
        if ($dbCols === []) {
            throw new BusinessException("表 {$tableName} 不存在");
        }
        $connection = Db::connect();
        $tableQuery = $connection->getConfig('type') === 'pgsql'
            ? PostgresCatalog::tables()
            : Db::table('information_schema.tables')->where('table_schema', (string) $connection->getConfig('database'));
        $comment = $tableQuery->where('table_name', $tableName)->value('table_comment');

        $package = (string) config('ruoyi.gen_package', 'app\\modules');
        $table = new GenTable();
        $table->table_name = $tableName;
        $table->table_comment = (string) ($comment ?? '');
        $table->class_name = GenUtils::convertClassName($tableName, (string) config('ruoyi.gen_table_prefix', 'sys_'));
        $table->tpl_category = 'crud';
        $table->tpl_web_type = 'element-plus';
        $table->package_name = $package;
        $modName = GenUtils::moduleName($package);
        $table->module_name = in_array($modName, ['controller', 'modules'], true) ? 'business' : $modName;
        $table->business_name = GenUtils::businessName($tableName);
        $table->function_name = $table->table_comment ?: $tableName;
        $table->function_author = $operator ?: (string) config('ruoyi.gen_author', 'ruoyi');
        $table->gen_type = '0';
        $table->gen_path = '/';
        $table->options = '{}';
        $table->create_by = $operator;
        $table->save();

        $sort = 1;
        foreach ($dbCols as $col) {
            $init = GenUtils::initColumnField($col, $sort++);
            $column = new GenTableColumn();
            $column->table_id = $table->table_id;
            foreach ($init as $k => $v) {
                $column->{$k} = $v;
            }
            $column->create_by = $operator;
            $column->save();
        }
    }

    private function writeGeneratedFile(GenTable $table, string $relativePath, string $content): void
    {
        if (str_contains($relativePath, '..')) {
            throw new BusinessException('非法生成路径');
        }
        $root = $this->resolveGenRoot($table);
        $full = $root . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
        $dir = dirname($full);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        file_put_contents($full, $content);
    }

    private function resolveGenRoot(GenTable $table): string
    {
        $default = runtime_path() . 'generated';
        if (!is_dir($default)) {
            mkdir($default, 0755, true);
        }
        $defaultReal = realpath($default) ?: $default;

        $path = trim((string) ($table->gen_path ?? ''));
        if ($path === '' || $path === '/') {
            return $defaultReal;
        }
        // 禁止绝对路径与目录穿越，生成文件仅允许落在 runtime/generated 下
        if (
            str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('#^[A-Za-z]:[\\\\/]#', $path)
            || str_contains($path, '..')
        ) {
            throw new BusinessException('不允许使用绝对或非法的生成路径');
        }

        $full = $defaultReal . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR);
        if (!is_dir($full)) {
            mkdir($full, 0755, true);
        }
        $fullReal = realpath($full) ?: $full;
        if (!str_starts_with($fullReal, $defaultReal)) {
            throw new BusinessException('生成路径超出允许范围');
        }
        return $fullReal;
    }

    private function splitSqlStatements(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $len = strlen($sql);
        $inSingle = $inDouble = $inBacktick = $inLineComment = $inBlockComment = false;
        for ($i = 0; $i < $len; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $len ? $sql[$i + 1] : '';
            if ($inLineComment) {
                if ($ch === "\n" || $ch === "\r") {
                    $inLineComment = false;
                    $buffer .= ' ';
                }
                continue;
            }
            if ($inBlockComment) {
                if ($ch === '*' && $next === '/') {
                    $inBlockComment = false;
                    $i++;
                    $buffer .= ' ';
                }
                continue;
            }
            if (!$inSingle && !$inDouble && !$inBacktick) {
                if (($ch === '-' && $next === '-') || $ch === '#') {
                    $inLineComment = true;
                    if ($ch === '-') {
                        $i++;
                    }
                    continue;
                }
                if ($ch === '/' && $next === '*') {
                    $inBlockComment = true;
                    $i++;
                    continue;
                }
                if ($ch === ';') {
                    $statements[] = $buffer;
                    $buffer = '';
                    continue;
                }
            }
            if ($ch === "'" && !$inDouble && !$inBacktick) {
                $inSingle = !$inSingle;
            } elseif ($ch === '"' && !$inSingle && !$inBacktick) {
                $inDouble = !$inDouble;
            } elseif ($ch === '`' && !$inSingle && !$inDouble) {
                $inBacktick = !$inBacktick;
            }
            $buffer .= $ch;
        }
        $statements[] = $buffer;
        return $statements;
    }

    private function assertSafeCreateTableSql(string $statement): void
    {
        $normalized = preg_replace("/'(?:\\\\'|[^'])*'/", "''", $statement) ?? $statement;
        $normalized = preg_replace('/"(?:\\\\"|[^"])*"/', '""', $normalized) ?? $normalized;
        $normalized = preg_replace('/`[^`]*`/', '``', $normalized) ?? $normalized;
        if (preg_match('/\b(SELECT|UNION|INTO\s+OUTFILE|LOAD\s+DATA|PROCEDURE|FUNCTION|EXECUTE|PREPARE|CALL)\b/i', $normalized)
            || preg_match('/\bAS\s+SELECT\b/i', $normalized)
            || preg_match('/\b(DROP|DELETE|TRUNCATE|ALTER|UPDATE|INSERT|REPLACE|GRANT|REVOKE|RENAME)\b/i', $normalized)
            || preg_match('/\b(LIKE|DATA\s+DIRECTORY|INDEX\s+DIRECTORY|TABLESPACE)\b/i', $normalized)) {
            throw new BusinessException('仅允许标准 CREATE TABLE 建表定义');
        }
    }

    private function orderColumn(array $filters): string
    {
        $orderMap = [
            'tableId' => 'table_id',
            'tableName' => 'table_name',
            'tableComment' => 'table_comment',
            'createTime' => 'create_time',
            'updateTime' => 'update_time',
        ];
        $orderColumn = (string) ($filters['order_by_column'] ?? 'tableId');
        return $orderMap[$orderColumn] ?? 'table_id';
    }

    private function orderDir(array $filters): string
    {
        return in_array(strtolower((string) ($filters['is_asc'] ?? '')), ['asc', 'ascending'], true) ? 'asc' : 'desc';
    }
}
