<?php
declare(strict_types=1);

namespace app\job;

use app\infrastructure\excel\ExcelExport;
use think\queue\Job;

/**
 * 异步导出任务
 */
class ExportJob
{
    public function fire(Job $job, $data): void
    {
        if (is_array($data) && isset($data['headers'], $data['rows']) && is_array($data['headers']) && is_array($data['rows'])) {
            ExcelExport::cleanupStale(runtime_path(), 'export_*.xlsx', 86400);
        }
        $job->delete();
    }
}
