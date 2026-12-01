<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\infrastructure\excel\ExcelExport;
use app\common\utils\AuditFields;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysPost;
use think\facade\Db;
use think\Response;

class PostService extends BaseService
{
    /** 主键及创建、修改审计字段禁止由客户端直接写入。 */
    public const WRITE_FIELDS = ['post_code', 'post_name', 'post_sort', 'status', 'remark'];

    public function list(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->filteredQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function optionselect(): array
    {
        return SysPost::where('status', '0')->order('post_sort')->select()->toArray();
    }

    public function detail(int $postId): ?array
    {
        return SysPost::find($postId)?->toArray();
    }

    public function create(array $data, string $operator): void
    {
        $payload = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        (new SysPost())->save(AuditFields::mergeCreate($payload, $operator));
    }

    public function update(array $data, string $operator): void
    {
        $post = SysPost::find((int) ($data['post_id'] ?? 0));
        if (!$post) {
            throw new BusinessException('岗位不存在');
        }
        $payload = array_intersect_key($data, array_flip(self::WRITE_FIELDS));
        $post->save(AuditFields::mergeUpdate($payload, $operator));
    }

    public function remove(array $ids): void
    {
        if ($ids === []) {
            throw new BusinessException('岗位编号不能为空');
        }
        $assigned = Db::name('sys_user_post')->whereIn('post_id', $ids)->count();
        if ($assigned > 0) {
            throw new BusinessException('岗位已分配，不能删除');
        }
        SysPost::destroy($ids);
    }

    public function export(array $params): Response
    {
        $rows = $this->filteredQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['post_id'] ?? '',
                $r['post_code'] ?? '',
                $r['post_name'] ?? '',
                $r['post_sort'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '停用',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('post', [
            '岗位编号', '岗位编码', '岗位名称', '岗位排序', '状态', '创建时间',
        ], $data);
    }

    private function filteredQuery(array $params): \think\db\Query
    {
        $query = SysPost::order('post_sort', 'asc');
        if ($code = ($params['postCode'] ?? $params['post_code'] ?? null)) {
            $query->whereLike('post_code', '%' . $code . '%');
        }
        if ($name = ($params['postName'] ?? $params['post_name'] ?? null)) {
            $query->whereLike('post_name', '%' . $name . '%');
        }
        $status = $params['status'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        return $query;
    }
}
