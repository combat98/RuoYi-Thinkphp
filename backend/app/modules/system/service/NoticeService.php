<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\common\utils\AuditFields;
use app\modules\system\security\DataScope;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysNotice;
use app\modules\system\model\SysNoticeRead;
use app\modules\system\model\SysUser;
use think\facade\Db;

class NoticeService extends BaseService
{
    public function list(array $params, int $pageNum, int $pageSize): array
    {
        $query = SysNotice::order('notice_id', 'desc');
        if (!empty($params['notice_title'])) {
            $query->whereLike('notice_title', '%' . $params['notice_title'] . '%');
        }
        if (!empty($params['create_by'])) {
            $query->whereLike('create_by', '%' . $params['create_by'] . '%');
        }
        if (isset($params['notice_type']) && $params['notice_type'] !== '') {
            $query->where('notice_type', $params['notice_type']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function info(int $noticeId): array
    {
        $row = SysNotice::find($noticeId);
        if (!$row) {
            throw new BusinessException('公告不存在');
        }
        return $row->toArray();
    }

    public function create(array $data, string $operator): void
    {
        $notice = new SysNotice();
        $notice->save($this->fill($data, $operator, true));
    }

    public function update(array $data, string $operator): void
    {
        $noticeId = (int) ($data['notice_id'] ?? 0);
        $notice = SysNotice::find($noticeId);
        if (!$notice) {
            throw new BusinessException('公告不存在');
        }
        $notice->save($this->fill($data, $operator, false));
    }

    public function remove(array $ids): void
    {
        $ids = array_values(array_filter(array_map('intval', $ids), fn ($id) => $id > 0));
        if ($ids === []) {
            return;
        }
        Db::startTrans();
        try {
            SysNoticeRead::whereIn('notice_id', $ids)->delete();
            SysNotice::whereIn('notice_id', $ids)->delete();
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 顶部铃铛：最近公告 + 未读数
     *
     * @return array{0: list<array>, 1: int}
     */
    public function listTop(int $userId, int $limit = 10): array
    {
        $baseSql = function () use ($userId) {
            return Db::name('sys_notice')->alias('n')
                ->leftJoin('sys_notice_read r', 'r.notice_id = n.notice_id AND r.user_id = ' . (int) $userId)
                ->where('n.status', '0');
        };

        $unread = (int) (clone $baseSql())->whereNull('r.read_id')->count();

        // 两种数据库的公告时间列都保存到秒，直接读取已有时间格式。
        $rows = $baseSql()
            ->fieldRaw('n.notice_id, n.notice_title, n.notice_type, n.create_time,
                CASE WHEN r.read_id IS NULL THEN 0 ELSE 1 END AS is_read')
            ->order('n.notice_id', 'desc')
            ->limit($limit)
            ->select()
            ->toArray();

        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'notice_id'    => (int) $row['notice_id'],
                'notice_title' => $row['notice_title'],
                'notice_type'  => $row['notice_type'],
                'create_time'  => $row['create_time'],
                'is_read'      => (bool) ((int) ($row['is_read'] ?? 0)),
            ];
        }

        return [$items, $unread];
    }

    /**
     * @param list<int> $noticeIds
     */
    public function markRead(int $userId, array $noticeIds): void
    {
        $noticeIds = array_values(array_unique(array_filter(array_map('intval', $noticeIds), fn ($id) => $id > 0)));
        if ($noticeIds === []) {
            throw new BusinessException('公告编号无效');
        }

        $validIds = SysNotice::whereIn('notice_id', $noticeIds)
            ->where('status', '0')
            ->column('notice_id');
        $validIds = array_map('intval', $validIds);
        if ($validIds === []) {
            throw new BusinessException('公告不存在或已关闭');
        }

        $this->insertReads($userId, $validIds);
    }

    /** 标记当前用户全部未读公告为已读 */
    public function markAllRead(int $userId): void
    {
        $unreadIds = Db::name('sys_notice')->alias('n')
            ->leftJoin('sys_notice_read r', 'r.notice_id = n.notice_id AND r.user_id = ' . (int) $userId)
            ->where('n.status', '0')
            ->whereNull('r.read_id')
            ->column('n.notice_id');
        $unreadIds = array_map('intval', $unreadIds ?: []);
        if ($unreadIds === []) {
            return;
        }
        $this->insertReads($userId, $unreadIds);
    }

    /** @param list<int> $noticeIds */
    private function insertReads(int $userId, array $noticeIds): void
    {
        $now = date('Y-m-d H:i:s');
        if (Db::connect()->getConfig('type') === 'pgsql') {
            foreach ($noticeIds as $noticeId) {
                // 并发重复标记仍视为成功，避免唯一键异常使外层事务失效。
                Db::execute(
                    'INSERT INTO sys_notice_read (notice_id, user_id, read_time) VALUES (?, ?, ?)
                    ON CONFLICT (user_id, notice_id) DO NOTHING',
                    [$noticeId, $userId, $now]
                );
            }
            return;
        }
        foreach ($noticeIds as $noticeId) {
            try {
                Db::name('sys_notice_read')->insert([
                    'notice_id' => $noticeId,
                    'user_id'   => $userId,
                    'read_time' => $now,
                ]);
            } catch (\Throwable $e) {
                // 唯一键冲突视为已读成功（并发标记）
                $msg = $e->getMessage();
                if (!str_contains($msg, 'Duplicate') && !str_contains($msg, 'uk_user_notice') && (int) $e->getCode() !== 23000) {
                    throw $e;
                }
            }
        }
    }

    public function readUsers(int $noticeId, ?string $search, int $pageNum, int $pageSize, ?SysUser $operator = null): array
    {
        if ($noticeId <= 0) {
            throw new BusinessException('公告编号无效');
        }
        if (!SysNotice::find($noticeId)) {
            throw new BusinessException('公告不存在');
        }

        $query = Db::name('sys_notice_read')->alias('r')
            ->join('sys_user u', 'u.user_id = r.user_id')
            ->leftJoin('sys_dept d', 'd.dept_id = u.dept_id')
            ->where('r.notice_id', $noticeId)
            ->where('u.del_flag', '0')
            ->field('u.user_id, u.user_name, u.nick_name, d.dept_name, u.phonenumber, r.read_time');

        if ($operator !== null) {
            DataScope::applyUserQuery($query, $operator, 'u');
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%' . trim($search) . '%';
            $query->where(function ($q) use ($term) {
                $q->whereLike('u.user_name', $term)->whereOr('u.nick_name', 'like', $term);
            });
        }

        $total = (clone $query)->count();
        $rows = $query->order('r.read_time', 'desc')
            ->page($pageNum, $pageSize)
            ->select()
            ->toArray();

        return [$rows, $total];
    }

    private function fill(array $data, string $operator, bool $creating): array
    {
        $fields = [];
        foreach (['notice_title', 'notice_type', 'notice_content', 'status', 'remark'] as $field) {
            if (array_key_exists($field, $data)) {
                $fields[$field] = $data[$field];
            }
        }
        // 仅新建时默认正常；编辑未携带 status 时不得覆盖为 0，否则会重新发布已关闭公告
        if ($creating) {
            if (!isset($fields['status']) || $fields['status'] === '') {
                $fields['status'] = '0';
            }
        } elseif (array_key_exists('status', $fields) && $fields['status'] === '') {
            unset($fields['status']);
        }
        return AuditFields::merge($fields, $operator, $creating);
    }
}
