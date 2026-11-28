<?php

$driver = strtolower(trim((string) env('CACHE_DRIVER', 'file')));
if (!in_array($driver, ['redis', 'file'], true)) {
    $driver = 'file';
}

return [
    // 通过 .env CACHE_DRIVER=redis 或 file 切换；改后需重启 PHP 进程，会话不会跨驱动迁移
    'default' => $driver,
    'stores'  => [
        'file' => [
            'type'       => 'File',
            'path'       => runtime_path() . 'cache',
            'prefix'     => '',
            'expire'     => 0,
            'tag_prefix' => 'tag:',
            'serialize'  => [],
        ],
        'redis' => [
            'type'       => 'redis',
            'host'       => env('REDIS_HOST', '127.0.0.1'),
            'port'       => (int) env('REDIS_PORT', 6379),
            'password'   => env('REDIS_PASSWORD', ''),
            'select'     => (int) env('REDIS_SELECT', 0),
            'timeout'    => 2,
            'expire'     => 0,
            'persistent' => false,
            'prefix'     => env('CACHE_PREFIX', ''),
            'tag_prefix' => 'tag:',
            'serialize'  => [],
        ],
    ],
];
