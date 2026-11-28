<?php
declare(strict_types=1);

namespace app\common\security;

/** 部门、菜单共用的树查询；按邻接表遍历，避免反复扫描整棵树。 */
class TreeTraversal
{
    /**
     * 返回节点自身及所有后代；访问集合可阻止历史脏数据中的环造成死循环。
     *
     * @param list<array<string,mixed>> $rows
     * @return list<int>
     */
    public static function selfAndChildrenIds(int $rootId, array $rows, string $idColumn): array
    {
        $children = [];
        foreach ($rows as $row) {
            $children[(int) ($row['parent_id'] ?? 0)][] = (int) ($row[$idColumn] ?? 0);
        }

        $ids = [$rootId];
        $visited = [$rootId => true];
        for ($index = 0; $index < count($ids); $index++) {
            foreach ($children[$ids[$index]] ?? [] as $id) {
                if ($id > 0 && !isset($visited[$id])) {
                    $visited[$id] = true;
                    $ids[] = $id;
                }
            }
        }
        return $ids;
    }
}
