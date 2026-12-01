<?php
declare(strict_types=1);

namespace app\command;

use app\infrastructure\excel\ExcelExport;
use think\console\Command;
use think\console\Input;
use think\console\input\Option;
use think\console\Output;

/**
 * 清理 runtime 下导出/代码生成临时文件
 * php think runtime:clean [--hours=24]
 */
class RuntimeCleanCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('runtime:clean')
            ->addOption('hours', null, Option::VALUE_OPTIONAL, '保留最近多少小时内的文件', '24')
            ->setDescription('清理 runtime 导出 xlsx / 代码生成 zip 临时文件');
    }

    protected function execute(Input $input, Output $output): int
    {
        $hours = max(1, (int) $input->getOption('hours'));
        $maxAge = $hours * 3600;
        $dir = runtime_path();
        $xlsx = ExcelExport::cleanupStale($dir, 'export_*.xlsx', $maxAge);
        $zip = ExcelExport::cleanupStale($dir, 'gen_*.zip', $maxAge);
        $output->writeln("cleaned export={$xlsx}, gen={$zip}, hours={$hours}");
        return 0;
    }
}
