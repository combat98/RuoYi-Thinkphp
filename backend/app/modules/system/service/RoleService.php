<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\modules\system\security\TokenService;
use app\infrastructure\excel\ExcelExport;
use app\infrastructure\database\DateRange;
use app\core\http\response\HttpStatus;
use app\modules\system\security\DataScope;
use app\modules\system\support\MenuBuilder;
use app\modules\system\security\PermissionService;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysDept;
use app\modules\system\model\SysRole;
use app\modules\system\model\SysUser;
use think\facade\Db;

class RoleService extends BaseService
{
    public function __construct(
        private MenuBuilder $menuBuilder = new MenuBuilder(),
        private PermissionService $permissionService = new PermissionService(),
        private TokenService $tokenService = new TokenService(),
    ) {
    }

    public function list(array $params, int $pageNum, int $pageSize): array
    {
        $query = SysRole::where('del_flag', '0');
        if (!empty($params['role_name'])) {
            $query->whereLike('role_name', '%' . $params['role_name'] . '%');
        }
        if (!empty($params['role_key'])) {
            $query->whereLike('role_key', '%' . $params['role_key'] . '%');
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        DateRange::apply($query, $params, 'create_time');
        $total = (clone $query)->count();
        $rows = $query->order('role_sort', 'asc')->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function info(int $roleId): array
    {
        $role = SysRole::where('del_flag', '0')->find($roleId);
        if (!$role) {
            throw new BusinessException('角色不存在');
        }
        return $role->toArray();
    }

    /**
     * 分页查询角色已分配或未分配的用户，两类列表共用操作者的数据范围。
     * @return array{0: array, 1: int}
     */
    public function listRoleUsers(
        int $roleId,
        bool $allocated,
        mixed $userName,
        int $pageNum,
        int $pageSize,
        SysUser $operator,
    ): array {
        $userIds = Db::name('sys_user_role')->where('role_id', $roleId)->column('user_id');
        $query = SysUser::where('del_flag', '0');
        if ($allocated) {
            $query->whereIn('user_id', $userIds ?: [0]);
        } elseif ($userIds) {
            $query->whereNotIn('user_id', $userIds);
        }
        DataScope::applyUserQuery($query, $operator);
        if ($userName) {
            $query->whereLike('user_name', '%' . $userName . '%');
        }
        $total = (clone $query)->count();
        return [$query->page($pageNum, $pageSize)->select()->toArray(), $total];
    }

    public function create(array $data, string $operator, SysUser $operatorUser): void
    {
        $this->permissionService->assertAdmin($operatorUser);
        $roleKey = (string) ($data['role_key'] ?? '');
        if ($roleKey === 'admin') {
            throw new BusinessException('不允许创建超级管理员角色标识');
        }
        Db::startTrans();
        try {
            $role = new SysRole();
            $role->save([
                'role_name'  => $data['role_name'] ?? '',
                'role_key'   => $roleKey,
                'role_sort'  => $data['role_sort'] ?? 0,
                'data_scope' => $data['data_scope'] ?? '1',
                'status'     => $data['status'] ?? '0',
                'remark'     => $data['remark'] ?? '',
                'create_by'  => $operator,
                'del_flag'   => '0',
                'menu_check_strictly' => $data['menu_check_strictly'] ?? 1,
                'dept_check_strictly' => $data['dept_check_strictly'] ?? 1,
            ]);
            $this->syncMenus((int) $role->role_id, $data['menu_ids'] ?? []);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function update(array $data, string $operator, SysUser $operatorUser): void
    {
        $this->permissionService->assertAdmin($operatorUser);
        $roleId = (int) ($data['role_id'] ?? 0);
        $role = SysRole::where('del_flag', '0')->find($roleId);
        if (!$role) {
            throw new BusinessException('角色不存在');
        }
        if ($roleId === 1) {
            throw new BusinessException('不允许操作超级管理员角色');
        }
        if (array_key_exists('role_key', $data) && (string) $data['role_key'] === 'admin') {
            throw new BusinessException('不允许修改为超级管理员角色标识');
        }
        Db::startTrans();
        try {
            $role->save([
                'role_name'  => $data['role_name'] ?? $role->role_name,
                'role_key'   => $data['role_key'] ?? $role->role_key,
                'role_sort'  => $data['role_sort'] ?? $role->role_sort,
                'status'     => $data['status'] ?? $role->status,
                'remark'     => $data['remark'] ?? $role->remark,
                'update_by'  => $operator,
                'menu_check_strictly' => $data['menu_check_strictly'] ?? $role->menu_check_strictly,
                'dept_check_strictly' => $data['dept_check_strictly'] ?? $role->dept_check_strictly,
            ]);
            if (array_key_exists('menu_ids', $data)) {
                $this->syncMenus($roleId, $data['menu_ids'] ?? []);
            }
            $this->invalidateRoleUsers($roleId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function remove(array $roleIds, SysUser $operator): int
    {
        $this->permissionService->assertAdmin($operator);
        $count = 0;
        foreach ($roleIds as $id) {
            $id = (int) $id;
            if ($id === 1) {
                continue;
            }
            $role = SysRole::find($id);
            if (!$role || (string) $role->del_flag === '2') {
                continue;
            }
            Db::startTrans();
            try {
                $role->del_flag = '2';
                $role->save();
                $this->invalidateRoleUsers($id);
                Db::name('sys_role_menu')->where('role_id', $id)->delete();
                Db::name('sys_user_role')->where('role_id', $id)->delete();
                Db::name('sys_role_dept')->where('role_id', $id)->delete();
                Db::commit();
                $count++;
            } catch (\Throwable $e) {
                Db::rollback();
                throw $e;
            }
        }
        return $count;
    }

    public function changeStatus(int $roleId, string $status, SysUser $operator): void
    {
        $this->permissionService->assertAdmin($operator);
        if ($roleId === 1) {
            throw new BusinessException('不允许操作超级管理员角色');
        }
        $role = SysRole::where('del_flag', '0')->find($roleId);
        if (!$role) {
            throw new BusinessException('角色不存在');
        }
        Db::startTrans();
        try {
            $role->status = $status;
            $role->save();
            $this->invalidateRoleUsers($roleId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function dataScope(array $data, SysUser $operator): void
    {
        $this->permissionService->assertAdmin($operator);
        $roleId = (int) ($data['role_id'] ?? 0);
        $role = SysRole::where('del_flag', '0')->find($roleId);
        if (!$role || $roleId === 1) {
            throw new BusinessException('不允许操作该角色');
        }
        Db::startTrans();
        try {
            $role->data_scope = $data['data_scope'] ?? $role->data_scope;
            $role->save();
            Db::name('sys_role_dept')->where('role_id', $roleId)->delete();
            $rows = [];
            foreach ($data['dept_ids'] ?? [] as $deptId) {
                $deptId = (int) $deptId;
                if ($deptId > 0) {
                    $rows[] = ['role_id' => $roleId, 'dept_id' => $deptId];
                }
            }
            if ($rows) {
                Db::name('sys_role_dept')->insertAll($rows);
            }
            $this->invalidateRoleUsers($roleId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    private function invalidateRoleUsers(int $roleId): void
    {
        $userIds = Db::name('sys_user_role')->where('role_id', $roleId)->column('user_id');
        if (!$userIds) {
            return;
        }
        foreach ($userIds as $uid) {
            $this->revokeUserSessions((int) $uid);
        }
    }

    public function selectAuthUserAll(int $roleId, array $userIds, SysUser $operator): void
    {
        $this->assertAssignableRole($roleId, $operator);
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), fn ($id) => $id > 0)));
        if ($userIds === []) {
            return;
        }
        foreach ($userIds as $userId) {
            DataScope::assertUserAccessible($operator, $userId);
        }
        $rows = [];
        foreach ($userIds as $userId) {
            if (!Db::name('sys_user_role')->where(['role_id' => $roleId, 'user_id' => $userId])->find()) {
                $rows[] = ['role_id' => $roleId, 'user_id' => $userId];
            }
        }
        Db::startTrans();
        try {
            if ($rows !== []) {
                Db::name('sys_user_role')->insertAll($rows);
            }
            foreach ($userIds as $userId) {
                $this->revokeUserSessions($userId);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function cancelAuthUser(int $roleId, int $userId, SysUser $operator): void
    {
        $this->assertAssignableRole($roleId, $operator);
        DataScope::assertUserAccessible($operator, $userId);
        Db::startTrans();
        try {
            Db::name('sys_user_role')->where(['role_id' => $roleId, 'user_id' => $userId])->delete();
            $this->revokeUserSessions($userId);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** @param list<int> $userIds */
    public function cancelAuthUserAll(int $roleId, array $userIds, SysUser $operator): void
    {
        $this->assertAssignableRole($roleId, $operator);
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), fn ($id) => $id > 0)));
        if ($userIds === []) {
            return;
        }
        foreach ($userIds as $userId) {
            DataScope::assertUserAccessible($operator, $userId);
        }
        Db::startTrans();
        try {
            Db::name('sys_user_role')->where('role_id', $roleId)->whereIn('user_id', $userIds)->delete();
            foreach ($userIds as $userId) {
                $this->revokeUserSessions($userId);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    private function assertAssignableRole(int $roleId, SysUser $operator): SysRole
    {
        $this->permissionService->assertAdmin($operator);
        if ($roleId <= 0) {
            throw new BusinessException('角色不存在');
        }
        if ($roleId === 1 && !$operator->isAdmin()) {
            throw new BusinessException('不允许分配超级管理员角色');
        }
        $role = SysRole::where('del_flag', '0')->find($roleId);
        if (!$role) {
            throw new BusinessException('角色不存在');
        }
        if ((string) $role->role_key === 'admin' && !$operator->isAdmin()) {
            throw new BusinessException('不允许分配超级管理员角色');
        }
        return $role;
    }

    private function revokeUserSessions(int $userId): void
    {
        try {
            $this->tokenService->invalidateUserSessions($userId);
        } catch (\Throwable $e) {
            throw new BusinessException(
                '角色授权已变更，但撤销用户会话失败：' . $e->getMessage(),
                HttpStatus::ERROR,
                $e
            );
        }
    }

    public function deptTree(int $roleId): array
    {
        $depts = SysDept::where('del_flag', '0')->order('parent_id')->order('order_num')->select();
        $checked = Db::name('sys_role_dept')->where('role_id', $roleId)->column('dept_id');
        return [
            'depts' => $this->menuBuilder->buildDeptTreeSelect($depts),
            'checkedKeys' => array_map('intval', $checked),
        ];
    }

    public function export(array $params): \think\Response
    {
        [$rows] = $this->list($params, 1, 10000);
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['role_id'] ?? '',
                $r['role_name'] ?? '',
                $r['role_key'] ?? '',
                $r['role_sort'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '停用',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('role', [
            '角色编号', '角色名称', '权限字符', '显示顺序', '状态', '创建时间',
        ], $data);
    }

    private function syncMenus(int $roleId, array $menuIds): void
    {
        Db::name('sys_role_menu')->where('role_id', $roleId)->delete();
        $rows = [];
        foreach ($menuIds as $menuId) {
            $menuId = (int) $menuId;
            if ($menuId > 0) {
                $rows[] = ['role_id' => $roleId, 'menu_id' => $menuId];
            }
        }
        if ($rows) {
            Db::name('sys_role_menu')->insertAll($rows);
        }
    }
}
