<?php
declare(strict_types=1);

namespace app\modules\system\security;

use app\modules\system\model\SysMenu;
use app\modules\system\model\SysUser;
use app\core\exception\BusinessException;
use app\core\http\response\HttpStatus;
use think\facade\Db;

class PermissionService
{
    public function assertAdmin(?SysUser $user): void
    {
        if (!$user || !$user->isAdmin()) {
            throw new BusinessException('仅超级管理员可管理角色和菜单权限', HttpStatus::FORBIDDEN);
        }
    }

    public function getRolePermission(SysUser $user): array
    {
        if ($user->isAdmin()) {
            return ['admin'];
        }
        $roles = [];
        foreach ($user->roles ?? [] as $role) {
            if (($role->status ?? '') === '0' && ($role->del_flag ?? '0') === '0' && !empty($role->role_key)) {
                $roles[] = $role->role_key;
            }
        }
        return array_values(array_unique($roles));
    }

    public function getMenuPermission(SysUser $user): array
    {
        if ($user->isAdmin()) {
            return ['*:*:*'];
        }
        $roleIds = [];
        foreach ($user->roles ?? [] as $role) {
            if (($role->status ?? '') === '0' && ($role->del_flag ?? '0') === '0') {
                $roleIds[] = (int) $role->role_id;
            }
        }
        if ($roleIds === []) {
            return [];
        }
        $menuIds = Db::name('sys_role_menu')->whereIn('role_id', $roleIds)->column('menu_id');
        if ($menuIds === []) {
            return [];
        }
        $perms = SysMenu::whereIn('menu_id', $menuIds)
            ->where('status', '0')
            ->whereNotNull('perms')
            ->where('perms', '<>', '')
            ->column('perms');
        $result = [];
        foreach ($perms as $perm) {
            foreach (preg_split('/\s*,\s*/', (string) $perm) ?: [] as $p) {
                if ($p !== '') {
                    $result[] = $p;
                }
            }
        }
        return array_values(array_unique($result));
    }

    public function hasPerms(SysUser $user, string $permission): bool
    {
        if ($user->isAdmin()) {
            return true;
        }
        $permission = trim($permission);
        if ($permission === '') {
            return false;
        }
        foreach ($this->getMenuPermission($user) as $pattern) {
            if ($this->matchPerm($pattern, $permission)) {
                return true;
            }
        }
        return false;
    }

    /** 支持 *:*:*、system:user:* 等若依风格通配 */
    private function matchPerm(string $pattern, string $permission): bool
    {
        if ($pattern === '*:*:*' || $pattern === $permission) {
            return true;
        }
        if (!str_contains($pattern, '*')) {
            return false;
        }
        // 先转义字面量，再把 \* 还原为 .*
        $regex = '/^' . str_replace('\*', '.*', preg_quote($pattern, '/')) . '$/';
        return (bool) preg_match($regex, $permission);
    }

    /**
     * @param int|null $moduleId 指定业务模块时，返回该模块专属菜单 + 公共菜单（module_id=0）及其祖先
     */
    public function getMenuList(SysUser $user, ?int $moduleId = null): array
    {
        $query = SysMenu::whereIn('menu_type', ['M', 'C'])
            ->where('status', '0')
            ->order('parent_id', 'asc')
            ->order('order_num', 'asc');

        if (!$user->isAdmin()) {
            $roleIds = [];
            foreach ($user->roles ?? [] as $role) {
                if (($role->status ?? '') === '0' && ($role->del_flag ?? '0') === '0') {
                    $roleIds[] = (int) $role->role_id;
                }
            }
            $menuIds = $roleIds
                ? Db::name('sys_role_menu')->whereIn('role_id', $roleIds)->column('menu_id')
                : [];
            if ($menuIds === []) {
                return [];
            }
            $query->whereIn('menu_id', $menuIds);
        }

        $menus = $query->select()->all();
        if ($moduleId === null || $moduleId <= 0) {
            return $menus;
        }

        return $this->filterMenusByModule($menus, $moduleId);
    }

    /**
     * 保留目标模块与公共菜单，并补齐树形祖先，避免目录断裂
     *
     * @param list<object> $menus
     * @return list<object>
     */
    private function filterMenusByModule(array $menus, int $moduleId): array
    {
        $byId = [];
        foreach ($menus as $menu) {
            $byId[(int) $menu->menu_id] = $menu;
        }

        $keep = [];
        foreach ($menus as $menu) {
            $mid = (int) ($menu->module_id ?? 0);
            if ($mid === 0 || $mid === $moduleId) {
                $keep[(int) $menu->menu_id] = true;
            }
        }

        // 向上补齐父级目录（父级可能挂在其他模块）
        foreach (array_keys($keep) as $menuId) {
            $current = $byId[$menuId] ?? null;
            while ($current) {
                $parentId = (int) $current->parent_id;
                if ($parentId <= 0 || isset($keep[$parentId])) {
                    break;
                }
                if (!isset($byId[$parentId])) {
                    break;
                }
                $keep[$parentId] = true;
                $current = $byId[$parentId];
            }
        }

        $result = [];
        foreach ($menus as $menu) {
            if (isset($keep[(int) $menu->menu_id])) {
                $result[] = $menu;
            }
        }
        return $result;
    }
}
