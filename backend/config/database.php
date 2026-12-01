<?php

$sharedConnection = [
    'hostname'        => env('DB_HOST', '127.0.0.1'),
    'database'        => env('DB_NAME', ''),
    'password'        => env('DB_PASS', ''),
    'params'          => [],
    'prefix'          => env('DB_PREFIX', ''),
    'deploy'          => 0,
    'rw_separate'     => false,
    'master_num'      => 1,
    'slave_no'        => '',
    'fields_strict'   => true,
    'break_reconnect' => false,
    'trigger_sql'     => env('APP_DEBUG', true),
    'fields_cache'    => true,
];

return [
    // DB_DRIVER 保留显式选择连接的用法，未设置时统一由 DB_TYPE 切换。
    'default'         => env('DB_DRIVER', env('DB_TYPE', 'mysql')),

    // 自定义时间查询规则
    'time_query_rule' => [],

    // 自动写入时间戳字段
    // true为自动识别类型 false关闭
    // 字符串则明确指定时间字段类型 支持 int timestamp datetime date
    'auto_timestamp'  => true,

    // 时间字段取出后的默认时间格式
    'datetime_format' => 'Y-m-d H:i:s',

    // 时间字段配置 配置格式：create_time,update_time
    'datetime_field'  => '',

    // 数据库连接配置信息
    'connections'     => [
        'mysql' => [
            'type'     => 'mysql',
            'username' => env('DB_USER', 'root'),
            'hostport' => env('DB_PORT', '3306'),
            'charset'  => env('DB_CHARSET', 'utf8mb4'),
        ] + $sharedConnection,
        'pgsql' => [
            'type'     => \app\infrastructure\database\PostgresConnection::class,
            'username' => env('DB_USER', 'postgres'),
            'hostport' => env('DB_PORT', '5432'),
            'charset'  => env('DB_CHARSET', 'utf8'),
        ] + $sharedConnection,
    ],
];
