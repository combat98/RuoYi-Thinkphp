<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\system\service\DeptService;
use app\modules\system\validate\DeptValidate;

/** 部门接口：负责参数校验和响应转换。 */
class DeptController extends BaseController
{
    public function __construct(
        App $app,
        protected DeptService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        return $this->data($this->service->list(CamelCase::requestToSnake($this->request->param())));
    }

    public function exclude($deptId)
    {
        return $this->data($this->service->exclude((int) $deptId));
    }

    public function getInfo($deptId)
    {
        return $this->data($this->service->detail((int) $deptId, $this->requireAuthUser()));
    }

    #[OperLog('部门管理', 1)]
    public function add()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $this->validate($data, DeptValidate::class . '.add');
        $this->service->create($data, $this->requireAuthUser());
        return $this->success();
    }

    #[OperLog('部门管理', 2)]
    public function edit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, DeptValidate::class . '.edit');
        $this->service->update($data, $this->requireAuthUser());
        return $this->success();
    }

    #[OperLog('部门管理', 2)]
    public function updateSort()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, DeptValidate::class . '.updateSort');
        $this->service->updateSort($data, $this->requireAuthUser());
        return $this->success();
    }

    #[OperLog('部门管理', 3)]
    public function remove($deptId)
    {
        $this->service->remove((int) $deptId, $this->requireAuthUser());
        return $this->success();
    }
}
