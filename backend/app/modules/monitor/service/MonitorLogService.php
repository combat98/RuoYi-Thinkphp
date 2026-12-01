<?php
declare(strict_types=1);

namespace app\modules\monitor\service;

use app\infrastructure\logging\OperLog as OperLogAttr;
use app\modules\system\security\LoginGuard;
use app\infrastructure\excel\ExcelExport;
use app\infrastructure\database\DateRange;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\infrastructure\logging\model\SysLogininfor;
use app\infrastructure\logging\model\SysOperLog;
use think\Response;

/**
 * 操作日志与登录日志查询、导出、清理服务
 */
class MonitorLogService extends BaseService
{
    public function operlogList(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->buildOperlogQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function operlogExport(array $params): Response
    {
        $rows = $this->buildOperlogQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $type = (int) ($r['business_type'] ?? 0);
            $data[] = [
                $r['oper_id'] ?? '',
                $r['title'] ?? '',
                OperLogAttr::label($type),
                $r['request_method'] ?? '',
                $r['oper_name'] ?? '',
                $r['oper_ip'] ?? '',
                ((int) ($r['status'] ?? 0)) === 0 ? '成功' : '失败',
                $r['oper_time'] ?? '',
                $r['cost_time'] ?? 0,
            ];
        }

        return ExcelExport::download('operlog', [
            '日志编号', '系统模块', '操作类型', '请求方式', '操作人员', '操作地址', '操作状态', '操作时间', '消耗时间(ms)',
        ], $data);
    }

    public function operlogRemove(array $ids): void
    {
        if (!$ids) {
            throw new BusinessException('请选择要删除的日志');
        }
        SysOperLog::destroy($ids);
    }

    public function operlogClean(): void
    {
        SysOperLog::where('oper_id', '>', 0)->delete();
    }

    public function logininforList(array $params, int $pageNum, int $pageSize): array
    {
        $query = $this->buildLogininforQuery($params);
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function logininforExport(array $params): Response
    {
        $rows = $this->buildLogininforQuery($params)->limit(10000)->select()->toArray();
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['info_id'] ?? '',
                $r['user_name'] ?? '',
                $r['ipaddr'] ?? '',
                $r['login_location'] ?? '',
                $r['browser'] ?? '',
                $r['os'] ?? '',
                (($r['status'] ?? '') === '0') ? '成功' : '失败',
                $r['msg'] ?? '',
                $r['login_time'] ?? '',
            ];
        }
        return ExcelExport::download('logininfor', [
            '访问编号', '用户名称', '登录地址', '登录地点', '浏览器', '操作系统', '登录状态', '操作信息', '登录时间',
        ], $data);
    }

    public function unlockUser(string $userName): void
    {
        $userName = trim($userName);
        if ($userName === '') {
            throw new BusinessException('用户名不能为空');
        }
        LoginGuard::unlock($userName);
    }

    public function logininforRemove(array $ids): void
    {
        SysLogininfor::destroy($ids);
    }

    public function logininforClean(): void
    {
        SysLogininfor::where('info_id', '>', 0)->delete();
    }

    private function buildOperlogQuery(array $params)
    {
        $query = SysOperLog::whereRaw('1=1');

        if ($title = ($params['title'] ?? null)) {
            $query->whereLike('title', '%' . $title . '%');
        }
        if ($name = ($params['operName'] ?? $params['oper_name'] ?? null)) {
            $query->whereLike('oper_name', '%' . $name . '%');
        }
        if ($ip = ($params['operIp'] ?? $params['oper_ip'] ?? null)) {
            $query->whereLike('oper_ip', '%' . $ip . '%');
        }
        $businessType = $params['businessType'] ?? $params['business_type'] ?? null;
        if ($businessType !== null && $businessType !== '') {
            $query->where('business_type', (int) $businessType);
        }
        if ($businessTypes = ($params['businessTypes'] ?? $params['business_types'] ?? null)) {
            $types = array_filter(array_map('intval', explode(',', (string) $businessTypes)));
            if ($types) {
                $query->whereIn('business_type', $types);
            }
        }
        $status = $params['status'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status', (int) $status);
        }

        $nested = $params['params'] ?? null;
        $begin = is_array($nested) ? ($nested['beginTime'] ?? null) : ($params['beginTime'] ?? null);
        $end = is_array($nested) ? ($nested['endTime'] ?? null) : ($params['endTime'] ?? null);
        if ($begin) {
            $query->where('oper_time', '>=', $begin);
        }
        if ($end) {
            $query->where('oper_time', '<=', $end);
        }

        $colMap = [
            'operId' => 'oper_id',
            'operName' => 'oper_name',
            'operTime' => 'oper_time',
            'costTime' => 'cost_time',
            'title' => 'title',
            'status' => 'status',
        ];
        $orderCol = (string) ($params['orderByColumn'] ?? 'operTime');
        $dbCol = $colMap[$orderCol] ?? 'oper_time';
        $asc = str_contains(strtolower((string) ($params['isAsc'] ?? 'descending')), 'asc');
        $query->order($dbCol, $asc ? 'asc' : 'desc');

        return $query;
    }

    private function buildLogininforQuery(array $params)
    {
        $query = SysLogininfor::order('info_id', 'desc');
        if ($name = ($params['userName'] ?? $params['user_name'] ?? null)) {
            $query->whereLike('user_name', '%' . $name . '%');
        }
        if ($ip = ($params['ipaddr'] ?? null)) {
            $query->whereLike('ipaddr', '%' . $ip . '%');
        }
        $status = $params['status'] ?? null;
        if ($status !== null && $status !== '') {
            $query->where('status', $status);
        }
        DateRange::apply($query, $params, 'login_time');
        return $query;
    }
}
