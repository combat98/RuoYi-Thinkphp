<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\system\service\ModuleService;
use app\modules\system\validate\ModuleValidate;

/** 系统业务模块管理 */
class ModuleController extends BaseController
{
    public function __construct(
        App $app,
        protected ModuleService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $result = $this->service->list(CamelCase::requestToSnake($this->request->param()));
        return $this->table($result['rows'], $result['total']);
    }

    public function getInfo($moduleId)
    {
        return $this->data($this->service->detail((int) $moduleId));
    }

    #[OperLog('模块管理', 1)]
    public function add()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $this->validate($data, ModuleValidate::class . '.add');
        $this->service->create($data, $this->requireAuthUser());
        return $this->success();
    }

    #[OperLog('模块管理', 2)]
    public function edit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, ModuleValidate::class . '.edit');
        $this->service->update($data, $this->requireAuthUser());
        return $this->success();
    }

    #[OperLog('模块管理', 2)]
    public function changeStatus()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, ModuleValidate::class . '.changeStatus');
        $this->service->changeStatus(
            (int) $data['module_id'],
            (string) $data['status'],
            $this->requireAuthUser()
        );
        return $this->success();
    }

    #[OperLog('模块管理', 3)]
    public function remove($moduleIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $moduleIds)));
        $this->service->remove($ids, $this->requireAuthUser());
        return $this->success();
    }
}
