<?php
declare(strict_types=1);

namespace app\command;

use app\core\exception\BusinessException;
use app\infrastructure\database\SchemaUpgradeService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

/** 数据库增量升级统一入口，不执行破坏性的全量 SQL。 */
class DbUpgradeCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('db:upgrade')->setDescription('按版本升级数据库结构与小程序菜单（可重复执行）');
    }

    protected function execute(Input $input, Output $output): int
    {
        try {
            $versions = $this->app->make(SchemaUpgradeService::class)->upgrade();
            $output->writeln($versions === [] ? '数据库已是最新版本。' : '升级完成：' . implode('、', $versions));
            return 0;
        } catch (\Throwable $exception) {
            app()->make(\think\exception\Handle::class)->report($exception);
            $output->writeln($exception instanceof BusinessException
                ? $exception->getMessage()
                : '数据库升级失败，请检查日志、连接及数据库权限；修复后可重新执行。');
            return 1;
        }
    }
}
