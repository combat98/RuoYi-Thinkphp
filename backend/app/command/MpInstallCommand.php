<?php
declare(strict_types=1);

namespace app\command;

use app\core\exception\BusinessException;
use app\infrastructure\database\SchemaUpgradeService;
use think\console\Command;
use think\console\Input;
use think\console\Output;

class MpInstallCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('mp:install')->setDescription('初始化小程序用户表和后台菜单（可重复执行）');
    }

    protected function execute(Input $input, Output $output): int
    {
        try {
            $this->app->make(SchemaUpgradeService::class)->upgrade(true);
            $output->writeln('小程序用户表和后台菜单已就绪；重新登录后台可加载新菜单。');
            return 0;
        } catch (\Throwable $exception) {
            app()->make(\think\exception\Handle::class)->report($exception);
            $output->writeln($exception instanceof BusinessException
                ? $exception->getMessage()
                : '初始化失败，请检查日志、数据库连接和建表/菜单写入权限。');
            return 1;
        }
    }
}
