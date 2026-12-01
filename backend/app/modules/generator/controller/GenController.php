<?php
declare(strict_types=1);

namespace app\modules\generator\controller;

use app\infrastructure\logging\OperLog;
use app\infrastructure\excel\ExcelExport;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\generator\service\GenService;

/**
 * 代码生成
 */
class GenController extends BaseController
{
    public function __construct(
        App $app,
        protected GenService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        // 前端 params.beginTime / params.endTime
        $raw = $this->request->param();
        if (isset($raw['params']) && is_array($raw['params'])) {
            $params['begin_time'] = $raw['params']['beginTime'] ?? $params['begin_time'] ?? null;
            $params['end_time'] = $raw['params']['endTime'] ?? $params['end_time'] ?? null;
        }
        [$rows, $total] = $this->service->list($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    public function dbList()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        [$rows, $total] = $this->service->dbList($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    public function getInfo($tableId)
    {
        try {
            $bundle = $this->service->getInfoBundle((int) $tableId);
            return $this->raw([
                'code' => 200,
                'msg' => '操作成功',
                'data' => $bundle,
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('代码生成', 2)]
    public function edit()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $raw = $this->request->put();
            if (isset($raw['params']) && is_array($raw['params'])) {
                $data['params'] = $raw['params'];
            }
            if (isset($data['columns']) && is_array($data['columns'])) {
                $data['columns'] = array_map(
                    fn ($c) => CamelCase::requestToSnake((array) $c),
                    $data['columns']
                );
            }
            $this->service->update($data, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('代码生成', 6)]
    public function importTable()
    {
        try {
            $tables = (string) $this->request->param('tables', '');
            $this->service->importTables($tables, $this->getUsername() ?: 'admin');
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('代码生成', 1)]
    public function createTable()
    {
        try {
            $sql = (string) ($this->request->param('sql') ?: $this->request->post('sql', ''));
            $this->service->createTable($sql, $this->getUsername() ?: 'admin');
            return $this->success('创建表成功');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function preview($tableId)
    {
        try {
            return $this->raw([
                'code' => 200,
                'msg' => '操作成功',
                'data' => $this->service->preview((int) $tableId),
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('代码生成', 3)]
    public function remove($tableIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $tableIds)));
        $this->service->remove($ids);
        return $this->success();
    }

    #[OperLog('代码生成', 8)]
    public function genCode($tableName)
    {
        try {
            $this->service->genCode((string) $tableName);
            return $this->success('生成成功');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function synchDb($tableName)
    {
        try {
            $this->service->synchDb((string) $tableName, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function batchGenCode()
    {
        $tables = (string) $this->request->param('tables', '');
        if ($tables === '') {
            return $this->error('请选择要生成的表');
        }

        $zipPath = runtime_path() . 'gen_' . uniqid('', true) . '.zip';
        ExcelExport::cleanupStale(runtime_path(), 'gen_*.zip', 86400);
        $this->service->createArchive($tables, $zipPath);

        register_shutdown_function(static function () use ($zipPath): void {
            if (is_file($zipPath)) {
                @unlink($zipPath);
            }
        });

        return download($zipPath, 'ruoyi.zip')->expire(0);
    }
}
