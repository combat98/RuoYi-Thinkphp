<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\system\service\DictService;
use app\modules\system\validate\DictDataValidate;
use app\modules\system\validate\DictTypeValidate;

/**
 * 字典类型 + 字典数据（按路径区分）
 */
class DictController extends BaseController
{
    public function __construct(
        App $app,
        protected DictService $service,
    ) {
        parent::__construct($app);
    }

    // ---- type ----
    public function typeList()
    {
        [$rows, $total] = $this->service->typeList(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    public function typeOptionselect()
    {
        return $this->data($this->service->typeOptionselect());
    }

    public function typeInfo($dictId)
    {
        $row = $this->service->typeInfo((int) $dictId);
        return $row ? $this->data($row) : $this->error('字典类型不存在');
    }

    #[OperLog('字典类型', 1)]
    public function typeAdd()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $data = array_intersect_key($data, array_flip(DictService::TYPE_FIELDS));
        $this->validate($data, DictTypeValidate::class . '.add');
        $this->service->typeCreate($data, $this->getUsername());
        return $this->success();
    }

    #[OperLog('字典类型', 2)]
    public function typeEdit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, DictTypeValidate::class . '.edit');
        try {
            $this->service->typeUpdate($data, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('字典类型', 3)]
    public function typeRemove($dictIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $dictIds)));
        try {
            $this->service->typeRemove($ids);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('字典类型', 9)]
    public function typeRefreshCache()
    {
        $this->service->typeRefreshCache();
        return $this->success();
    }

    #[OperLog('字典类型', 5)]
    public function typeExport()
    {
        return $this->service->typeExport($this->request->param());
    }

    // ---- data ----
    public function dataList()
    {
        [$rows, $total] = $this->service->dataList(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    public function dataInfo($dictCode)
    {
        $row = $this->service->dataInfo((int) $dictCode);
        return $row ? $this->data($row) : $this->error('字典数据不存在');
    }

    public function dataByType($dictType)
    {
        return $this->data($this->service->dataByType((string) $dictType));
    }

    #[OperLog('字典数据', 1)]
    public function dataAdd()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $data = array_intersect_key($data, array_flip(DictService::DATA_FIELDS));
        $this->validate($data, DictDataValidate::class . '.add');
        $this->service->dataCreate($data, $this->getUsername());
        return $this->success();
    }

    #[OperLog('字典数据', 2)]
    public function dataEdit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, DictDataValidate::class . '.edit');
        try {
            $this->service->dataUpdate($data, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('字典数据', 3)]
    public function dataRemove($dictCodes)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $dictCodes)));
        $this->service->dataRemove($ids);
        return $this->success();
    }

    #[OperLog('字典数据', 5)]
    public function dataExport()
    {
        return $this->service->dataExport($this->request->param());
    }
}
