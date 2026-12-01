<?php
declare(strict_types=1);

namespace app\modules\system\security;

use app\modules\system\model\SysDept;
use app\modules\system\model\SysUser;
use think\db\Query;
use think\facade\Db;
use think\Model;
use app\core\exception\BusinessException;

/**
 * 数据权限范围：1全部 2自定义 3本部门 4本部门及以下 5仅本人
 */
class DataScope
{
    /**
     * 将数据范围过滤应用到用户查询
     *
     * @param Query|Model $query
     * @param string $alias 表别名（联表时传如 u，生成 u.dept_id / u.user_id）
     */
    public static function applyUserQuery(mixed $query, SysUser $operator, string $alias = ''): void
    {
        if ($operator->isAdmin()) {
            return;
        }

        $col = static function (string $name) use ($alias): string {
            $alias = trim($alias);
            return $alias === '' ? $name : ($alias . '.' . $name);
        };

        $roles = $operator->roles ?? [];
        $active = [];
        foreach ($roles as $role) {
            if (($role->del_flag ?? '0') === '0' && ($role->status ?? '') === '0') {
                $active[] = $role;
            }
        }
        if ($active === []) {
            $query->where($col('user_id'), (int) $operator->user_id);
            return;
        }
        foreach ($active as $role) {
            if ((string) ($role->data_scope ?? '') === '1') {
                return;
            }
        }

        $deptIds = [];
        $includeSelf = false;
        $hasDeptScope = false;
        $userDeptId = (int) ($operator->dept_id ?? 0);
        $allDepts = null;

        foreach ($active as $role) {
            $scope = (string) ($role->data_scope ?? '5');
            switch ($scope) {
                case '5':
                    $includeSelf = true;
                    break;
                case '3':
                    $hasDeptScope = true;
                    if ($userDeptId > 0) {
                        $deptIds[] = $userDeptId;
                    }
                    break;
                case '4':
                    $hasDeptScope = true;
                    if ($userDeptId > 0) {
                        $allDepts ??= SysDept::where('del_flag', '0')->field('dept_id,ancestors')->select()->toArray();
                        foreach ($allDepts as $d) {
                            $did = (int) ($d['dept_id'] ?? 0);
                            $ancestors = (string) ($d['ancestors'] ?? '');
                            if ($did === $userDeptId || in_array((string) $userDeptId, explode(',', $ancestors), true)) {
                                $deptIds[] = $did;
                            }
                        }
                    }
                    break;
                case '2':
                    $hasDeptScope = true;
                    $custom = Db::name('sys_role_dept')->where('role_id', (int) $role->role_id)->column('dept_id');
                    foreach ($custom as $id) {
                        $deptIds[] = (int) $id;
                    }
                    break;
                default:
                    $includeSelf = true;
                    break;
            }
        }

        $deptIds = array_values(array_unique(array_filter($deptIds)));
        $deptCol = $col('dept_id');
        $userCol = $col('user_id');
        $query->where(function ($q) use ($deptIds, $includeSelf, $hasDeptScope, $operator, $deptCol, $userCol) {
            $added = false;
            if ($hasDeptScope && $deptIds !== []) {
                $q->whereIn($deptCol, $deptIds);
                $added = true;
            }
            if ($includeSelf || !$added) {
                if ($added) {
                    $q->whereOr($userCol, (int) $operator->user_id);
                } else {
                    $q->where($userCol, (int) $operator->user_id);
                }
            }
        });
    }

    /**
     * 校验操作员是否可访问目标用户（详情/改密/删改等写操作）
     *
     * @throws \app\core\exception\BusinessException
     */
    public static function assertUserAccessible(SysUser $operator, int $userId): void
    {
        if ($operator->isAdmin() || $userId <= 0) {
            return;
        }
        $query = SysUser::where('del_flag', '0')->where('user_id', $userId);
        self::applyUserQuery($query, $operator);
        if (!$query->find()) {
            throw new BusinessException('没有权限访问该用户数据');
        }
    }

    /**
     * 校验操作员是否可将用户归属到指定部门（导入/新增）
     *
     * @throws \app\core\exception\BusinessException
     */
    public static function assertDeptAssignable(SysUser $operator, int $deptId): void
    {
        if ($operator->isAdmin() || $deptId <= 0) {
            return;
        }
        $allowed = self::allowedDeptIds($operator);
        // null = 全部部门；空数组 = 仅本人（无部门权限）
        if ($allowed === null) {
            return;
        }
        if ($allowed === [] || !in_array($deptId, $allowed, true)) {
            throw new BusinessException('没有权限操作该部门数据');
        }
    }

    /**
     * @return list<int>|null null 表示全部部门
     */
    public static function allowedDeptIds(SysUser $operator): ?array
    {
        if ($operator->isAdmin()) {
            return null;
        }
        $roles = $operator->roles ?? [];
        $active = [];
        foreach ($roles as $role) {
            if (($role->del_flag ?? '0') === '0' && ($role->status ?? '') === '0') {
                $active[] = $role;
            }
        }
        if ($active === []) {
            return [];
        }
        foreach ($active as $role) {
            if ((string) ($role->data_scope ?? '') === '1') {
                return null;
            }
        }

        $deptIds = [];
        $userDeptId = (int) ($operator->dept_id ?? 0);
        $allDepts = null;
        foreach ($active as $role) {
            $scope = (string) ($role->data_scope ?? '5');
            switch ($scope) {
                case '5':
                    break;
                case '3':
                    if ($userDeptId > 0) {
                        $deptIds[] = $userDeptId;
                    }
                    break;
                case '4':
                    if ($userDeptId > 0) {
                        $allDepts ??= SysDept::where('del_flag', '0')->field('dept_id,ancestors')->select()->toArray();
                        foreach ($allDepts as $d) {
                            $did = (int) ($d['dept_id'] ?? 0);
                            $ancestors = (string) ($d['ancestors'] ?? '');
                            if ($did === $userDeptId || in_array((string) $userDeptId, explode(',', $ancestors), true)) {
                                $deptIds[] = $did;
                            }
                        }
                    }
                    break;
                case '2':
                    $custom = Db::name('sys_role_dept')->where('role_id', (int) $role->role_id)->column('dept_id');
                    foreach ($custom as $id) {
                        $deptIds[] = (int) $id;
                    }
                    break;
            }
        }
        return array_values(array_unique(array_filter($deptIds)));
    }
}
