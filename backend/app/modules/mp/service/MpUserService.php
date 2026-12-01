<?php
declare(strict_types=1);

namespace app\modules\mp\service;

use app\infrastructure\database\DateRange;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\mp\model\MpUser;
use think\facade\Db;

class MpUserService extends BaseService
{
    public function list(array $params, int $page, int $size): array
    {
        $query = MpUser::order('mp_user_id', 'desc');
        foreach (['nick_name', 'phonenumber', 'openid'] as $field) {
            if (!empty($params[$field])) {
                $query->whereLike($field, '%' . trim((string) $params[$field]) . '%');
            }
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        DateRange::apply($query, $params, 'create_time');
        $total = (clone $query)->count();
        return [$query->page($page, $size)->select()->toArray(), $total];
    }

    public function find(int $id): MpUser
    {
        return MpUser::find($id) ?? throw new BusinessException('小程序用户不存在');
    }

    public function update(int $id, array $data): void
    {
        // 状态和会话版本在同一事务内更新，重新启用时不会恢复旧会话。
        Db::transaction(function () use ($id, $data) {
            $user = MpUser::where('mp_user_id', $id)->lock(true)->find();
            if (!$user) {
                throw new BusinessException('小程序用户不存在');
            }
            $fields = $this->profileFields($data);
            foreach (['sex', 'status'] as $field) {
                if (array_key_exists($field, $data)) {
                    $allowed = $field === 'sex' ? ['0', '1', '2'] : ['0', '1'];
                    if (!in_array((string) $data[$field], $allowed, true)) {
                        throw new BusinessException('状态或性别值不正确');
                    }
                    $fields[$field] = (string) $data[$field];
                }
            }
            if (array_key_exists('remark', $data)) {
                $fields['remark'] = mb_substr((string) $data['remark'], 0, 500);
            }
            if (isset($fields['status']) && $fields['status'] !== (string) $user->status) {
                $fields['token_version'] = (int) $user->token_version + 1;
            }
            $user->save($fields);
        });
    }

    public function profileFields(array $data, bool $allowPhone = true): array
    {
        $fields = [];
        $allowed = ['nick_name' => 64, 'avatar' => 500];
        if ($allowPhone) {
            $allowed['phonenumber'] = 20;
        }
        foreach ($allowed as $field => $max) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            if (!is_string($data[$field]) || mb_strlen($data[$field]) > $max) {
                throw new BusinessException('用户资料格式或长度不正确');
            }
            $fields[$field] = trim($data[$field]);
        }
        if (isset($fields['nick_name']) && $fields['nick_name'] === '') {
            throw new BusinessException('昵称不能为空');
        }
        if (!empty($fields['avatar'])
            && !preg_match('~^https?://~i', $fields['avatar'])
            && !preg_match('~^/storage/~', $fields['avatar'])) {
            throw new BusinessException('头像必须为 HTTP/HTTPS 或 /storage/ 地址');
        }
        if (!empty($fields['phonenumber']) && !preg_match('/^\+?[0-9\- ]{5,20}$/', $fields['phonenumber'])) {
            throw new BusinessException('手机号格式不正确');
        }
        return $fields;
    }

    public function remove(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if ($ids === []) {
            throw new BusinessException('请选择要删除的用户');
        }
        MpUser::whereIn('mp_user_id', $ids)->delete();
    }
}
