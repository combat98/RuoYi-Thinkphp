<?php
declare(strict_types=1);

use app\modules\system\middleware\PermissionMiddleware as Perm;
use app\modules\mp\controller\AuthController;
use app\modules\mp\controller\UserController;
use think\facade\Route;

Route::post('mp/login', AuthController::class . '@login')->middleware(\app\modules\mp\middleware\MpLoginThrottleMiddleware::class);
Route::group(function () {
    Route::get('mp/user/info', AuthController::class . '@info');
    Route::put('mp/user/profile', AuthController::class . '@updateProfile');
    Route::post('mp/user/avatar', AuthController::class . '@uploadAvatar');
    Route::post('mp/user/phone', AuthController::class . '@bindPhone');
    Route::post('mp/logout', AuthController::class . '@logout');
})->middleware(\app\modules\mp\middleware\MpAuthMiddleware::class);

// 后台管理使用 sys_user JWT；不能用小程序令牌访问。
Route::group(function () {
    Route::get('mp/user/list', UserController::class . '@list')->middleware(Perm::class, 'mp:user:list');
    Route::put('mp/user/changeStatus', UserController::class . '@changeStatus')->middleware(Perm::class, 'mp:user:edit');
    Route::put('mp/user', UserController::class . '@edit')->middleware(Perm::class, 'mp:user:edit');
    Route::delete('mp/user/:mpUserIds', UserController::class . '@remove')->pattern(['mpUserIds' => '\d+(,\d+)*'])->middleware(Perm::class, 'mp:user:remove');
    Route::get('mp/user/:mpUserId', UserController::class . '@getInfo')->pattern(['mpUserId' => '\d+'])->middleware(Perm::class, 'mp:user:query');
})->middleware([\app\modules\system\middleware\AuthMiddleware::class, \app\infrastructure\logging\OperLogMiddleware::class]);
