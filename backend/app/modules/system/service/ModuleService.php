<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\common\utils\AuditFields;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysMenu;
use app\modules\system\model\SysModule;
use app\modules\system\model\SysUser;
use think\facade\Db;

/**
 * 业务模块维护与用户可访问模块查询（导航维度，非租户/数据权限）
 */
class ModuleService extends BaseService
{
    private const WRITE_FIELDS = [
        'module_name', 'module_code', 'icon', 'description',
        'home_path', 'order_num', 'status', 'remark',
    ];

    public function list(array $params): array
    {
        $query = SysModule::order('order_num', 'asc')->order('module_id', 'asc');
        if ($name = $params['module_name'] ?? null) {
            $query->whereLike('module_name', '%' . $name . '%');
        }
        if ($code = $params['module_code'] ?? null) {
            $query->whereLike('module_code', '%' . $code . '%');
        }
        if (($status = ($params['status'] ?? null)) !== null && $status !== '') {
            $query->where('status', $status);
        }
        $total = (clone $query)->count();
        $rows = $query->page(
            max(1, (int) ($params['page_num'] ?? $params['pageNum'] ?? 1)),
            max(1, min(100, (int) ($params['page_size'] ?? $params['pageSize'] ?? 10)))
        )->select()->toArray();
        return ['rows' => $rows, 'total' => $total];
    }

    public function detail(int $moduleId): array
    {
        $module = SysModule::find($moduleId);
        if (!$module) {
            throw new BusinessException('模块不存在');
        }
        return $module->toArray();
    }

    public function create(array $data, SysUser $operator): void
    {
        $data = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $module = new SysModule();
        $module->save(AuditFields::mergeCreate($data, (string) $operator->user_name));
    }

    public function update(array $data, SysUser $operator): void
    {
        $moduleId = (int) ($data['module_id'] ?? 0);
        $module = SysModule::find($moduleId);
        if (!$module) {
            throw new BusinessException('模块不存在');
        }
        $payload = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $this->assertStatusAllowed($module, (string) ($payload['status'] ?? ''));
        // 内置系统模块编码不可更改，避免前端与升级脚本失效
        if (($module->module_code ?? '') === 'system') {
            $payload['module_code'] = 'system';
        }
        $module->save(AuditFields::mergeUpdate($payload, (string) $operator->user_name));
    }

    public function changeStatus(int $moduleId, string $status, SysUser $operator): void
    {
        $module = SysModule::find($moduleId);
        if (!$module) {
            throw new BusinessException('模块不存在');
        }
        $this->assertStatusAllowed($module, $status);
        $module->save(AuditFields::mergeUpdate(['status' => $status], (string) $operator->user_name));
    }

    /** 编辑和状态切换都要保护默认导航模块，允许重新启用已停用的历史记录。 */
    private function assertStatusAllowed(SysModule $module, string $status): void
    {
        if (($module->module_code ?? '') === 'system' && $status === '1') {
            throw new BusinessException('内置系统模块不能停用');
        }
    }

    public function remove(array $ids, SysUser $operator): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));
        if ($ids === []) {
            throw new BusinessException('模块编号不能为空');
        }
        $builtin = SysModule::whereIn('module_id', $ids)->where('module_code', 'system')->count();
        if ($builtin > 0) {
            throw new BusinessException('内置系统模块不能删除');
        }
        $menuCount = SysMenu::whereIn('module_id', $ids)->count();
        if ($menuCount > 0) {
            throw new BusinessException('模块下仍有菜单，不能删除');
        }
        SysModule::destroy($ids);
    }

    /**
     * 当前用户可访问的启用模块（有该模块专属菜单权限，或超级管理员）
     *
     * @return list<array<string, mixed>>
     */
    public function accessibleForUser(SysUser $user): array
    {
        $enabled = SysModule::where('status', '0')
            ->order('order_num', 'asc')
            ->order('module_id', 'asc')
            ->select()
            ->toArray();
        if ($enabled === []) {
            return [];
        }
        // 系统模块固定排在首位，保证默认入口与首页快捷链接可用
        usort($enabled, static function (array $a, array $b): int {
            $aSystem = (($a['module_code'] ?? '') === 'system') ? 0 : 1;
            $bSystem = (($b['module_code'] ?? '') === 'system') ? 0 : 1;
            if ($aSystem !== $bSystem) {
                return $aSystem <=> $bSystem;
            }
            $order = ((int) ($a['order_num'] ?? 0)) <=> ((int) ($b['order_num'] ?? 0));
            return $order !== 0 ? $order : ((int) ($a['module_id'] ?? 0)) <=> ((int) ($b['module_id'] ?? 0));
        });
        if ($user->isAdmin()) {
            return $enabled;
        }

        $menuIds = $this->roleMenuIds($user);
        if ($menuIds === []) {
            return [];
        }
        $moduleIds = SysMenu::whereIn('menu_id', $menuIds)
            ->where('module_id', '>', 0)
            ->where('status', '0')
            ->column('module_id');
        $moduleIds = array_values(array_unique(array_map('intval', $moduleIds)));
        if ($moduleIds === []) {
            // 仅公共菜单时回退到系统模块
            return array_values(array_filter(
                $enabled,
                static fn (array $m) => ($m['module_code'] ?? '') === 'system'
            ));
        }
        return array_values(array_filter(
            $enabled,
            static fn (array $m) => in_array((int) $m['module_id'], $moduleIds, true)
        ));
    }

    public function resolveModule(?string $codeOrId, SysUser $user): ?array
    {
        $accessible = $this->accessibleForUser($user);
        if ($accessible === []) {
            return null;
        }
        $codeOrId = trim((string) $codeOrId);
        if ($codeOrId !== '') {
            foreach ($accessible as $module) {
                if ((string) $module['module_code'] === $codeOrId
                    || (string) $module['module_id'] === $codeOrId) {
                    return $module;
                }
            }
        }
        return $accessible[0];
    }

    /** @return list<int> */
    private function roleMenuIds(SysUser $user): array
    {
        $roleIds = [];
        foreach ($user->roles ?? [] as $role) {
            if (($role->status ?? '') === '0' && ($role->del_flag ?? '0') === '0') {
                $roleIds[] = (int) $role->role_id;
            }
        }
        if ($roleIds === []) {
            return [];
        }
        return array_map('intval', Db::name('sys_role_menu')->whereIn('role_id', $roleIds)->column('menu_id') ?: []);
    }
}
