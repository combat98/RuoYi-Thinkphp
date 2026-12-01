<?php
declare(strict_types=1);

namespace app\command;

use app\modules\monitor\service\JobService;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;

/**
 * 定时任务调度进程：php think job:schedule
 */
class JobScheduleCommand extends Command
{
    protected function configure()
    {
        $this->setName('job:schedule')
            ->addOption('once', null, Option::VALUE_NONE, '只执行一轮扫描后退出')
            ->setDescription('运行若依定时任务调度器（每秒扫描）');
    }

    protected function execute(Input $input, Output $output)
    {
        $once = (bool) $input->getOption('once');
        $service = $this->app->make(JobService::class);
        $output->writeln('<info>Job scheduler started</info>');
        $lastSec = -1;
        while (true) {
            $now = new \DateTimeImmutable('now');
            $sec = (int) $now->format('s');
            if ($sec !== $lastSec) {
                $lastSec = $sec;
                try {
                    $n = $service->tickDueJobs($now);
                    if ($n > 0) {
                        $output->writeln(sprintf('[%s] fired %d job(s)', $now->format('H:i:s'), $n));
                    }
                } catch (\Throwable $e) {
                    $output->writeln('<error>' . $e->getMessage() . '</error>');
                }
            }
            if ($once) {
                break;
            }
            usleep(200000);
        }
        return 0;
    }
}
