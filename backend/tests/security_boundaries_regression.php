<?php
declare(strict_types=1);

// SQLite 内存库和临时文件缓存；不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\PermissionService;
use app\core\exception\BusinessException;
use app\modules\system\controller\ConfigController;
use app\modules\system\controller\MenuController;
use app\modules\system\controller\RoleController;
use app\modules\system\model\SysUser;
use app\modules\system\service\RoleService;
use app\modules\system\service\UserService;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

function rejected(callable $action, string $message): void
{
    try {
        $action();
    } catch (BusinessException $e) {
        check(str_contains($e->getMessage(), $message), $message);
        return;
    }
    throw new LogicException('Expected rejection: ' . $message);
}

function fixtureRequest(think\App $app, SysUser $actor, string $method = 'PUT', array $data = []): void
{
    $request = (new think\Request())->withHeader(['content-type' => 'application/json']);
    $request->setMethod($method);
    $request->withInput(json_encode($data, JSON_THROW_ON_ERROR));
    $request->authUser = $actor;
    $app->instance('request', $request);
}

function body(think\Response $response): array
{
    return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-security-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'security', 'connections' => ['security' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'security', 'stores' => ['security' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY AUTOINCREMENT, user_name TEXT, nick_name TEXT, dept_id INTEGER, email TEXT, phonenumber TEXT, sex TEXT, password TEXT, status TEXT DEFAULT "0", del_flag TEXT DEFAULT "0", remark TEXT, pwd_update_date TEXT, update_by TEXT, create_by TEXT, update_time TEXT, create_time TEXT)');
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY AUTOINCREMENT, role_key TEXT, role_name TEXT, data_scope TEXT, status TEXT, del_flag TEXT, role_sort INTEGER, menu_check_strictly INTEGER, dept_check_strictly INTEGER, remark TEXT, update_by TEXT, create_by TEXT, update_time TEXT, create_time TEXT)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_user_post (user_id INTEGER, post_id INTEGER)');
    Db::execute('CREATE TABLE sys_post (post_id INTEGER PRIMARY KEY, status TEXT)');
    Db::execute('CREATE TABLE sys_role_menu (role_id INTEGER, menu_id INTEGER)');
    Db::execute('CREATE TABLE sys_role_dept (role_id INTEGER, dept_id INTEGER)');
    Db::execute('CREATE TABLE sys_menu (menu_id INTEGER PRIMARY KEY, perms TEXT, status TEXT)');
    Db::execute('CREATE TABLE sys_dept (dept_id INTEGER PRIMARY KEY, dept_name TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_config (config_id INTEGER PRIMARY KEY, config_key TEXT, config_value TEXT)');
    Db::name('sys_role')->insertAll([
        ['role_id' => 1, 'role_key' => 'admin', 'role_name' => 'admin', 'data_scope' => '1', 'status' => '0', 'del_flag' => '0', 'role_sort' => 1],
        ['role_id' => 2, 'role_key' => 'limited', 'role_name' => 'limited', 'data_scope' => '1', 'status' => '0', 'del_flag' => '0', 'role_sort' => 2],
        ['role_id' => 4, 'role_key' => 'reader', 'role_name' => 'reader', 'data_scope' => '5', 'status' => '0', 'del_flag' => '0', 'role_sort' => 4],
        ['role_id' => 8, 'role_key' => 'config', 'role_name' => 'config', 'data_scope' => '5', 'status' => '0', 'del_flag' => '0', 'role_sort' => 8],
        ['role_id' => 10, 'role_key' => 'privileged', 'role_name' => 'privileged', 'data_scope' => '1', 'status' => '0', 'del_flag' => '0', 'role_sort' => 10],
    ]);
    foreach ([1 => 'admin', 2 => 'limited', 3 => 'admin-holder', 4 => 'reader', 6 => 'target', 8 => 'config-reader'] as $id => $name) {
        Db::name('sys_user')->insert(['user_id' => $id, 'user_name' => $name, 'nick_name' => $name, 'dept_id' => 10]);
    }
    Db::name('sys_user_role')->insertAll([
        ['user_id' => 2, 'role_id' => 2], ['user_id' => 3, 'role_id' => 1],
        ['user_id' => 4, 'role_id' => 4], ['user_id' => 6, 'role_id' => 4], ['user_id' => 8, 'role_id' => 8],
    ]);
    Db::name('sys_menu')->insertAll([
        ['menu_id' => 1, 'perms' => 'system:user:add,system:user:edit,system:user:remove,system:role:edit,system:menu:edit', 'status' => '0'],
        ['menu_id' => 2, 'perms' => 'system:user:resetPwd', 'status' => '0'],
        ['menu_id' => 3, 'perms' => 'system:user:list', 'status' => '0'],
        ['menu_id' => 4, 'perms' => 'system:config:query', 'status' => '0'],
    ]);
    Db::name('sys_role_menu')->insertAll([
        ['role_id' => 2, 'menu_id' => 1], ['role_id' => 10, 'menu_id' => 2],
        ['role_id' => 4, 'menu_id' => 3], ['role_id' => 8, 'menu_id' => 4],
    ]);
    Db::name('sys_dept')->insert(['dept_id' => 10, 'dept_name' => 'fixture', 'status' => '0', 'del_flag' => '0']);
    Db::name('sys_config')->insertAll([
        ['config_id' => 1, 'config_key' => 'internal.secret', 'config_value' => 'fixture-secret'],
        ['config_id' => 2, 'config_key' => 'sys.user.initPassword', 'config_value' => '123456'],
        ['config_id' => 3, 'config_key' => 'sys.account.chrtype', 'config_value' => '0'],
        ['config_id' => 4, 'config_key' => 'sys.index.skinName', 'config_value' => 'skin-blue'],
    ]);
    $admin = SysUser::find(1);
    $operator = SysUser::find(2);
    $users = new UserService();
    $roles = new RoleService();
    $perms = new PermissionService();

    // 两个成员列表都应沿用角色数据范围，迁到 Service 后仍只返回本人。
    $reader = SysUser::find(4);
    [$allocated, $allocatedTotal] = $roles->listRoleUsers(4, true, 'reader', 1, 10, $reader);
    [$unallocated, $unallocatedTotal] = $roles->listRoleUsers(2, false, 'reader', 1, 10, $reader);
    check($allocatedTotal === 1 && (int) $allocated[0]['user_id'] === 4, '已分配角色用户列表遵守本人数据范围');
    check($unallocatedTotal === 1 && (int) $unallocated[0]['user_id'] === 4, '未分配角色用户列表遵守本人数据范围');

    rejected(fn () => $users->updateAuthRole(2, [2, 10], $operator), '不允许修改自己的角色');
    rejected(fn () => $users->updateAuthRole(2, [], $operator), '不允许修改自己的角色');
    rejected(fn () => $users->update(['user_id' => 2, 'role_ids' => [10]], 'limited', $operator), '不允许修改自己的角色');
    rejected(fn () => $users->updateAuthRole(6, [10], $operator), '只能分配自己持有的正常角色');
    rejected(fn () => $users->create(['user_name' => 'elevated', 'dept_id' => 10, 'role_ids' => [10]], 'limited', $operator), '只能分配自己持有的正常角色');
    check(Db::name('sys_user')->where('user_name', 'elevated')->count() === 0, '拒绝高权限角色时不创建账号');
    check(!$perms->hasPerms(SysUser::find(2), 'system:user:resetPwd'), '自分配失败后没有获得高权限');
    $users->update(['user_id' => 2, 'nick_name' => 'changed'], 'limited', $operator);
    check(Db::name('sys_user')->where('user_id', 2)->value('nick_name') === 'changed', '不含角色变更的个人资料编辑仍可使用');
    $choices = $users->authRole(6, $operator)['roles'];
    check(array_column($choices, 'role_id') === [2], '普通管理员角色选项仅包含自身正常角色');
    $users->updateAuthRole(6, [2], $operator);
    check(Db::name('sys_user_role')->where(['user_id' => 6, 'role_id' => 2])->count() === 1, '普通管理员可给其他用户分配自身角色');

    rejected(fn () => $roles->create(['role_key' => 'new'], 'limited', $operator), '仅超级管理员');
    rejected(fn () => $roles->update(['role_id' => 2, 'menu_ids' => [1, 2]], 'limited', $operator), '仅超级管理员');
    rejected(fn () => $roles->dataScope(['role_id' => 2, 'data_scope' => '1'], $operator), '仅超级管理员');
    rejected(fn () => $roles->changeStatus(10, '1', $operator), '仅超级管理员');
    rejected(fn () => $roles->remove([10], $operator), '仅超级管理员');
    rejected(fn () => $roles->selectAuthUserAll(10, [2], $operator), '仅超级管理员');
    rejected(fn () => $roles->cancelAuthUser(2, 6, $operator), '仅超级管理员');
    rejected(fn () => $roles->cancelAuthUserAll(2, [6], $operator), '仅超级管理员');
    check(!$perms->hasPerms(SysUser::find(2), 'system:user:resetPwd'), '角色编辑失败后不能扩大自身权限');
    check(Db::name('sys_role')->where('role_id', 10)->value('status') === '0', '普通管理员不能停用高权限角色');

    fixtureRequest($app, $operator);
    rejected(fn () => $app->make(RoleController::class, [], true)->edit(), '仅超级管理员');
    foreach (['add', 'edit', 'remove', 'updateSort'] as $action) {
        rejected(fn () => $app->make(MenuController::class, [], true)->$action(2), '仅超级管理员');
    }
    check(Db::name('sys_menu')->where('menu_id', 2)->value('perms') === 'system:user:resetPwd', '菜单保护保留原权限');

    rejected(fn () => $users->changeStatus(3, '1', $operator), '不允许操作超级管理员用户');
    rejected(fn () => $users->remove([6, 3], $operator), '不允许操作超级管理员用户');
    rejected(fn () => $users->updateAuthRole(3, [2], $operator), '不允许操作超级管理员用户');
    check(Db::name('sys_user')->where('user_id', 3)->value('status') === '0', '非 ID1 超管未被停用');
    check(Db::name('sys_user')->whereIn('user_id', [3, 6])->where('del_flag', '0')->count() === 2, '混合批量删除先校验，普通目标也不被部分删除');
    $users->changeStatus(6, '1', $operator);
    check(Db::name('sys_user')->where('user_id', 6)->value('status') === '1', '普通用户状态管理仍可使用');
    $users->changeStatus(3, '1', $admin);
    check(Db::name('sys_user')->where('user_id', 3)->value('status') === '1', '超管可以管理其他超管账号');
    $roles->update(['role_id' => 10, 'role_name' => 'renamed'], 'admin', $admin);
    check(Db::name('sys_role')->where('role_id', 10)->value('role_name') === 'renamed', '超管角色管理仍可使用');

    fixtureRequest($app, SysUser::find(4), 'GET');
    $config = $app->make(ConfigController::class, [], true);
    foreach (['internal.secret', 'sys.user.initPassword', 'unknown.key'] as $key) {
        $response = body($config->getByKey($key));
        check($response['code'] === 403 && !isset($response['data']), '普通查看账号不能读取配置 ' . $key);
    }
    check(body($config->getByKey('sys.account.chrtype'))['msg'] === '0', '安全密码规则配置兼容原响应');
    check(body($config->getByKey('sys.index.skinName'))['data'] === 'skin-blue', '主题配置仍可读取');
    fixtureRequest($app, $operator, 'GET');
    check(body($app->make(ConfigController::class, [], true)->getByKey('sys.user.initPassword'))['msg'] === '123456', '用户新增权限可读取初始密码');
    fixtureRequest($app, SysUser::find(8), 'GET');
    check(body($app->make(ConfigController::class, [], true)->getByKey('internal.secret'))['data'] === 'fixture-secret', '配置查询权限可读取自定义配置');
    fixtureRequest($app, $admin, 'GET');
    check(body($app->make(ConfigController::class, [], true)->getByKey('internal.secret'))['data'] === 'fixture-secret', '超管配置查询仍可使用');

    $name = '<img src=x onerror=alert(1)>';
    Db::name('sys_user')->insert(['user_id' => 7, 'user_name' => $name, 'nick_name' => 'fixture']);
    $sheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet->getActiveSheet()->fromArray([['用户名称', '用户昵称'], [$name, 'fixture']]);
    $workbook = $path . '/malicious.xlsx';
    (new PhpOffice\PhpSpreadsheet\Writer\Xlsx($sheet))->save($workbook);
    $message = $users->importData($workbook, false, $admin);
    $sheet->disconnectWorksheets();
    check(str_contains($message, $name) && str_contains($message, '已存在'), '导入异常保留原始文本供前端安全渲染');
    check(Db::name('sys_user')->where('user_name', $name)->count() === 1, '重复导入不写入重复用户');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
