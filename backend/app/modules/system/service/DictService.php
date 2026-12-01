<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\infrastructure\excel\ExcelExport;
use app\common\utils\AuditFields;
use app\infrastructure\database\DateRange;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysDictData;
use app\modules\system\model\SysDictType;
use think\facade\Cache;
use think\facade\Db;
use think\Response;

class DictService extends BaseService
{
    public const TYPE_FIELDS = ['dict_name', 'dict_type', 'status', 'remark'];
    public const DATA_FIELDS = [
        'dict_sort', 'dict_label', 'dict_value', 'dict_type',
        'css_class', 'list_class', 'is_default', 'status', 'remark',
    ];

    public function typeList(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->typeQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function typeOptionselect(): array
    {
        return SysDictType::select()->toArray();
    }

    public function typeInfo(int $dictId): ?array
    {
        return SysDictType::find($dictId)?->toArray();
    }

    public function typeCreate(array $data, string $operator): void
    {
        $payload = array_intersect_key($data, array_flip(self::TYPE_FIELDS));
        (new SysDictType())->save(AuditFields::mergeCreate($payload, $operator));
    }

    public function typeUpdate(array $data, string $operator): void
    {
        $row = SysDictType::find((int) ($data['dict_id'] ?? 0));
        if (!$row) {
            throw new BusinessException('字典类型不存在');
        }
        $oldType = (string) $row->dict_type;
        $newType = array_key_exists('dict_type', $data) ? (string) $data['dict_type'] : $oldType;
        Db::startTrans();
        try {
            $row->save(AuditFields::mergeUpdate(
                array_intersect_key($data, array_flip(self::TYPE_FIELDS)),
                $operator
            ));
            if ($newType !== '' && $newType !== $oldType) {
                SysDictData::where('dict_type', $oldType)->update(['dict_type' => $newType]);
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function typeRemove(array $ids): void
    {
        $types = SysDictType::whereIn('dict_id', $ids)->column('dict_type');
        Db::startTrans();
        try {
            SysDictType::destroy($ids);
            if ($types) {
                SysDictData::whereIn('dict_type', $types)->delete();
            }
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            throw $e;
        }
    }

    public function typeRefreshCache(): void
    {
        Cache::tag('dict')->clear();
    }

    public function typeExport(array $params): Response
    {
        $rows = $this->typeQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['dict_id'] ?? '',
                $r['dict_name'] ?? '',
                $r['dict_type'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '停用',
                $r['remark'] ?? '',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('dict_type', [
            '字典编号', '字典名称', '字典类型', '状态', '备注', '创建时间',
        ], $data);
    }

    public function dataList(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->dataQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function dataInfo(int $dictCode): ?array
    {
        return SysDictData::find($dictCode)?->toArray();
    }

    public function dataByType(string $dictType): array
    {
        return SysDictData::where('dict_type', $dictType)->where('status', '0')->order('dict_sort')->select()->toArray();
    }

    public function dataCreate(array $data, string $operator): void
    {
        $payload = array_intersect_key($data, array_flip(self::DATA_FIELDS));
        (new SysDictData())->save(AuditFields::mergeCreate($payload, $operator));
    }

    public function dataUpdate(array $data, string $operator): void
    {
        $row = SysDictData::find((int) ($data['dict_code'] ?? 0));
        if (!$row) {
            throw new BusinessException('字典数据不存在');
        }
        $row->save(AuditFields::mergeUpdate(
            array_intersect_key($data, array_flip(self::DATA_FIELDS)),
            $operator
        ));
    }

    public function dataRemove(array $ids): void
    {
        SysDictData::destroy($ids);
    }

    public function dataExport(array $params): Response
    {
        $rows = $this->dataQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['dict_code'] ?? '',
                $r['dict_label'] ?? '',
                $r['dict_value'] ?? '',
                $r['dict_type'] ?? '',
                $r['dict_sort'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '停用',
                $r['remark'] ?? '',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('dict_data', [
            '字典编码', '字典标签', '字典键值', '字典类型', '字典排序', '状态', '备注', '创建时间',
        ], $data);
    }

    /** 字典类型列表与导出共用查询，保证筛选范围完全一致。 */
    public function typeQuery(array $params): \think\db\Query
    {
        $query = SysDictType::order('dict_id', 'asc');
        if ($name = ($params['dictName'] ?? $params['dict_name'] ?? null)) {
            $query->whereLike('dict_name', '%' . $name . '%');
        }
        if ($type = ($params['dictType'] ?? $params['dict_type'] ?? null)) {
            $query->whereLike('dict_type', '%' . $type . '%');
        }
        $status = $params['status'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        DateRange::apply($query, $params);
        return $query;
    }

    /** 字典数据列表与导出共用查询，避免后续新增筛选条件时发生分叉。 */
    public function dataQuery(array $params): \think\db\Query
    {
        $query = SysDictData::order('dict_sort', 'asc');
        if ($type = ($params['dictType'] ?? $params['dict_type'] ?? null)) {
            $query->where('dict_type', $type);
        }
        if ($label = ($params['dictLabel'] ?? $params['dict_label'] ?? null)) {
            $query->whereLike('dict_label', '%' . $label . '%');
        }
        $status = $params['status'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        return $query;
    }
}
