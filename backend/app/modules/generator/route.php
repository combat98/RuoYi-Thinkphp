<?php
declare(strict_types=1);

use app\modules\system\middleware\AuthMiddleware;
use app\infrastructure\logging\OperLogMiddleware;
use app\modules\system\middleware\PermissionMiddleware as Perm;
use app\modules\generator\controller\GenController;
use app\modules\generator\controller\SwaggerController;
use think\facade\Route;

// 代码生成（需登录；具体路径必须在 :tableId 之前）
Route::group(function () {
    Route::get('tool/gen/list', GenController::class . '@list')->middleware(Perm::class, 'tool:gen:list');
    Route::get('tool/gen/db/list', GenController::class . '@dbList')->middleware(Perm::class, 'tool:gen:list');
    Route::post('tool/gen/importTable', GenController::class . '@importTable')->middleware(Perm::class, 'tool:gen:import');
    Route::post('tool/gen/createTable', GenController::class . '@createTable')->middleware(Perm::class, 'tool:gen:import');
    Route::put('tool/gen', GenController::class . '@edit')->middleware(Perm::class, 'tool:gen:edit');
    Route::get('tool/gen/synchDb/:tableName', GenController::class . '@synchDb')->middleware(Perm::class, 'tool:gen:edit');
    Route::get('tool/gen/preview/:tableId', GenController::class . '@preview')->middleware(Perm::class, 'tool:gen:preview');
    Route::get('tool/gen/genCode/:tableName', GenController::class . '@genCode')->middleware(Perm::class, 'tool:gen:code');
    Route::get('tool/gen/batchGenCode', GenController::class . '@batchGenCode')->middleware(Perm::class, 'tool:gen:code');
    Route::delete('tool/gen/:tableIds', GenController::class . '@remove')->middleware(Perm::class, 'tool:gen:remove');
    Route::get('tool/gen/:tableId', GenController::class . '@getInfo')->middleware(Perm::class, 'tool:gen:query');
})->middleware([AuthMiddleware::class, OperLogMiddleware::class]);

// OpenAPI / Swagger（需登录 + tool:swagger:list；iframe 用 Admin-Token Cookie）
Route::group(function () {
    Route::get('v3/api-docs/[:group]', SwaggerController::class . '@docs')->completeMatch(true);
    Route::get('swagger-ui/[:path]', SwaggerController::class . '@ui')->completeMatch(true);
    Route::get('swagger-ui', SwaggerController::class . '@ui')->completeMatch(true);
})->middleware(AuthMiddleware::class)
  ->middleware(Perm::class, 'tool:swagger:list');
