<?php
// +----------------------------------------------------------------------
// | 控制台配置
// +----------------------------------------------------------------------
return [
    // 指令定义
    'commands' => [
        \app\command\DbUpgradeCommand::class,
        \app\command\GenerateCommand::class,
        \app\command\MpInstallCommand::class,
        \app\command\JobScheduleCommand::class,
        \app\command\JobRunCommand::class,
        \app\command\RuntimeCleanCommand::class,
    ],
];
