<?php
declare(strict_types=1);

namespace app\common\utils;

use app\infrastructure\database\BaseModel;

/**
 * 若依公共审计字段（create_by / update_by；时间字段见 BaseModel）
 */
class AuditFields
{
    public const CREATE_BY = 'create_by';
    public const CREATE_TIME = 'create_time';
    public const UPDATE_BY = 'update_by';
    public const UPDATE_TIME = 'update_time';

    /** save() 场景：仅 merge 操作人，create_time / update_time 由 BaseModel 自动写入 */
    public static function mergeCreate(array $data, string $operator): array
    {
        $data[self::CREATE_BY] = $operator;
        return $data;
    }

    public static function mergeUpdate(array $data, string $operator): array
    {
        $data[self::UPDATE_BY] = $operator;
        return $data;
    }

    public static function merge(array $data, string $operator, bool $creating): array
    {
        return $creating
            ? self::mergeCreate($data, $operator)
            : self::mergeUpdate($data, $operator);
    }

    /** Db 批量更新等 bypass Model::save() 的场景（含 update_time） */
    public static function update(string $operator, ?string $at = null): array
    {
        return BaseModel::updateAudit($operator, $at);
    }

    /** Db 直写等 bypass Model::save() 的场景（含 create_time / update_time） */
    public static function create(string $operator, ?string $at = null): array
    {
        return BaseModel::createAudit($operator, $at);
    }
}
