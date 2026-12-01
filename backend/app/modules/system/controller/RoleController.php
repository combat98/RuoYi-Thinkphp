<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\modules\system\security\PermissionService;
use app\core\BaseController;
use think\App;
use app\modules\system\service\RoleService;
use app\modules\system\validate\RoleValidate;

class RoleController extends BaseController
{
    public function __construct(
        App $app,
        protected RoleService $service,
        protected PermissionService $permissionService,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        [$rows, $total] = $this->service->list($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    #[OperLog('角色管理', 5)]
    public function export()
    {
        $params = CamelCase::requestToSnake(array_merge($this->request->param(), $this->request->post()));
        return $this->service->export($params);
    }

    public function getInfo($roleId)
    {
        try {
            return $this->data($this->service->info((int) $roleId));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 1)]
    public function add()
    {
        $this->permissionService->assertAdmin($this->getAuthUser());
        $data = CamelCase::requestToSnake($this->request->post());
        $data['menu_ids'] = $data['menu_ids'] ?? $this->request->post('menuIds', []);
        $this->validate($data, RoleValidate::class . '.add');
        try {
            $this->service->create($data, $this->getUsername(), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 2)]
    public function edit()
    {
        $this->permissionService->assertAdmin($this->getAuthUser());
        $raw = $this->request->put();
        $data = CamelCase::requestToSnake($raw);
        // 仅当请求显式携带 menuIds 时才同步菜单，避免只改角色资料时清空授权。
        if (array_key_exists('menuIds', $raw) || array_key_exists('menu_ids', $raw)) {
            $data['menu_ids'] = $data['menu_ids'] ?? [];
        } else {
            unset($data['menu_ids']);
        }
        $this->validate($data, RoleValidate::class . '.edit');
        try {
            $this->service->update($data, $this->getUsername(), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 3)]
    public function remove($roleIds)
    {
        $this->permissionService->assertAdmin($this->getAuthUser());
        $ids = array_filter(array_map('intval', explode(',', (string) $roleIds)));
        return $this->toAjax($this->service->remove($ids, $this->getAuthUser()));
    }

    #[OperLog('角色管理', 2)]
    public function changeStatus()
    {
        $this->permissionService->assertAdmin($this->getAuthUser());
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, RoleValidate::class . '.changeStatus');
        try {
            $this->service->changeStatus((int) ($data['role_id'] ?? 0), (string) ($data['status'] ?? '0'), $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 2)]
    public function dataScope()
    {
        $this->permissionService->assertAdmin($this->getAuthUser());
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $data['dept_ids'] = $data['dept_ids'] ?? $this->request->put('deptIds', []);
            $this->service->dataScope($data, $this->getAuthUser());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function deptTree($roleId)
    {
        $data = $this->service->deptTree((int) $roleId);
        return $this->raw([
            'code' => 200,
            'msg' => '操作成功',
            'depts' => $data['depts'],
            'checkedKeys' => $data['checkedKeys'],
        ]);
    }

    public function allocatedList()
    {
        return $this->roleUsers(true);
    }

    public function unallocatedList()
    {
        return $this->roleUsers(false);
    }

    /** 两个角色成员入口使用相同的请求和分页参数。 */
    private function roleUsers(bool $allocated)
    {
        [$rows, $total] = $this->service->listRoleUsers(
            (int) $this->request->param('roleId', 0),
            $allocated,
            $this->request->param('userName'),
            $this->pageNum(),
            $this->pageSize(),
            $this->requireAuthUser(),
        );
        return $this->table($rows, $total);
    }

    #[OperLog('角色管理', 4)]
    public function cancelAuthUser()
    {
        try {
            $this->service->cancelAuthUser(
                (int) $this->request->put('roleId', 0),
                (int) $this->request->put('userId', 0),
                $this->getAuthUser()
            );
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 4)]
    public function cancelAuthUserAll()
    {
        try {
            $userIds = array_filter(array_map('intval', explode(',', (string) $this->request->param('userIds', ''))));
            $this->service->cancelAuthUserAll(
                (int) $this->request->param('roleId', 0),
                $userIds,
                $this->getAuthUser()
            );
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('角色管理', 4)]
    public function selectAuthUserAll()
    {
        try {
            $userIds = array_filter(array_map('intval', explode(',', (string) $this->request->param('userIds', ''))));
            $this->service->selectAuthUserAll(
                (int) $this->request->param('roleId', 0),
                $userIds,
                $this->getAuthUser()
            );
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
