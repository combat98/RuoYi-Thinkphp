<?php
declare(strict_types=1);

namespace app\modules\monitor\scheduler;

use app\modules\monitor\model\SysJob;
use app\modules\monitor\model\SysJobLog;

/**
 * 任务执行器（立即执行 / 调度触发）
 */
class JobExecutor
{
    private JobInvoker $invoker;

    public function __construct(?JobInvoker $invoker = null)
    {
        $this->invoker = $invoker ?: new JobInvoker();
    }

    public function invoker(): JobInvoker
    {
        return $this->invoker;
    }

    public function execute(SysJob $job, bool $manual = false): void
    {
        $key = 'job_running:' . $job->job_id;
        $lockToken = null;
        if ((string) $job->concurrent === '1') {
            $lockToken = \app\infrastructure\cache\CacheLock::acquire($key, 3600);
            if ($lockToken === null) {
                if ($manual) {
                    throw new \RuntimeException('任务正在执行，请稍后再试');
                }
                return;
            }
        }

        $start = microtime(true);
        $startTime = date('Y-m-d H:i:s');
        $status = '0';
        $jobMessage = $manual ? '手动触发执行成功' : '定时执行成功';
        $exceptionInfo = '';
        try {
            $this->invoker->invoke((string) $job->invoke_target);
        } catch (\Throwable $e) {
            $status = '1';
            $jobMessage = $manual ? '手动触发执行失败' : '定时执行失败';
            $exceptionInfo = mb_substr($e->getMessage(), 0, 1900);
        } finally {
            if ($lockToken !== null) {
                \app\infrastructure\cache\CacheLock::release($key, $lockToken);
            }
            $cost = (int) round((microtime(true) - $start) * 1000);
            $endTime = date('Y-m-d H:i:s');
            try {
                $log = new SysJobLog();
                $log->save([
                    'job_id' => (int) $job->job_id,
                    'job_name' => $job->job_name,
                    'job_group' => $job->job_group,
                    'invoke_target' => $job->invoke_target,
                    'job_message' => $jobMessage . '，耗时 ' . $cost . ' ms',
                    'status' => $status,
                    'exception_info' => $exceptionInfo,
                    'start_time' => $startTime,
                    'end_time' => $endTime,
                    'create_time' => $endTime,
                ]);
            } catch (\Throwable) {
                // 日志失败不影响
            }
        }

        if ($status === '1' && $manual) {
            throw new \RuntimeException($exceptionInfo ?: '任务执行失败');
        }
    }
}
