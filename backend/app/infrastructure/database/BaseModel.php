<?php
declare(strict_types=1);

namespace app\infrastructure\database;

use think\Model;

/**
 * 公共 Model 基类
 * - save() 时由 ORM 自动维护 create_time / update_time
 * - Db::update 等非 save 场景请用 createAudit() / updateAudit()
 */
abstract class BaseModel extends Model
{
    protected $autoWriteTimestamp = 'datetime';
    protected $createTime = 'create_time';
    protected $updateTime = 'update_time';
    protected $dateFormat = 'Y-m-d H:i:s';

    public static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Db::insert 等不走 save() 时补齐创建审计字段
     *
     * @return array{create_by?: string, create_time: string, update_time: string}
     */
    public static function createAudit(?string $operator = null, ?string $at = null): array
    {
        $now = $at ?? static::now();
        $cols = [
            'create_time' => $now,
            'update_time' => $now,
        ];
        $name = $operator ?? static::resolveOperator();
        if ($name !== '') {
            $cols['create_by'] = $name;
        }
        return $cols;
    }

    /**
     * Db::update / Query::update 等不走 save() 时补齐修改审计字段
     *
     * @return array{update_by?: string, update_time: string}
     */
    public static function updateAudit(?string $operator = null, ?string $at = null): array
    {
        $cols = ['update_time' => $at ?? static::now()];
        $name = $operator ?? static::resolveOperator();
        if ($name !== '') {
            $cols['update_by'] = $name;
        }
        return $cols;
    }

    protected static function resolveOperator(): string
    {
        try {
            $user = request()->authUser ?? null;
            return is_object($user) && isset($user->user_name)
                ? (string) $user->user_name
                : '';
        } catch (\Throwable) {
            return '';
        }
    }
}
