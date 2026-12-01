<?php
declare(strict_types=1);

namespace app\modules\system\support;

use app\modules\system\model\SysUser;
use app\modules\system\security\PermissionService;

class MenuBuilder
{
    public function __construct(
        private PermissionService $permissionService = new PermissionService(),
    ) {
    }

    public function buildMenus(SysUser $user, ?int $moduleId = null): array
    {
        $menus = $this->permissionService->getMenuList($user, $moduleId);
        return $this->buildRouterTree($menus, 0);
    }

    private function buildRouterTree(array $menus, int $parentId): array
    {
        $routers = [];
        foreach ($menus as $menu) {
            if ((int) $menu->parent_id !== $parentId) {
                continue;
            }
            $router = $this->toRouter($menu);
            $children = $this->buildRouterTree($menus, (int) $menu->menu_id);
            if ($children !== []) {
                if ($menu->menu_type === 'M') {
                    $router['alwaysShow'] = true;
                    $router['redirect'] = 'noRedirect';
                }
                $router['children'] = $children;
            } elseif ($parentId === 0 && $menu->menu_type === 'C') {
                $child = $router;
                $child['path'] = $menu->path;
                $child['name'] = $this->getRouteName($menu);
                $child['component'] = $menu->component ?: 'ParentView';
                $router = [
                    'name'      => $this->getRouteName($menu) . 'Parent',
                    'path'      => '/' . $menu->path,
                    'hidden'    => $menu->visible === '1',
                    'component' => 'Layout',
                    'redirect'  => 'noRedirect',
                    'children'  => [$child],
                    'meta'      => [
                        'title'   => $menu->menu_name,
                        'icon'    => $menu->icon,
                        'noCache' => (int) $menu->is_cache === 1,
                        'link'    => null,
                    ],
                ];
            }
            $routers[] = $router;
        }
        return $routers;
    }

    private function toRouter(object $menu): array
    {
        $router = [
            'name'      => $this->getRouteName($menu),
            'path'      => $this->getRouterPath($menu),
            'hidden'    => $menu->visible === '1',
            'component' => $this->getComponent($menu),
            'meta'      => [
                'title'   => $menu->menu_name,
                'icon'    => $menu->icon,
                'noCache' => (int) $menu->is_cache === 1,
                'link'    => $this->isHttp((string) $menu->path) ? $menu->path : null,
            ],
        ];
        if (!empty($menu->query)) {
            $router['query'] = $menu->query;
        }
        return $router;
    }

    private function getRouteName(object $menu): string
    {
        if (!empty($menu->route_name)) {
            return $this->studly(str_replace(['/', '-'], ['-', '-'], trim((string) $menu->route_name, '/')));
        }
        $base = $this->studly(str_replace('/', '-', trim((string) $menu->path, '/')));
        return $base === '' ? ('Menu' . $menu->menu_id) : $base;
    }

    private function getRouterPath(object $menu): string
    {
        $path = (string) $menu->path;
        if ((int) $menu->parent_id === 0 && !$this->isHttp($path)) {
            return '/' . $path;
        }
        return $path;
    }

    private function getComponent(object $menu): string
    {
        if ((int) $menu->parent_id === 0 && $menu->menu_type === 'M') {
            return 'Layout';
        }
        if ($menu->menu_type === 'M' && (int) $menu->parent_id !== 0) {
            return 'ParentView';
        }
        if ($this->isHttp((string) $menu->path)) {
            return 'InnerLink';
        }
        return $menu->component ?: 'ParentView';
    }

    private function isHttp(string $link): bool
    {
        return str_starts_with($link, 'http://') || str_starts_with($link, 'https://');
    }

    private function studly(string $value): string
    {
        $value = str_replace(['-', '_'], ' ', $value);
        return str_replace(' ', '', ucwords($value));
    }

    public function buildMenuTreeSelect(iterable $menus, int $parentId = 0): array
    {
        $tree = [];
        foreach ($menus as $menu) {
            if ((int) $menu->parent_id !== $parentId) {
                continue;
            }
            $node = [
                'id'       => $menu->menu_id,
                'label'    => $menu->menu_name,
                // 角色授权按模块切换过滤时需要
                'moduleId' => (int) ($menu->module_id ?? 0),
                'children' => $this->buildMenuTreeSelect($menus, (int) $menu->menu_id),
            ];
            if ($node['children'] === []) {
                unset($node['children']);
            }
            $tree[] = $node;
        }
        return $tree;
    }

    public function buildDeptTreeSelect(iterable $depts, ?int $parentId = null): array
    {
        $list = [];
        $ids = [];
        foreach ($depts as $dept) {
            $list[] = $dept;
            $ids[(int) $dept->dept_id] = true;
        }
        if ($parentId === null) {
            $tree = [];
            foreach ($list as $dept) {
                $pid = (int) $dept->parent_id;
                if ($pid === 0 || !isset($ids[$pid])) {
                    $tree[] = $this->deptTreeNode($dept, $list);
                }
            }
            return $tree;
        }
        $tree = [];
        foreach ($list as $dept) {
            if ((int) $dept->parent_id !== $parentId) {
                continue;
            }
            $tree[] = $this->deptTreeNode($dept, $list);
        }
        return $tree;
    }

    private function deptTreeNode(object $dept, array $list): array
    {
        $node = [
            'id'       => $dept->dept_id,
            'label'    => $dept->dept_name,
            'children' => $this->buildDeptTreeSelect($list, (int) $dept->dept_id),
        ];
        if ($node['children'] === []) {
            unset($node['children']);
        }
        return $node;
    }
}
