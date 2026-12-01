<?php
declare(strict_types=1);

use app\modules\system\middleware\AuthMiddleware;
use app\infrastructure\logging\OperLogMiddleware;
use app\modules\system\middleware\PermissionMiddleware as Perm;
use app\modules\monitor\controller\CacheController;
use app\modules\monitor\controller\DruidController;
use app\modules\monitor\controller\JobController;
use app\modules\monitor\controller\JobLogController;
use app\modules\monitor\controller\LogininforController;
use app\modules\monitor\controller\OnlineController;
use app\modules\monitor\controller\OperlogController;
use app\modules\monitor\controller\ServerController;
use think\facade\Route;

Route::group(function () {
    // 操作日志
    Route::get('monitor/operlog/list', OperlogController::class . '@list')->middleware(Perm::class, 'monitor:operlog:list');
    Route::post('monitor/operlog/export', OperlogController::class . '@export')->middleware(Perm::class, 'monitor:operlog:export');
    Route::delete('monitor/operlog/clean', OperlogController::class . '@clean')->middleware(Perm::class, 'monitor:operlog:remove');
    Route::delete('monitor/operlog/:operIds', OperlogController::class . '@remove')->middleware(Perm::class, 'monitor:operlog:remove');

    // 登录日志（具体路径须在 :infoIds 之前）
    Route::get('monitor/logininfor/list', LogininforController::class . '@list')->middleware(Perm::class, 'monitor:logininfor:list');
    Route::get('monitor/logininfor/unlock/:userName', LogininforController::class . '@unlock')->middleware(Perm::class, 'monitor:logininfor:unlock');
    Route::post('monitor/logininfor/export', LogininforController::class . '@export')->middleware(Perm::class, 'monitor:logininfor:export');
    Route::delete('monitor/logininfor/clean', LogininforController::class . '@clean')->middleware(Perm::class, 'monitor:logininfor:remove');
    Route::delete('monitor/logininfor/:infoIds', LogininforController::class . '@remove')->middleware(Perm::class, 'monitor:logininfor:remove');

    // 在线用户
    Route::get('monitor/online/list', OnlineController::class . '@list')->middleware(Perm::class, 'monitor:online:list');
    Route::delete('monitor/online/:tokenId', OnlineController::class . '@forceLogout')->middleware(Perm::class, 'monitor:online:forceLogout');

    // 定时任务
    Route::get('monitor/job/list', JobController::class . '@list')->middleware(Perm::class, 'monitor:job:list');
    Route::post('monitor/job/export', JobController::class . '@export')->middleware(Perm::class, 'monitor:job:export');
    Route::put('monitor/job/changeStatus', JobController::class . '@changeStatus')->middleware(Perm::class, 'monitor:job:changeStatus');
    Route::put('monitor/job/run', JobController::class . '@run')->middleware(Perm::class, 'monitor:job:changeStatus');
    Route::post('monitor/job', JobController::class . '@add')->middleware(Perm::class, 'monitor:job:add');
    Route::put('monitor/job', JobController::class . '@edit')->middleware(Perm::class, 'monitor:job:edit');
    Route::delete('monitor/job/:jobIds', JobController::class . '@remove')->middleware(Perm::class, 'monitor:job:remove');
    Route::get('monitor/job/:jobId', JobController::class . '@getInfo')->middleware(Perm::class, 'monitor:job:query');

    Route::get('monitor/jobLog/list', JobLogController::class . '@list')->middleware(Perm::class, 'monitor:job:list');
    Route::post('monitor/jobLog/export', JobLogController::class . '@export')->middleware(Perm::class, 'monitor:job:export');
    Route::delete('monitor/jobLog/clean', JobLogController::class . '@clean')->middleware(Perm::class, 'monitor:job:remove');
    Route::delete('monitor/jobLog/:jobLogIds', JobLogController::class . '@remove')->middleware(Perm::class, 'monitor:job:remove');
    Route::get('monitor/jobLog/:jobLogId', JobLogController::class . '@getInfo')->middleware(Perm::class, 'monitor:job:query');

    // 缓存监控
    Route::get('monitor/cache/getNames', CacheController::class . '@getNames')->completeMatch(true)->middleware(Perm::class, 'monitor:cache:list');
    Route::get('monitor/cache/getKeys/:cacheName', CacheController::class . '@getKeys')->completeMatch(true)->pattern(['cacheName' => '[\w\-:]+'])->middleware(Perm::class, 'monitor:cache:list');
    Route::get('monitor/cache/getValue/:cacheName/:cacheKey', CacheController::class . '@getValue')->completeMatch(true)->pattern(['cacheName' => '[\w\-:]+', 'cacheKey' => '.+'])->middleware(Perm::class, 'monitor:cache:list');
    Route::delete('monitor/cache/clearCacheAll', CacheController::class . '@clearCacheAll')->completeMatch(true)->middleware(Perm::class, 'monitor:cache:clear');
    Route::delete('monitor/cache/clearCacheName/:cacheName', CacheController::class . '@clearCacheName')->completeMatch(true)->pattern(['cacheName' => '[\w\-:]+'])->middleware(Perm::class, 'monitor:cache:clear');
    Route::delete('monitor/cache/clearCacheKey/:cacheKey', CacheController::class . '@clearCacheKey')->completeMatch(true)->pattern(['cacheKey' => '.+'])->middleware(Perm::class, 'monitor:cache:clear');
    Route::get('monitor/cache', CacheController::class . '@getInfo')->completeMatch(true)->middleware(Perm::class, 'monitor:cache:list');

    // 服务监控 / 数据监控
    Route::get('monitor/server', ServerController::class . '@getInfo')->middleware(Perm::class, 'monitor:server:list');
    Route::get('monitor/druid/tables', DruidController::class . '@tables')->middleware(Perm::class, 'monitor:druid:list');
    Route::get('monitor/druid', DruidController::class . '@getInfo')->middleware(Perm::class, 'monitor:druid:list');
})->middleware([AuthMiddleware::class, OperLogMiddleware::class]);
