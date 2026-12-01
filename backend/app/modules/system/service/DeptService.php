<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\common\utils\AuditFields;
use app\modules\system\security\DataScope;
use app\common\utils\TreeTraversal;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysDept;
use app\modules\system\model\SysUser;
use think\facade\Db;

/** 部门树维护与数据范围校验；统一供 HTTP 接口和其他业务调用。 */
class DeptService extends BaseService
{
    /** 仅开放业务字段；主键、删除标记、树路径及审计字段由服务端维护。 */
    private const WRITE_FIELDS = [
        'parent_id', 'dept_name', 'order_num', 'leader', 'phone', 'email', 'status', 'remark',
    ];

    /** 按条件查询可用记录。 */
    public function list(array $params): array
    {
        $query = SysDept::where('del_flag', '0')->order('parent_id')->order('order_num');
        if ($name = $params['dept_name'] ?? null) {
            $query->whereLike('dept_name', '%' . $name . '%');
        }
        if (($status = ($params['status'] ?? null)) !== null && $status !== '') {
            $query->where('status', $status);
        }
        return $query->select()->toArray();
    }

    /** 排除节点及其后代，供上级选择器使用。 */
    public function exclude(int $deptId): array
    {
        $deptId = (int) $deptId;
        $depts = SysDept::where('del_flag', '0')->order('parent_id')->order('order_num')->select()->toArray();
        $exclude = TreeTraversal::selfAndChildrenIds($deptId, $depts, 'dept_id');
        $rows = array_values(array_filter($depts, fn($d) => !in_array((int) $d['dept_id'], $exclude, true)));
        return $rows;
    }

    /** 读取详情；不存在或无权访问时抛出业务异常。 */
    public function detail(int $deptId, SysUser $operator): array
    {
        $dept = SysDept::where('del_flag', '0')->find((int) $deptId);
        if (!$dept) {
            throw new BusinessException('部门不存在');
        }
        DataScope::assertDeptAssignable($operator, (int) $deptId);
        return $dept->toArray();
    }

    /** 创建记录，审计字段由服务端填充。 */
    public function create(array $data, SysUser $operator): void
    {
        $data = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $data = AuditFields::mergeCreate($data, (string) $operator->user_name);
        $data['del_flag'] = '0';
        $parentId = (int) ($data['parent_id'] ?? 0);
        $parent = $parentId > 0 ? SysDept::where('del_flag', '0')->find($parentId) : null;
        if ($parentId > 0 && !$parent) {
            throw new BusinessException('上级部门不存在');
        }
        // 新建部门必须挂在数据权限范围内的上级下，避免扩权。
        if ($parentId > 0) {
            DataScope::assertDeptAssignable($operator, $parentId);
        } elseif (!$operator->isAdmin()) {
            throw new BusinessException('没有权限创建顶级部门');
        }
        $data['ancestors'] = $parent ? (trim((string) $parent->ancestors . ',' . $parent->dept_id, ',')) : '0';
        (new SysDept())->save($data);
    }

    /** 修改记录并校验上级关系，禁止形成循环。 */
    public function update(array $data, SysUser $operator): void
    {
        $deptId = (int) ($data['dept_id'] ?? 0);
        $data = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $dept = SysDept::where('del_flag', '0')->find($deptId);
        if (!$dept) {
            throw new BusinessException('部门不存在');
        }
        $newParentId = (int) ($data['parent_id'] ?? $dept->parent_id);
        if ($newParentId === $deptId) {
            throw new BusinessException('上级部门不能是自己');
        }

        // 禁止把范围外部门挪进自己树下以扩大数据权限。
        DataScope::assertDeptAssignable($operator, $deptId);
        if ($newParentId > 0) {
            DataScope::assertDeptAssignable($operator, $newParentId);
        } elseif (!$operator->isAdmin()) {
            throw new BusinessException('没有权限将部门调整为顶级部门');
        }

        $all = SysDept::where('del_flag', '0')->field('dept_id,parent_id,ancestors')->select()->toArray();
        $children = TreeTraversal::selfAndChildrenIds($deptId, $all, 'dept_id');
        if (in_array($newParentId, $children, true)) {
            throw new BusinessException('上级部门不能是自己的下级');
        }

        $newParent = $newParentId > 0 ? SysDept::where('del_flag', '0')->find($newParentId) : null;
        if ($newParentId > 0 && !$newParent) {
            throw new BusinessException('上级部门不存在');
        }
        $newAncestors = $newParent
            ? trim((string) $newParent->ancestors . ',' . $newParent->dept_id, ',')
            : '0';
        $oldAncestors = (string) $dept->ancestors;

        Db::transaction(function () use ($data, $operator, $newParentId, $newAncestors, $dept, $oldAncestors, $deptId, $children): void {
            $data = AuditFields::mergeUpdate($data, (string) $operator->user_name);
            $data['parent_id'] = $newParentId;
            $data['ancestors'] = $newAncestors;
            $dept->save($data);

            // 同步更新所有子部门 ancestors
            $oldPrefix = $oldAncestors === '' ? (string) $deptId : ($oldAncestors . ',' . $deptId);
            $newPrefix = $newAncestors === '' ? (string) $deptId : ($newAncestors . ',' . $deptId);
            $childrenOnly = array_values(array_filter($children, fn($id) => $id !== $deptId));
            if ($childrenOnly && $oldPrefix !== $newPrefix) {
                $childRows = SysDept::whereIn('dept_id', $childrenOnly)->select();
                foreach ($childRows as $child) {
                    $anc = (string) $child->ancestors;
                    if ($anc === $oldPrefix || str_starts_with($anc, $oldPrefix . ',')) {
                        $child->ancestors = $newPrefix . substr($anc, strlen($oldPrefix));
                        $child->save();
                    }
                }
            }
        });
    }

    /** 删除前检查部门和用户引用，避免产生孤立数据。 */
    public function remove(int $deptId, SysUser $operator): void
    {
        DataScope::assertDeptAssignable($operator, $deptId);
        if (SysDept::where('parent_id', $deptId)->where('del_flag', '0')->count() > 0) {
            throw new BusinessException('存在下级部门,不允许删除');
        }
        if (SysUser::where('dept_id', $deptId)->where('del_flag', '0')->count() > 0) {
            throw new BusinessException('部门存在用户,不允许删除');
        }
        $dept = SysDept::find($deptId);
        if ($dept) {
            $dept->del_flag = '2';
            $dept->save();
        }
    }

    /** 校验排序参数并在同一事务中批量更新。 */
    public function updateSort(array $data, SysUser $operator): void
    {
        $deptIds = array_values(array_filter(array_map('intval', explode(',', (string) ($data['dept_ids'] ?? '')))));
        $orderNums = array_map('intval', explode(',', (string) ($data['order_nums'] ?? '')));
        if ($deptIds === [] || count($deptIds) !== count($orderNums)) {
            throw new BusinessException('排序参数不正确');
        }
        foreach ($deptIds as $deptId) {
            DataScope::assertDeptAssignable($operator, $deptId);
        }
        Db::startTrans();
        try {
            foreach ($deptIds as $i => $deptId) {
                SysDept::where('dept_id', $deptId)->where('del_flag', '0')->update(array_merge(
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
}
