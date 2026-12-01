<?php
declare(strict_types=1);

namespace app\modules\monitor\service;

use app\infrastructure\cache\CacheLock;
use app\infrastructure\excel\ExcelExport;
use app\modules\monitor\scheduler\JobExecutor;
use app\modules\monitor\scheduler\JobInvoker;
use app\modules\monitor\scheduler\QuartzCron;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\monitor\model\SysJob;
use app\modules\monitor\model\SysJobLog;
use think\facade\Cache;
use think\Response;

class JobService extends BaseService
{
    private JobExecutor $executor;
    private JobInvoker $invoker;

    public function __construct()
    {
        $this->invoker = new JobInvoker();
        $this->executor = new JobExecutor($this->invoker);
    }

    public function list(array $params, int $pageNum, int $pageSize): array
    {
        $query = SysJob::order('job_id', 'asc');
        if (!empty($params['job_name'])) {
            $query->whereLike('job_name', '%' . $params['job_name'] . '%');
        }
        if (!empty($params['job_group'])) {
            $query->where('job_group', $params['job_group']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        foreach ($rows as &$row) {
            $row['next_valid_time'] = $this->nextValidTime($row['cron_expression'] ?? '');
        }
        unset($row);
        return [$rows, $total];
    }

    public function detail(int $jobId): array
    {
        $row = SysJob::find($jobId);
        if (!$row) {
            throw new BusinessException('任务不存在');
        }
        $data = $row->toArray();
        $data['next_valid_time'] = $this->nextValidTime($data['cron_expression'] ?? '');
        return $data;
    }

    public function create(array $data, string $operator): void
    {
        $this->validate($data);
        $status = (string) ($data['status'] ?? '1');
        $job = new SysJob();
        $job->save([
            'job_name' => $data['job_name'],
            'job_group' => $data['job_group'] ?? 'DEFAULT',
            'invoke_target' => $data['invoke_target'],
            'cron_expression' => $data['cron_expression'] ?? '',
            'misfire_policy' => $data['misfire_policy'] ?? '3',
            'concurrent' => $data['concurrent'] ?? '1',
            'status' => $status,
            'remark' => $data['remark'] ?? '',
            'create_by' => $operator,
        ]);
    }

    public function update(array $data, string $operator): void
    {
        $this->validate($data);
        $jobId = (int) ($data['job_id'] ?? 0);
        $job = SysJob::find($jobId);
        if (!$job) {
            throw new BusinessException('任务不存在');
        }
        $job->save([
            'job_name' => $data['job_name'],
            'job_group' => $data['job_group'] ?? 'DEFAULT',
            'invoke_target' => $data['invoke_target'],
            'cron_expression' => $data['cron_expression'] ?? '',
            'misfire_policy' => $data['misfire_policy'] ?? '3',
            'concurrent' => $data['concurrent'] ?? '1',
            'status' => $data['status'] ?? '1',
            'remark' => $data['remark'] ?? '',
            'update_by' => $operator,
        ]);
    }

    public function changeStatus(int $jobId, string $status, string $operator): void
    {
        $job = SysJob::find($jobId);
        if (!$job) {
            throw new BusinessException('任务不存在');
        }
        if ($status === '0') {
            QuartzCron::assertValid((string) $job->cron_expression);
            $this->invoker->parse((string) $job->invoke_target);
        }
        $job->save([
            'status' => $status,
            'update_by' => $operator,
        ]);
    }

    public function remove(array $jobIds): void
    {
        if (!$jobIds) {
            throw new BusinessException('请选择要删除的任务');
        }
        SysJob::destroy($jobIds);
    }

    public function run(int $jobId): void
    {
        $job = SysJob::find($jobId);
        if (!$job) {
            throw new BusinessException('任务不存在');
        }
        $this->executor->execute($job, true);
    }

    /** 调度器异步派发入口（非手动） */
    public function runDispatched(SysJob $job): void
    {
        $this->executor->execute($job, false);
    }

    public function export(array $params): Response
    {
        [$rows] = $this->list($params, 1, 10000);
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['job_id'] ?? '',
                $r['job_name'] ?? '',
                $r['job_group'] ?? '',
                $r['invoke_target'] ?? '',
                $r['cron_expression'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '暂停',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('job', [
            '任务编号', '任务名称', '任务组名', '调用目标', 'cron表达式', '状态', '创建时间',
        ], $data);
    }

    public function logList(array $params, int $pageNum, int $pageSize): array
    {
        $query = SysJobLog::order('job_log_id', 'desc');
        if (!empty($params['job_id'])) {
            $query->where('job_id', (int) $params['job_id']);
        }
        if (!empty($params['job_name'])) {
            $query->whereLike('job_name', '%' . $params['job_name'] . '%');
        }
        if (!empty($params['job_group'])) {
            $query->where('job_group', $params['job_group']);
        }
        if (isset($params['status']) && $params['status'] !== '') {
            $query->where('status', $params['status']);
        }
        if (!empty($params['invoke_target'])) {
            $query->whereLike('invoke_target', '%' . $params['invoke_target'] . '%');
        }
        $begin = $params['params']['beginTime'] ?? $params['begin_time'] ?? null;
        $end = $params['params']['endTime'] ?? $params['end_time'] ?? null;
        if ($begin) {
            $query->where('create_time', '>=', strlen((string) $begin) <= 10 ? ($begin . ' 00:00:00') : $begin);
        }
        if ($end) {
            $query->where('create_time', '<=', strlen((string) $end) <= 10 ? ($end . ' 23:59:59') : $end);
        }
        $total = (clone $query)->count();
        $rows = $query->page($pageNum, $pageSize)->select()->toArray();
        return [$rows, $total];
    }

    public function logDetail(int $jobLogId): array
    {
        $row = SysJobLog::find($jobLogId);
        if (!$row) {
            throw new BusinessException('调度日志不存在');
        }
        return $row->toArray();
    }

    public function logClean(): void
    {
        SysJobLog::where('job_log_id', '>', 0)->delete();
    }

    public function logRemove(array $ids): void
    {
        if (!$ids) {
            throw new BusinessException('请选择要删除的日志');
        }
        SysJobLog::destroy($ids);
    }

    public function logExport(array $params): Response
    {
        [$rows] = $this->logList($params, 1, 10000);
        $data = [];
        foreach ($rows as $r) {
            $data[] = [
                $r['job_log_id'] ?? '',
                $r['job_name'] ?? '',
                $r['job_group'] ?? '',
                $r['invoke_target'] ?? '',
                $r['job_message'] ?? '',
                (($r['status'] ?? '') === '0') ? '正常' : '失败',
                $r['exception_info'] ?? '',
                $r['create_time'] ?? '',
            ];
        }
        return ExcelExport::download('job_log', [
            '日志编号', '任务名称', '任务组名', '调用目标', '日志信息', '执行状态', '异常信息', '执行时间',
        ], $data);
    }

    /**
     * 调度器：扫描到期任务
     * - 先收集再异步派发，避免慢任务阻塞后续扫描
     * - 应用 misfire_policy：1/2 补偿漏跑一次，3 放弃
     */
    public function tickDueJobs(?\DateTimeInterface $now = null): int
    {
        $now = $now instanceof \DateTimeImmutable
            ? $now
            : ($now ? \DateTimeImmutable::createFromInterface($now) : new \DateTimeImmutable('now'));
        $lastTickRaw = Cache::get('job_scheduler:last_tick');
        Cache::set('job_scheduler:last_tick', $now->format('Y-m-d H:i:s'), 86400);
        $lastTick = is_string($lastTickRaw) && $lastTickRaw !== ''
            ? new \DateTimeImmutable($lastTickRaw)
            : null;

        $jobs = SysJob::where('status', '0')->select();
        $toFire = [];
        foreach ($jobs as $job) {
            try {
                $cron = new QuartzCron((string) $job->cron_expression);
                $policy = (string) ($job->misfire_policy ?? '3');
                $dueNow = $cron->isDue($now);
                $triggerAt = null;
                if ($dueNow) {
                    $triggerAt = new \DateTimeImmutable($now->format('Y-m-d H:i:s'));
                } elseif ($lastTick && ($now->getTimestamp() - $lastTick->getTimestamp()) > 1 && in_array($policy, ['1', '2'], true)) {
                    // 扫描间隔被拉长时：若 last_tick 之后本应触发却已错过，补偿执行一次
                    $missed = $cron->next($lastTick);
                    if ($missed && $missed < $now) {
                        $triggerAt = $missed;
                    }
                }
                if ($triggerAt !== null && $this->claimFire((int) $job->job_id, $triggerAt)) {
                    $toFire[] = $job;
                }
            } catch (\Throwable) {
                // 单条解析失败不影响其他
            }
        }

        foreach ($toFire as $job) {
            $this->dispatchAsync((int) $job->job_id);
        }
        return count($toFire);
    }

    /**
     * 按任务 + 触发秒抢占一次派发权，避免多调度实例对同一触发点重复执行。
     * 「禁止并发」只覆盖执行窗口；短任务结束后仍可能被第二次扫描再次派发。
     */
    private function claimFire(int $jobId, \DateTimeInterface $triggerAt): bool
    {
        $key = 'job_fire:' . $jobId . ':' . $triggerAt->format('YmdHis');
        return CacheLock::acquire($key, 120) !== null;
    }

    /** 后台派发，避免阻塞调度循环 */
    private function dispatchAsync(int $jobId): void
    {
        $php = PHP_BINARY ?: 'php';
        $think = root_path() . 'think';
        if (!is_file($think)) {
            $job = SysJob::find($jobId);
            if ($job) {
                $this->executor->execute($job, false);
            }
            return;
        }
        $cmd = escapeshellarg($php) . ' ' . escapeshellarg($think) . ' job:run ' . (int) $jobId;
        if (DIRECTORY_SEPARATOR === '\\') {
            pclose(popen('start /B "" ' . $cmd, 'r'));
            return;
        }
        exec($cmd . ' > /dev/null 2>&1 &');
    }

    private function validate(array $data): void
    {
        if (empty($data['job_name'])) {
            throw new BusinessException('任务名称不能为空');
        }
        if (empty($data['invoke_target'])) {
            throw new BusinessException('调用目标字符串不能为空');
        }
        if (empty($data['cron_expression'])) {
            throw new BusinessException('cron执行表达式不能为空');
        }
        $this->invoker->parse((string) $data['invoke_target']);
        QuartzCron::assertValid((string) $data['cron_expression']);
    }

    private function nextValidTime(?string $cronExpression): ?string
    {
        if ($cronExpression === null || trim($cronExpression) === '') {
            return null;
        }
        try {
            $next = (new QuartzCron($cronExpression))->next(new \DateTimeImmutable('now'));
            return $next?->format('Y-m-d H:i:s');
        } catch (\Throwable) {
            return null;
        }
    }
}
