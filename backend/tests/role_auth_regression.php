<?php
declare(strict_types=1);

// SQLite 内存库与独立临时 Redis；不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\core\exception\BusinessException;
use app\modules\system\model\SysUser;
use app\modules\system\service\RoleService;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-role-auth-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'review', 'connections' => ['review' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$redis = null;
$exit = 0;
try {
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY, role_key TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY, user_name TEXT, status TEXT, del_flag TEXT, dept_id INTEGER)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_dept (dept_id INTEGER PRIMARY KEY, del_flag TEXT)');
    Db::name('sys_role')->insert(['role_id' => 2, 'role_key' => 'common', 'status' => '0', 'del_flag' => '0']);
    Db::name('sys_user')->insert(['user_id' => 1, 'user_name' => 'admin-fixture', 'status' => '0', 'del_flag' => '0', 'dept_id' => 0]);
    Db::name('sys_user')->insert(['user_id' => 2, 'user_name' => 'user-a', 'status' => '0', 'del_flag' => '0', 'dept_id' => 0]);
    Db::name('sys_user')->insert(['user_id' => 3, 'user_name' => 'user-b', 'status' => '0', 'del_flag' => '0', 'dept_id' => 0]);
    $admin = SysUser::find(1);
    $service = new RoleService();

    try {
        $service->selectAuthUserAll(9999, [2], $admin);
        throw new LogicException('invalid role must fail');
    } catch (BusinessException $e) {
        check(str_contains($e->getMessage(), '角色不存在'), '不存在的 roleId 拒绝批量授权');
    }
    check(Db::name('sys_user_role')->count() === 0, '无效 roleId 不写入用户角色关联');

    $binary = trim((string) shell_exec('command -v redis-server'));
    if ($binary === '') {
        echo "SKIP: redis-server unavailable, transaction rollback not verified\n";
        exit(0);
    }
    $socket = stream_socket_server('tcp://127.0.0.1:0');
    $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
    fclose($socket);
    $redis = proc_open([$binary, '--bind', '127.0.0.1', '--port', (string) $port, '--save', '', '--appendonly', 'no', '--dir', $path],
        [0 => ['pipe', 'r'], 1 => ['file', $path . '/redis.log', 'a'], 2 => ['file', $path . '/redis.log', 'a']], $pipes);
    $client = new Predis\Client(['host' => '127.0.0.1', 'port' => $port]);
    $ready = false;
    for ($i = 0; $i < 100; $i++) {
        try { $client->ping(); $ready = true; break; } catch (Throwable) { usleep(10000); }
    }
    check($ready, '独立临时 Redis 启动');
    $app->config->set(['default' => 'role_redis', 'stores' => ['role_redis' => [
        'type' => 'redis', 'host' => '127.0.0.1', 'port' => $port,
        'timeout' => 2, 'prefix' => 'role-auth:',
    ]]], 'cache');
    think\facade\Cache::store()->handler();

    $service->selectAuthUserAll(2, [2], $admin);
    check(Db::name('sys_user_role')->where(['role_id' => 2, 'user_id' => 2])->count() === 1, '有效授权写入用户角色关联');

    proc_terminate($redis);
    proc_close($redis);
    $redis = null;
    try {
        $service->selectAuthUserAll(2, [3], $admin);
        throw new LogicException('cache failure must abort auth');
    } catch (BusinessException $e) {
        check(str_contains($e->getMessage(), '撤销用户会话失败'), '缓存故障时批量授权返回业务错误');
    }
    check(Db::name('sys_user_role')->where(['role_id' => 2, 'user_id' => 3])->count() === 0, '缓存故障时批量授权回滚数据库');

    Db::name('sys_user_role')->insert(['role_id' => 2, 'user_id' => 3]);
    try {
        $service->cancelAuthUser(2, 3, $admin);
        throw new LogicException('cache failure must abort cancel');
    } catch (BusinessException $e) {
        check(str_contains($e->getMessage(), '撤销用户会话失败'), '缓存故障时取消授权返回业务错误');
    }
    check(Db::name('sys_user_role')->where(['role_id' => 2, 'user_id' => 3])->count() === 1, '缓存故障时取消授权回滚数据库');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    if (is_resource($redis)) { proc_terminate($redis); proc_close($redis); }
    cleanupRegressionDirectory($path);
}
exit($exit);
