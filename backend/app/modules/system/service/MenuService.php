<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\common\utils\AuditFields;
use app\modules\system\support\MenuBuilder;
use app\modules\system\security\PermissionService;
use app\common\utils\TreeTraversal;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysMenu;
use app\modules\system\model\SysUser;
use think\facade\Db;

/** 菜单维护与管理员权限校验；统一供 HTTP 接口和其他业务调用。 */
class MenuService extends BaseService
{
    /** 仅开放业务字段；主键、删除标记、树路径及审计字段由服务端维护。 */
    private const WRITE_FIELDS = [
        'menu_name', 'parent_id', 'order_num', 'path', 'component',
        'query', 'route_name', 'is_frame', 'is_cache', 'menu_type',
        'visible', 'status', 'perms', 'icon', 'remark', 'module_id',
    ];

    public function __construct(
        private PermissionService $permissionService = new PermissionService(),
        private MenuBuilder $menuBuilder = new MenuBuilder(),
    ) {
    }

    /** 菜单定义只能由超级管理员维护；控制器可在参数校验前复用此检查。 */
    public function assertWritable(SysUser $operator): void
    {
        $this->permissionService->assertAdmin($operator);
    }

    /** 按条件查询可用记录。 */
    public function list(array $params): array
    {
        $query = SysMenu::order('parent_id')->order('order_num');
        if ($name = $params['menu_name'] ?? null) {
            $query->whereLike('menu_name', '%' . $name . '%');
        }
        if (($status = ($params['status'] ?? null)) !== null && $status !== '') {
            $query->where('status', $status);
        }
        if (($moduleId = ($params['module_id'] ?? null)) !== null && $moduleId !== '') {
            $query->where('module_id', (int) $moduleId);
        }
        return $query->select()->toArray();
    }

    /** 读取详情，不存在时抛出业务异常；接口访问权限由路由校验。 */
    public function detail(int $menuId): array
    {
        $menu = SysMenu::find((int) $menuId);
        if (!$menu) {
            throw new BusinessException('菜单不存在');
        }
        return $menu->toArray();
    }

    /** 创建记录，审计字段由服务端填充。 */
    public function create(array $data, SysUser $operator): void
    {
        $data = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $this->assertWritable($operator);
        $menu = new SysMenu();
        $menu->save(AuditFields::mergeCreate($data, (string) $operator->user_name));
    }

    /** 修改记录并校验上级关系，禁止形成循环；切换所属模块时同步整棵子树。 */
    public function update(array $data, SysUser $operator): void
    {
        $this->assertWritable($operator);
        $menuId = (int) ($data['menu_id'] ?? 0);
        $data = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $menu = SysMenu::find($menuId);
        if (!$menu) {
            throw new BusinessException('菜单不存在');
        }
        $newParentId = (int) ($data['parent_id'] ?? $menu->parent_id);
        if ($newParentId === $menuId) {
            throw new BusinessException('上级菜单不能选择自己');
        }
        $all = SysMenu::field('menu_id,parent_id')->select()->toArray();
        $selfAndChildren = TreeTraversal::selfAndChildrenIds($menuId, $all, 'menu_id');
        if (in_array($newParentId, $selfAndChildren, true)) {
            throw new BusinessException('上级菜单不能选择自己的下级');
        }

        $oldModuleId = (int) ($menu->module_id ?? 0);
        $moduleChanged = array_key_exists('module_id', $data)
            && (int) $data['module_id'] !== $oldModuleId;
        $newModuleId = $moduleChanged ? (int) $data['module_id'] : $oldModuleId;

        Db::startTrans();
        try {
            $menu->save(AuditFields::mergeUpdate($data, (string) $operator->user_name));
            // 父目录换模块后，子菜单一并带走，避免树被拆散到不同模块
            if ($moduleChanged) {
                $childIds = array_values(array_filter(
                    $selfAndChildren,
                    static fn (int $id): bool => $id !== $menuId
                ));
                if ($childIds !== []) {
                    SysMenu::whereIn('menu_id', $childIds)->update(array_merge(
                        ['module_id' => $newModuleId],
                        AuditFields::update((string) $operator->user_name)
                    ));
                }
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** 删除前检查业务引用，避免产生孤立数据。 */
    public function remove(int $menuId, SysUser $operator): void
    {
        $this->assertWritable($operator);
        $menuId = (int) $menuId;
        if (SysMenu::where('parent_id', $menuId)->count() > 0) {
            throw new BusinessException('存在子菜单,不允许删除');
        }
        if (Db::name('sys_role_menu')->where('menu_id', $menuId)->count() > 0) {
            throw new BusinessException('菜单已分配,不允许删除');
        }
        SysMenu::destroy($menuId);
    }

    /** 校验排序参数并在同一事务中批量更新。 */
    public function updateSort(array $data, SysUser $operator): void
    {
        $this->assertWritable($operator);
        $menuIds = array_values(array_filter(array_map('intval', explode(',', (string) ($data['menu_ids'] ?? '')))));
        $orderNums = array_map('intval', explode(',', (string) ($data['order_nums'] ?? '')));
        if ($menuIds === [] || count($menuIds) !== count($orderNums)) {
            throw new BusinessException('排序参数不正确');
        }
        Db::startTrans();
        try {
            foreach ($menuIds as $i => $menuId) {
                SysMenu::where('menu_id', $menuId)->update(array_merge(
                    ['order_num' => $orderNums[$i]],
                    AuditFields::update((string) $operator->user_name)
                ));
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /** 构造菜单选择树。 */
    public function treeselect(): array
    {
        $menus = SysMenu::order('parent_id')->order('order_num')->select();
        return $this->menuBuilder->buildMenuTreeSelect($menus);
    }

    /** 返回角色菜单树与已选节点。 */
    public function roleMenuTreeselect(int $roleId): array
    {
        $menus = SysMenu::order('parent_id')->order('order_num')->select();
        $checked = Db::name('sys_role_menu')->where('role_id', (int) $roleId)->column('menu_id');
        return [
            'menus' => $this->menuBuilder->buildMenuTreeSelect($menus),
            'checkedKeys' => array_map('intval', $checked),
        ];
    }
}
