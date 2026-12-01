<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\infrastructure\excel\ExcelExport;
use app\common\utils\AuditFields;
use app\infrastructure\database\DateRange;
use app\core\http\response\HttpStatus;
use app\modules\system\security\PermissionService;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\system\model\SysConfig;
use app\modules\system\model\SysUser;
use think\facade\Cache;
use think\Response;

class ConfigService extends BaseService
{
    /** 防止客户端通过配置接口覆盖主键和创建审计信息。 */
    private const WRITE_FIELDS = ['config_name', 'config_key', 'config_value', 'config_type', 'remark'];

    public function __construct(
        private PermissionService $permissionService = new PermissionService(),
    ) {
    }

    public function list(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->filteredQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function detail(int $configId): ?array
    {
        return SysConfig::find($configId)?->toArray();
    }

    public function getValueByKey(string $configKey, ?SysUser $user): string
    {
        $configKey = trim($configKey);
        if (!preg_match('/^[a-zA-Z0-9._-]+$/', $configKey)) {
            throw new BusinessException('参数键名不合法');
        }
        $allowed = $user && $this->permissionService->hasPerms($user, 'system:config:query');
        if ($configKey === 'sys.user.initPassword') {
            $allowed = $allowed || ($user && $this->permissionService->hasPerms($user, 'system:user:add'));
        } elseif (in_array($configKey, [
            'sys.index.skinName', 'sys.account.chrtype', 'sys.account.initPasswordModify',
            'sys.account.passwordValidateDays',
        ], true)) {
            $allowed = $user !== null;
        }
        if (!$allowed) {
            throw new BusinessException('没有权限读取该配置', HttpStatus::FORBIDDEN);
        }
        return (string) (SysConfig::where('config_key', $configKey)->value('config_value') ?? '');
    }

    public function create(array $data, string $operator): void
    {
        if (SysConfig::where('config_key', $data['config_key'] ?? '')->find()) {
            throw new BusinessException('参数键名已存在');
        }
        (new SysConfig())->save(AuditFields::mergeCreate(
            array_intersect_key($data, array_flip(self::WRITE_FIELDS)),
            $operator
        ));
    }

    public function update(array $data, string $operator): void
    {
        $row = SysConfig::find((int) ($data['config_id'] ?? 0));
        if (!$row) {
            throw new BusinessException('参数不存在');
        }
        $key = (string) ($data['config_key'] ?? $row->config_key);
        if ($key !== '' && SysConfig::where('config_key', $key)->where('config_id', '<>', (int) $row->config_id)->find()) {
            throw new BusinessException('参数键名已存在');
        }
        $row->save(AuditFields::mergeUpdate(
            array_intersect_key($data, array_flip(self::WRITE_FIELDS)),
            $operator
        ));
    }

    public function remove(array $ids): void
    {
        if ($ids === []) {
            throw new BusinessException('参数主键不能为空');
        }
        $builtin = SysConfig::whereIn('config_id', $ids)->where('config_type', 'Y')->count();
        if ($builtin > 0) {
            throw new BusinessException('系统内置参数不能删除');
        }
        SysConfig::destroy($ids);
    }

    public function refreshCache(): void
    {
        Cache::tag('config')->clear();
    }

    public function export(array $params): Response
    {
        $rows = $this->filteredQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['config_id'] ?? '',
                $r['config_name'] ?? '',
                $r['config_key'] ?? '',
                $r['config_value'] ?? '',
                (($r['config_type'] ?? '') === 'Y') ? '是' : '否',
                $r['remark'] ?? '',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('config', [
            '参数主键', '参数名称', '参数键名', '参数键值', '系统内置', '备注', '创建时间',
        ], $data);
    }

    /** 列表和导出共享全部过滤条件，输出形式不影响查询范围。 */
    public function filteredQuery(array $params): \think\db\Query
    {
        $query = SysConfig::order('config_id', 'asc');
        if ($name = ($params['configName'] ?? $params['config_name'] ?? null)) {
            $query->whereLike('config_name', '%' . $name . '%');
        }
        if ($key = ($params['configKey'] ?? $params['config_key'] ?? null)) {
            $query->whereLike('config_key', '%' . $key . '%');
        }
        $type = $params['configType'] ?? $params['config_type'] ?? null;
        if ($type !== null && $type !== '') {
            $query->where('config_type', $type);
        }
        DateRange::apply($query, $params);
        return $query;
    }
}
