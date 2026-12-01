<?php
declare(strict_types=1);

namespace app\command;

use app\modules\monitor\model\SysJob;
use app\modules\monitor\service\JobService;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\Output;

/**
 * 异步执行单个定时任务：php think job:run {jobId}
 */
class JobRunCommand extends Command
{
    protected function configure()
    {
        $this->setName('job:run')
            ->addArgument('jobId', Argument::REQUIRED, '任务 ID')
            ->setDescription('执行单个定时任务（供调度器异步派发）');
    }

    protected function execute(Input $input, Output $output)
    {
        $jobId = (int) $input->getArgument('jobId');
        $job = SysJob::find($jobId);
        if (!$job || (string) $job->status !== '0') {
            $output->writeln('<error>job not found or paused</error>');
            return 1;
        }
        try {
            $this->app->make(JobService::class)->runDispatched($job);
            $output->writeln('<info>ok</info>');
            return 0;
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }
    }
}
