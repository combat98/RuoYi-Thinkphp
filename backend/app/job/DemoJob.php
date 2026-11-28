<?php
declare(strict_types=1);

namespace app\job;

use think\queue\Job;

/**
 * think-queue 示例任务
 */
class DemoJob
{
    public function fire(Job $job, $data): void
    {
        // TODO: 业务处理
        $job->delete();
    }
}
