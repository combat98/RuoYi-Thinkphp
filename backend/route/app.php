<?php
declare(strict_types=1);

use think\facade\Route;

// 健康检查
Route::get('/', static function () {
    return \app\core\http\response\AjaxResult::success('RuoYi-ThinkPHP 服务运行正常');
});

// 各业务模块自行声明路由与中间件：
// - app/modules/*/route.php        模块主路由
// - app/modules/*/routes/*.php     代码生成等路由片段
$moduleRoot = app_path('modules');
if (is_dir($moduleRoot)) {
    $dirs = glob($moduleRoot . '/*', GLOB_ONLYDIR) ?: [];
    sort($dirs);
    foreach ($dirs as $dir) {
        $main = $dir . '/route.php';
        if (is_file($main)) {
            require $main;
        }
        $fragments = glob($dir . '/routes/*.php') ?: [];
        sort($fragments);
        foreach ($fragments as $fragment) {
            require $fragment;
        }
    }
}
