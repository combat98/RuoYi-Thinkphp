<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\exception\BusinessException;
use app\core\BaseController;
use think\App;
use app\modules\system\service\ConfigService;
use app\modules\system\validate\ConfigValidate;

class ConfigController extends BaseController
{
    public function __construct(
        App $app,
        protected ConfigService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        [$rows, $total] = $this->service->list(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    public function getInfo($configId)
    {
        $row = $this->service->detail((int) $configId);
        return $row ? $this->data($row) : $this->error('参数不存在');
    }

    public function getByKey($configKey)
    {
        try {
            $value = $this->service->getValueByKey((string) $configKey, $this->getAuthUser());
            // 兼容若依前端：配置值放在 msg（同时保留 data）
            return $this->raw(['code' => 200, 'msg' => $value, 'data' => $value]);
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('参数管理', 1)]
    public function add()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $this->validate($data, ConfigValidate::class . '.add');
        try {
            $this->service->create($data, $this->getUsername());
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('参数管理', 2)]
    public function edit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, ConfigValidate::class . '.edit');
        try {
            $this->service->update($data, $this->getUsername());
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('参数管理', 3)]
    public function remove($configIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $configIds)));
        try {
            $this->service->remove($ids);
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('参数管理', 9)]
    public function refreshCache()
    {
        $this->service->refreshCache();
        return $this->success();
    }

    #[OperLog('参数管理', 5)]
    public function export()
    {
        return $this->service->export($this->request->param());
    }
}
