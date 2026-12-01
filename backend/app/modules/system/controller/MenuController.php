<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\system\service\MenuService;
use app\modules\system\validate\MenuValidate;

/** 菜单接口：负责参数校验和响应转换。 */
class MenuController extends BaseController
{
    public function __construct(
        App $app,
        protected MenuService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        return $this->data($this->service->list(CamelCase::requestToSnake($this->request->param())));
    }

    public function getInfo($menuId)
    {
        return $this->data($this->service->detail((int) $menuId));
    }

    #[OperLog('菜单管理', 1)]
    public function add()
    {
        $operator = $this->requireAuthUser();
        $this->service->assertWritable($operator);
        $data = CamelCase::requestToSnake($this->request->post());
        $this->validate($data, MenuValidate::class . '.add');
        $this->service->create($data, $operator);
        return $this->success();
    }

    #[OperLog('菜单管理', 2)]
    public function edit()
    {
        $operator = $this->requireAuthUser();
        $this->service->assertWritable($operator);
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, MenuValidate::class . '.edit');
        $this->service->update($data, $operator);
        return $this->success();
    }

    #[OperLog('菜单管理', 2)]
    public function updateSort()
    {
        $operator = $this->requireAuthUser();
        $this->service->assertWritable($operator);
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, MenuValidate::class . '.updateSort');
        $this->service->updateSort($data, $operator);
        return $this->success();
    }

    #[OperLog('菜单管理', 3)]
    public function remove($menuId)
    {
        $this->service->remove((int) $menuId, $this->requireAuthUser());
        return $this->success();
    }

    public function treeselect()
    {
        return $this->data($this->service->treeselect());
    }

    public function roleMenuTreeselect($roleId)
    {
        return $this->raw(array_merge(
            ['code' => 200, 'msg' => '操作成功'],
            $this->service->roleMenuTreeselect((int) $roleId)
        ));
    }
}
