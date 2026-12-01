<?php
declare(strict_types=1);

namespace app\command;

use app\modules\generator\service\GenService;
use think\console\Command;
use think\console\Input;
use think\console\input\Argument;
use think\console\input\Option;
use think\console\Output;

/**
 * 命令行代码生成：php think gen:code {tableName} [--write]
 */
class GenerateCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('gen:code')
            ->addArgument('tableName', Argument::REQUIRED, '数据表名称')
            ->addOption('write', null, Option::VALUE_NONE, '是否落盘写入 runtime/generated')
            ->setDescription('生成指定数据表的模块化 CRUD 代码');
    }

    protected function execute(Input $input, Output $output): int
    {
        $tableName = (string) $input->getArgument('tableName');
        $writeDisk = (bool) $input->getOption('write');
        try {
            $files = $this->app->make(GenService::class)->genCode($tableName, $writeDisk);
            $output->writeln(sprintf('<info> generated %d templates for %s</info>', count($files), $tableName));
            return 0;
        } catch (\Throwable $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }
    }
}
