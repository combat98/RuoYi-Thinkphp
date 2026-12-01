<?php
declare(strict_types=1);

// php tests/user_gen_regression.php：SQLite 内存库及临时文件，不访问业务数据库。
require __DIR__ . '/bootstrap.php';

use app\modules\generator\support\GenCodeBuilder;
use app\modules\system\middleware\AuthMiddleware;
use app\modules\generator\model\GenTable;
use app\modules\generator\model\GenTableColumn;
use app\modules\system\controller\UserController;
use app\modules\system\model\SysUser;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

function fixtureRequest(think\App $app, SysUser $user, string $method, array $data = []): think\Request
{
    $request = (new think\Request())->withHeader(['content-type' => 'application/json']);
    $request->setMethod($method);
    $request->withInput(json_encode($data, JSON_THROW_ON_ERROR));
    $request->authUser = $user;
    $app->instance('request', $request);
    return $request;
}

function routed(think\App $app, SysUser $user, string $method, string $path, array $data = []): array
{
    $request = fixtureRequest($app, $user, $method, $data);
    $request->setPathinfo($path);
    return body($app->route->dispatch($request));
}

function body(think\Response $response): array
{
    return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
// 路由回归使用已注入的用户，登录令牌校验由独立认证回归覆盖。
$app->instance(AuthMiddleware::class, new class extends AuthMiddleware {
    public function handle(think\Request $request, Closure $next): think\Response
    {
        return $next($request);
    }
});
$path = sys_get_temp_dir() . '/ruoyi-user-gen-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'review', 'connections' => ['review' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'review', 'stores' => ['review' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY, user_name TEXT, nick_name TEXT, dept_id INTEGER, email TEXT, phonenumber TEXT, sex TEXT, status TEXT, del_flag TEXT, remark TEXT, update_by TEXT, update_time TEXT, create_time TEXT)');
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY, role_key TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_user_post (user_id INTEGER, post_id INTEGER)');
    Db::name('sys_user')->insert(['user_id' => 1, 'user_name' => 'admin-fixture', 'status' => '0', 'del_flag' => '0']);
    Db::name('sys_user')->insert(['user_id' => 2, 'user_name' => 'fixture', 'nick_name' => 'Fixture',
        'dept_id' => 10, 'email' => 'fixture@example.test', 'phonenumber' => '13800000000',
        'sex' => '1', 'status' => '0', 'del_flag' => '0', 'remark' => 'keep-me']);
    Db::name('sys_user_role')->insert(['user_id' => 2, 'role_id' => 2]);
    Db::name('sys_user_post')->insert(['user_id' => 2, 'post_id' => 2]);
    $user = SysUser::find(1);
    fixtureRequest($app, $user, 'PUT', ['userId' => 2, 'nickName' => 'New Nickname', 'status' => '0']);
    check(body($app->make(UserController::class, [], true)->edit())['code'] === 200, '通过实际控制器修改昵称');
    $row = Db::name('sys_user')->where('user_id', 2)->find();
    check($row['nick_name'] === 'New Nickname' && (int) $row['dept_id'] === 10
        && $row['email'] === 'fixture@example.test' && $row['phonenumber'] === '13800000000'
        && $row['sex'] === '1' && $row['remark'] === 'keep-me', '未提交的部门、联系方式、性别及备注保持原值');
    check(Db::name('sys_user_role')->where('user_id', 2)->count() === 1
        && Db::name('sys_user_post')->where('user_id', 2)->count() === 1, '角色和岗位关联保持原值');
    fixtureRequest($app, $user, 'PUT', ['userId' => 2, 'nickName' => 'New Nickname', 'status' => '0',
        'deptId' => null, 'email' => '', 'phonenumber' => '', 'remark' => '', 'sex' => '2']);
    check(body($app->make(UserController::class, [], true)->edit())['code'] === 200, '显式清空字段的请求通过');
    $row = Db::name('sys_user')->where('user_id', 2)->find();
    check($row['dept_id'] === null && $row['email'] === '' && $row['phonenumber'] === ''
        && $row['remark'] === '' && $row['sex'] === '2', '显式空值和性别修改正常保存');

    Db::execute('CREATE TABLE fixture_item (item_id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, create_only INTEGER DEFAULT 0, edit_only INTEGER DEFAULT 0, internal_flag INTEGER DEFAULT 0, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    $table = new GenTable(['table_name' => 'fixture_item', 'class_name' => 'GeneratedFixture',
        'module_name' => 'regression', 'business_name' => 'fixture', 'function_name' => 'Fixture', 'function_author' => 'Fixture']);
    $table->setRelation('columns', new think\model\Collection([
        new GenTableColumn(['column_name' => 'item_id', 'java_field' => 'itemId', 'java_type' => 'int', 'is_pk' => '1',
            'is_list' => '1', 'is_query' => '0', 'is_insert' => '0', 'is_edit' => '0']),
        new GenTableColumn(['column_name' => 'title', 'java_field' => 'title', 'java_type' => 'string',
            'column_comment' => 'Title', 'html_type' => 'input', 'is_pk' => '0', 'is_required' => '0',
            'is_list' => '1', 'is_query' => '0', 'is_insert' => '1', 'is_edit' => '1']),
        new GenTableColumn(['column_name' => 'create_only', 'java_field' => 'createOnly', 'java_type' => 'int',
            'is_pk' => '0', 'is_required' => '0', 'is_list' => '0', 'is_query' => '0', 'is_insert' => '1', 'is_edit' => '0']),
        new GenTableColumn(['column_name' => 'edit_only', 'java_field' => 'editOnly', 'java_type' => 'int',
            'is_pk' => '0', 'is_required' => '0', 'is_list' => '0', 'is_query' => '0', 'is_insert' => '0', 'is_edit' => '1']),
        new GenTableColumn(['column_name' => 'internal_flag', 'java_field' => 'internalFlag', 'java_type' => 'int',
            'is_pk' => '0', 'is_required' => '0', 'is_list' => '0', 'is_query' => '0', 'is_insert' => '0', 'is_edit' => '0']),
    ]));
    $preview = (new GenCodeBuilder($table))->preview();
    foreach (['php/model.php.vm', 'php/controller.php.vm', 'php/route.php.vm', 'php/service.php.vm', 'php/validate.php.vm'] as $i => $template) {
        $file = $path . '/generated-' . $i . '.php';
        file_put_contents($file, $preview[$template]);
        $process = proc_open([PHP_BINARY, '-l', $file], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        fclose($pipes[0]);
        $out = stream_get_contents($pipes[1]) . stream_get_contents($pipes[2]);
        fclose($pipes[1]); fclose($pipes[2]);
        check(proc_close($process) === 0, '生成文件语法通过: ' . $template . ' ' . trim($out));
    }
    require $path . '/generated-3.php';
    require $path . '/generated-4.php';
    require $path . '/generated-0.php';
    require $path . '/generated-1.php';
    require $path . '/generated-2.php';
    $base = 'regression/fixture';
    check(routed($app, $user, 'POST', $base, ['title' => 'Created', 'createOnly' => 11, 'editOnly' => 99,
        'internalFlag' => 99, 'createBy' => 'forged'])['code'] === 200, '生成路由实际分发新增请求');
    $row = Db::name('fixture_item')->order('item_id')->find();
    $id = (int) $row['item_id'];
    check($row['title'] === 'Created' && (int) $row['create_only'] === 11 && (int) $row['edit_only'] === 0
        && (int) $row['internal_flag'] === 0 && $row['create_by'] === 'admin-fixture', '新增只接受允许新增字段并保留服务端审计字段');
    check(routed($app, $user, 'GET', $base . '/' . $id)['data']['title'] === 'Created', '非 id 主键的实际详情路由绑定正确');
    check(routed($app, $user, 'GET', $base . '/list')['total'] === 1, '实际列表路由正常运行');
    check(routed($app, $user, 'PUT', $base, ['itemId' => $id, 'title' => 'Updated', 'createOnly' => 22,
        'editOnly' => 33, 'internalFlag' => 99, 'updateBy' => 'forged'])['code'] === 200, '生成路由实际分发编辑请求');
    $row = Db::name('fixture_item')->where('item_id', $id)->find();
    check($row['title'] === 'Updated' && (int) $row['create_only'] === 11 && (int) $row['edit_only'] === 33
        && (int) $row['internal_flag'] === 0 && $row['update_by'] === 'admin-fixture', '编辑只接受允许编辑字段，禁止字段保持原值');
    check(routed($app, SysUser::find(2), 'PUT', $base, ['itemId' => $id, 'title' => 'Unauthorized'])['code'] === 403
        && Db::name('fixture_item')->where('item_id', $id)->value('title') === 'Updated', '实际路由保留业务权限校验');
    check(routed($app, $user, 'POST', $base, ['title' => 'Second'])['code'] === 200, '新增第二条批量删除测试数据');
    $ids = implode(',', Db::name('fixture_item')->column('item_id'));
    check(routed($app, $user, 'DELETE', $base . '/' . $ids)['code'] === 200
        && Db::name('fixture_item')->count() === 0, '非 id 主键的实际批量删除路由绑定正确');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
