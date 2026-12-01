<?php
declare(strict_types=1);

use app\modules\system\middleware\AuthMiddleware;
use app\infrastructure\logging\OperLogMiddleware;
use app\modules\system\middleware\PermissionMiddleware as Perm;
use app\modules\system\controller\CommonController;
use app\modules\system\controller\ConfigController;
use app\modules\system\controller\DeptController;
use app\modules\system\controller\DictController;
use app\modules\system\controller\MenuController;
use app\modules\system\controller\ModuleController;
use app\modules\system\controller\NoticeController;
use app\modules\system\controller\PostController;
use app\modules\system\controller\RoleController;
use app\modules\system\controller\UserController;
use think\facade\Route;

Route::group(function () {

    // 通用上传（富文本等）
    Route::post('common/upload', CommonController::class . '@upload');

    // 个人中心（更具体路径须写在 system/user/profile 之前）
    Route::put('system/user/profile/updatePwd', UserController::class . '@updatePwd');
    Route::post('system/user/profile/avatar', UserController::class . '@avatar');
    Route::get('system/user/profile', UserController::class . '@profile');
    Route::put('system/user/profile', UserController::class . '@updateProfile');

    // 字典/参数常用查询
    Route::get('system/dict/data/type/:dictType', DictController::class . '@dataByType');
    Route::get('system/config/configKey/:configKey', ConfigController::class . '@getByKey');

    // 用户
    Route::get('system/user/list', UserController::class . '@list')->middleware(Perm::class, 'system:user:list');
    Route::get('system/user/deptTree', UserController::class . '@deptTree')->middleware(Perm::class, 'system:user:list');
    Route::post('system/user/export', UserController::class . '@export')->middleware(Perm::class, 'system:user:export');
    Route::post('system/user/importTemplate', UserController::class . '@importTemplate')->middleware(Perm::class, 'system:user:import');
    Route::post('system/user/importData', UserController::class . '@importData')->middleware(Perm::class, 'system:user:import');
    Route::put('system/user/changeStatus', UserController::class . '@changeStatus')->middleware(Perm::class, 'system:user:edit');
    Route::put('system/user/resetPwd', UserController::class . '@resetPwd')->middleware(Perm::class, 'system:user:resetPwd');
    Route::get('system/user/authRole/:userId', UserController::class . '@authRole')->middleware(Perm::class, 'system:user:query');
    Route::put('system/user/authRole', UserController::class . '@updateAuthRole')->middleware(Perm::class, 'system:user:edit');
    Route::post('system/user', UserController::class . '@add')->middleware(Perm::class, 'system:user:add');
    Route::put('system/user', UserController::class . '@edit')->middleware(Perm::class, 'system:user:edit');
    Route::delete('system/user/:userIds', UserController::class . '@remove')->middleware(Perm::class, 'system:user:remove');
    Route::get('system/user/[:userId]', UserController::class . '@getInfo')->middleware(Perm::class, 'system:user:query');

    // 角色
    Route::get('system/role/list', RoleController::class . '@list')->middleware(Perm::class, 'system:role:list');
    Route::get('system/role/authUser/allocatedList', RoleController::class . '@allocatedList')->middleware(Perm::class, 'system:role:list');
    Route::get('system/role/authUser/unallocatedList', RoleController::class . '@unallocatedList')->middleware(Perm::class, 'system:role:list');
    Route::get('system/role/deptTree/:roleId', RoleController::class . '@deptTree')->middleware(Perm::class, 'system:role:query');
    Route::post('system/role/export', RoleController::class . '@export')->middleware(Perm::class, 'system:role:export');
    Route::put('system/role/dataScope', RoleController::class . '@dataScope')->middleware(Perm::class, 'system:role:edit');
    Route::put('system/role/changeStatus', RoleController::class . '@changeStatus')->middleware(Perm::class, 'system:role:edit');
    Route::put('system/role/authUser/cancel', RoleController::class . '@cancelAuthUser')->middleware(Perm::class, 'system:role:edit');
    Route::put('system/role/authUser/cancelAll', RoleController::class . '@cancelAuthUserAll')->middleware(Perm::class, 'system:role:edit');
    Route::put('system/role/authUser/selectAll', RoleController::class . '@selectAuthUserAll')->middleware(Perm::class, 'system:role:edit');
    Route::post('system/role', RoleController::class . '@add')->middleware(Perm::class, 'system:role:add');
    Route::put('system/role', RoleController::class . '@edit')->middleware(Perm::class, 'system:role:edit');
    Route::delete('system/role/:roleIds', RoleController::class . '@remove')->middleware(Perm::class, 'system:role:remove');
    Route::get('system/role/:roleId', RoleController::class . '@getInfo')->middleware(Perm::class, 'system:role:query');

    // 菜单
    Route::get('system/menu/list', MenuController::class . '@list')->middleware(Perm::class, 'system:menu:list');
    Route::get('system/menu/treeselect', MenuController::class . '@treeselect')->middleware(Perm::class, 'system:menu:list');
    Route::get('system/menu/roleMenuTreeselect/:roleId', MenuController::class . '@roleMenuTreeselect')->middleware(Perm::class, 'system:menu:list');
    Route::put('system/menu/updateSort', MenuController::class . '@updateSort')->middleware(Perm::class, 'system:menu:edit');
    Route::post('system/menu', MenuController::class . '@add')->middleware(Perm::class, 'system:menu:add');
    Route::put('system/menu', MenuController::class . '@edit')->middleware(Perm::class, 'system:menu:edit');
    Route::delete('system/menu/:menuId', MenuController::class . '@remove')->middleware(Perm::class, 'system:menu:remove');
    Route::get('system/menu/:menuId', MenuController::class . '@getInfo')->middleware(Perm::class, 'system:menu:query');

    // 部门
    Route::get('system/dept/list', DeptController::class . '@list')->middleware(Perm::class, 'system:dept:list');
    Route::get('system/dept/list/exclude/:deptId', DeptController::class . '@exclude')->middleware(Perm::class, 'system:dept:list');
    Route::put('system/dept/updateSort', DeptController::class . '@updateSort')->middleware(Perm::class, 'system:dept:edit');
    Route::post('system/dept', DeptController::class . '@add')->middleware(Perm::class, 'system:dept:add');
    Route::put('system/dept', DeptController::class . '@edit')->middleware(Perm::class, 'system:dept:edit');
    Route::delete('system/dept/:deptId', DeptController::class . '@remove')->middleware(Perm::class, 'system:dept:remove');
    Route::get('system/dept/:deptId', DeptController::class . '@getInfo')->middleware(Perm::class, 'system:dept:query');

    // 业务模块
    Route::get('system/module/list', ModuleController::class . '@list')->middleware(Perm::class, 'system:module:list');
    Route::put('system/module/changeStatus', ModuleController::class . '@changeStatus')->middleware(Perm::class, 'system:module:edit');
    Route::post('system/module', ModuleController::class . '@add')->middleware(Perm::class, 'system:module:add');
    Route::put('system/module', ModuleController::class . '@edit')->middleware(Perm::class, 'system:module:edit');
    Route::delete('system/module/:moduleIds', ModuleController::class . '@remove')->middleware(Perm::class, 'system:module:remove');
    Route::get('system/module/:moduleId', ModuleController::class . '@getInfo')->middleware(Perm::class, 'system:module:query');

    // 岗位
    Route::get('system/post/list', PostController::class . '@list')->middleware(Perm::class, 'system:post:list');
    Route::get('system/post/optionselect', PostController::class . '@optionselect');
    Route::post('system/post/export', PostController::class . '@export')->middleware(Perm::class, 'system:post:export');
    Route::post('system/post', PostController::class . '@add')->middleware(Perm::class, 'system:post:add');
    Route::put('system/post', PostController::class . '@edit')->middleware(Perm::class, 'system:post:edit');
    Route::delete('system/post/:postIds', PostController::class . '@remove')->middleware(Perm::class, 'system:post:remove');
    Route::get('system/post/:postId', PostController::class . '@getInfo')->middleware(Perm::class, 'system:post:query');

    // 字典类型
    Route::get('system/dict/type/list', DictController::class . '@typeList')->middleware(Perm::class, 'system:dict:list');
    Route::get('system/dict/type/optionselect', DictController::class . '@typeOptionselect');
    Route::post('system/dict/type/export', DictController::class . '@typeExport')->middleware(Perm::class, 'system:dict:export');
    Route::delete('system/dict/type/refreshCache', DictController::class . '@typeRefreshCache')->middleware(Perm::class, 'system:dict:remove');
    Route::post('system/dict/type', DictController::class . '@typeAdd')->middleware(Perm::class, 'system:dict:add');
    Route::put('system/dict/type', DictController::class . '@typeEdit')->middleware(Perm::class, 'system:dict:edit');
    Route::delete('system/dict/type/:dictIds', DictController::class . '@typeRemove')->middleware(Perm::class, 'system:dict:remove');
    Route::get('system/dict/type/:dictId', DictController::class . '@typeInfo')->middleware(Perm::class, 'system:dict:query');

    // 字典数据
    Route::get('system/dict/data/list', DictController::class . '@dataList')->middleware(Perm::class, 'system:dict:list');
    Route::post('system/dict/data/export', DictController::class . '@dataExport')->middleware(Perm::class, 'system:dict:export');
    Route::post('system/dict/data', DictController::class . '@dataAdd')->middleware(Perm::class, 'system:dict:add');
    Route::put('system/dict/data', DictController::class . '@dataEdit')->middleware(Perm::class, 'system:dict:edit');
    Route::delete('system/dict/data/:dictCodes', DictController::class . '@dataRemove')->middleware(Perm::class, 'system:dict:remove');
    Route::get('system/dict/data/:dictCode', DictController::class . '@dataInfo')->middleware(Perm::class, 'system:dict:query');

    // 参数配置
    Route::get('system/config/list', ConfigController::class . '@list')->middleware(Perm::class, 'system:config:list');
    Route::post('system/config/export', ConfigController::class . '@export')->middleware(Perm::class, 'system:config:export');
    Route::delete('system/config/refreshCache', ConfigController::class . '@refreshCache')->middleware(Perm::class, 'system:config:remove');
    Route::post('system/config', ConfigController::class . '@add')->middleware(Perm::class, 'system:config:add');
    Route::put('system/config', ConfigController::class . '@edit')->middleware(Perm::class, 'system:config:edit');
    Route::delete('system/config/:configIds', ConfigController::class . '@remove')->middleware(Perm::class, 'system:config:remove');
    Route::get('system/config/:configId', ConfigController::class . '@getInfo')->middleware(Perm::class, 'system:config:query');

    // 通知公告（具体路径须在 :noticeId 之前；详情对登录用户开放）
    Route::get('system/notice/listTop', NoticeController::class . '@listTop');
    Route::post('system/notice/markRead', NoticeController::class . '@markRead');
    Route::post('system/notice/markReadAll', NoticeController::class . '@markReadAll');
    Route::get('system/notice/list', NoticeController::class . '@list')->middleware(Perm::class, 'system:notice:list');
    Route::get('system/notice/readUsers/list', NoticeController::class . '@readUsers')->middleware(Perm::class, 'system:notice:list');
    Route::post('system/notice', NoticeController::class . '@add')->middleware(Perm::class, 'system:notice:add');
    Route::put('system/notice', NoticeController::class . '@edit')->middleware(Perm::class, 'system:notice:edit');
    Route::delete('system/notice/:noticeIds', NoticeController::class . '@remove')->middleware(Perm::class, 'system:notice:remove');
    Route::get('system/notice/:noticeId', NoticeController::class . '@getInfo');
})->middleware([AuthMiddleware::class, OperLogMiddleware::class]);
