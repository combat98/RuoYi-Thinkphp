<?php
declare(strict_types=1);

use app\modules\system\middleware\AuthMiddleware;
use app\infrastructure\logging\OperLogMiddleware;
use app\modules\auth\controller\AuthController;
use think\facade\Route;

// 公开认证接口
Route::get('captchaImage', AuthController::class . '@captchaImage');
Route::post('login', AuthController::class . '@login');
Route::post('register', AuthController::class . '@register');
Route::post('refresh', AuthController::class . '@refresh');

// 登录后通用认证接口
Route::group(function () {
    Route::post('logout', AuthController::class . '@logout');
    Route::get('getInfo', AuthController::class . '@getInfo');
    Route::get('getRouters', AuthController::class . '@getRouters');
    Route::get('getModules', AuthController::class . '@getModules');
    Route::post('unlockscreen', AuthController::class . '@unlockScreen');
})->middleware([AuthMiddleware::class, OperLogMiddleware::class]);
