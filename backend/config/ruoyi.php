<?php

return [
    // JWT
    'jwt_secret'           => env('JWT_SECRET', 'ruoyi-thinkphp-change-me'),
    'jwt_expire'           => (int) env('JWT_EXPIRE', 30),          // access token 分钟
    'jwt_refresh_expire'   => (int) env('JWT_REFRESH_EXPIRE', 10080), // refresh token 分钟（7天）
    'token_prefix'         => env('TOKEN_PREFIX', 'login_tokens:'),
    'token_header'         => env('TOKEN_HEADER', 'Authorization'),

    // 验证码
    'captcha_enabled'      => filter_var(env('CAPTCHA_ENABLED', true), FILTER_VALIDATE_BOOLEAN),

    // 默认密码（非 local 环境禁止用默认密码登录）
    'user_password_default'=> env('USER_PASSWORD_DEFAULT', 'admin123'),
    'app_env'              => env('APP_ENV', 'local'),

    // IP 归属地
    'address_enabled'      => filter_var(env('ADDRESS_ENABLED', false), FILTER_VALIDATE_BOOLEAN),

    // 文件存储：local / minio / oss / cos
    'storage_driver'       => env('STORAGE_DRIVER', 'local'),

    // CORS 允许源（逗号分隔）；生产务必配置业务前端域名，勿留空后依赖反射
    'cors_origins'         => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('CORS_ORIGINS', 'http://localhost:5173,http://127.0.0.1:5173'))
    ))),

    // 代码生成
    'gen_package'          => env('GEN_PACKAGE', 'app\\modules'),
    'gen_table_prefix'     => env('GEN_TABLE_PREFIX', 'sys_'),
    'gen_author'           => env('GEN_AUTHOR', 'ruoyi'),
    'gen_allow_overwrite'  => filter_var(env('GEN_ALLOW_OVERWRITE', false), FILTER_VALIDATE_BOOLEAN),
];
