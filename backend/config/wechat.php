<?php

return [
    'mp_appid' => env('WECHAT_MP_APPID', ''),
    'mp_secret' => env('WECHAT_MP_SECRET', ''),
    // Mock 必须显式开启，且仅允许 local/testing 环境。
    'mp_mock' => filter_var(env('WECHAT_MP_MOCK', false), FILTER_VALIDATE_BOOLEAN),
    'mp_expire' => (int) env('WECHAT_MP_TOKEN_EXPIRE', 1440),
    'mp_login_limit' => (int) env('WECHAT_MP_LOGIN_LIMIT', 30),
];
