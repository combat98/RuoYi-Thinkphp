<?php
declare(strict_types=1);

// php tests/auth_regression.php：内存数据库、临时缓存及临时 Redis，不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\TokenService;
use app\infrastructure\cache\CacheLock;
use app\modules\system\model\SysUser;
use app\modules\system\service\UserService;
use think\facade\Cache;
use think\facade\Db;

class AuthProbeFile extends think\cache\driver\File
{
    public static $afterGet = null;
    public static int $writes = 0;
    public function get($name, $default = null): mixed
    {
        $value = parent::get($name, $default);
        if (self::$afterGet) {
            (self::$afterGet)($name);
        }
        return $value;
    }
    public function set($name, $value, $expire = null): bool
    {
        self::$writes++;
        return parent::set($name, $value, $expire);
    }
    public function delete($name): bool
    {
        self::$writes++;
        return parent::delete($name);
    }
}

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-auth-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'auth_test', 'connections' => ['auth_test' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'auth_test', 'stores' => ['auth_test' => [
    'type' => '\\AuthProbeFile', 'path' => $path . '/cache',
]]], 'cache');
$app->config->set(['app_env' => 'testing', 'jwt_secret' => str_repeat('test-only-', 8)], 'ruoyi');
$redis = null;
$exit = 0;
try {
    $first = CacheLock::acquire('lease', 1);
    check($first !== null && CacheLock::acquire('lease', 1) === null, '文件锁拒绝第二个持有者');
    check(!CacheLock::release('lease', 'wrong-owner'), '错误持有者不能释放锁');
    usleep(1100000);
    $second = CacheLock::acquire('lease', 15);
    check($second !== null && !CacheLock::release('lease', $first), '过期持有者不能释放接替者的锁');
    check(CacheLock::acquire('lease') === null && CacheLock::release('lease', $second), '接替者保持独占且可释放');

    if (function_exists('pcntl_fork')) {
        $children = [];
        for ($i = 0; $i < 6; $i++) {
            $pid = pcntl_fork();
            if ($pid === -1) {
                throw new RuntimeException('fork failed');
            }
            if ($pid === 0) {
                while (!is_file($path . '/start')) { usleep(1000); }
                $token = CacheLock::acquire('parallel', 15);
                file_put_contents($path . '/result-' . $i, $token === null ? '0' : '1');
                if ($token !== null) {
                    while (!is_file($path . '/release')) { usleep(1000); }
                    CacheLock::release('parallel', $token);
                }
                exit(0);
            }
            $children[] = $pid;
        }
        touch($path . '/start');
        $deadline = microtime(true) + 10;
        while (count(glob($path . '/result-*')) < 6 && microtime(true) < $deadline) { usleep(1000); }
        touch($path . '/release');
        foreach ($children as $pid) { pcntl_waitpid($pid, $status); }
        $results = glob($path . '/result-*');
        check(count($results) === 6 && array_sum(array_map('file_get_contents', $results)) === 1, '六个真实进程竞争文件锁只有一个成功');
    } else {
        echo "SKIP: pcntl unavailable\n";
    }

    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY, user_name TEXT, nick_name TEXT, password TEXT, dept_id INTEGER, status TEXT, del_flag TEXT, login_ip TEXT, login_date TEXT, pwd_update_date TEXT, update_by TEXT, create_time TEXT, update_time TEXT, user_type TEXT, email TEXT, phonenumber TEXT, sex TEXT, avatar TEXT, create_by TEXT, remark TEXT)');
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY, role_key TEXT, role_name TEXT, data_scope TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_post (post_id INTEGER PRIMARY KEY, status TEXT)');
    Db::execute('CREATE TABLE sys_dept (dept_id INTEGER PRIMARY KEY, dept_name TEXT, parent_id INTEGER, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_user_post (user_id INTEGER, post_id INTEGER)');
    Db::execute('CREATE TABLE sys_config (config_id INTEGER PRIMARY KEY, config_key TEXT, config_value TEXT)');
    Db::name('sys_user')->insert(['user_id' => 1, 'user_name' => 'admin-fixture', 'status' => '0', 'del_flag' => '0']);
    Db::name('sys_user')->insert(['user_id' => 2, 'user_name' => 'fixture', 'nick_name' => 'Fixture',
        'password' => password_hash('OldPass123!', PASSWORD_BCRYPT), 'status' => '0', 'del_flag' => '0']);
    $tokens = new TokenService();
    $stale = SysUser::find(2);
    $old = $tokens->createToken($stale, false);
    (new UserService())->resetPwd(2, 'NewPass123!', SysUser::find(1));
    check($tokens->getLoginUser($old['token']) === null && $tokens->refresh($old['refreshToken']) === null, '重置密码撤销旧 access 和 refresh');
    $current = $tokens->createToken(SysUser::find(2), false);
    try {
        $tokens->createToken($stale, false);
        throw new LogicException('stale login must fail');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '密码已变更'), '重置完成后拒绝旧密码校验的并发登录');
    }
    check($tokens->getLoginUser($current['token']) !== null, '拒绝旧密码登录不会踢掉新会话');
    $session = $tokens->getLoginUser($current['token']);
    check($tokens->credentialsMatch($session, SysUser::find(2)), '新会话密码指纹匹配');
    $request = (new think\Request())->withHeader(['authorization' => 'Bearer ' . $current['token']]);
    $app->instance('request', $request);
    $middleware = new app\modules\system\middleware\AuthMiddleware();
    $next = fn () => json(['code' => 200]);
    check(json_decode($middleware->handle($request, $next)->getContent(), true)['code'] === 200, '有效会话通过实际鉴权中间件');
    Db::name('sys_user')->where('user_id', 2)->update(['password' => password_hash('AnotherPass123!', PASSWORD_BCRYPT)]);
    check(json_decode($middleware->handle($request, $next)->getContent(), true)['code'] === 401, '密码变化后实际鉴权中间件拒绝旧会话');
    check(!$tokens->credentialsMatch($session, SysUser::find(2)) && $tokens->refresh($current['refreshToken']) === null, '密码提交与缓存撤销交错时旧会话不能访问或刷新');
    $current = $tokens->createToken(SysUser::find(2), false);

    $writes = AuthProbeFile::$writes;
    $rows = $tokens->getOnlineUsers();
    check(count($rows) === 1 && !isset($rows[0]['user_id']) && AuthProbeFile::$writes === $writes, '在线列表只读且不暴露内部字段');
    $new = null;
    AuthProbeFile::$afterGet = function ($key) use ($tokens, &$new) {
        if ($key === 'login_user_sessions:2') {
            AuthProbeFile::$afterGet = null;
            $new = $tokens->createToken(SysUser::find(2), false);
        }
    };
    $tokens->getOnlineUsers();
    check($new !== null && $tokens->getLoginUser($new['token']) !== null, '在线列表读取期间的新登录保持有效');
    $rows = $tokens->getOnlineUsers();
    check(count($rows) === 1 && $rows[0]['token_id'] === $tokens->getLoginUser($new['token'])['token_id'], '在线索引保留并发签发的新会话');
    $rotated = $tokens->refresh($new['refreshToken']);
    check($rotated !== null && $tokens->getLoginUser($rotated['token']) !== null && $tokens->refresh($new['refreshToken']) === null, '正常刷新成功且旧刷新令牌不可重用');

    if (function_exists('pcntl_fork')) {
        $children = [];
        for ($i = 0; $i < 6; $i++) {
            $pid = pcntl_fork();
            if ($pid === -1) { throw new RuntimeException('fork failed'); }
            if ($pid === 0) {
                while (!is_file($path . '/index-start')) { usleep(1000); }
                $uuid = 'parallel-index-' . $i;
                Cache::set(config('ruoyi.token_prefix', 'login_tokens:') . $uuid, ['user_id' => 10 + $i], 60);
                (new ReflectionMethod(TokenService::class, 'rememberTokenIndex'))->invoke(new TokenService(), $uuid);
                exit(0);
            }
            $children[] = $pid;
        }
        touch($path . '/index-start');
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            check(pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0, '并发索引写入进程成功');
        }
        $index = Cache::get('login_tokens_index', []);
        check(count(array_intersect($index, array_map(fn ($i) => 'parallel-index-' . $i, range(0, 5)))) === 6,
            '六个用户并发写入在线索引均被保留');
    }

    // 可选真实 Redis 验证：启动独立实例，禁止持久化，使用随机空闲端口。
    $binary = trim((string) shell_exec('command -v redis-server'));
    if ($binary !== '') {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);
        $redis = proc_open([$binary, '--bind', '127.0.0.1', '--port', (string) $port,
            '--save', '', '--appendonly', 'no', '--dir', $path],
            [0 => ['pipe', 'r'], 1 => ['file', $path . '/redis.log', 'a'], 2 => ['file', $path . '/redis.log', 'a']], $pipes);
        $client = new Predis\Client(['host' => '127.0.0.1', 'port' => $port]);
        $ready = false;
        for ($i = 0; $i < 100; $i++) {
            try { $client->ping(); $ready = true; break; } catch (Throwable) { usleep(10000); }
        }
        check($ready, '临时 Redis 启动');
        $app->config->set(['default' => 'redis_test', 'stores' => ['redis_test' => [
            'type' => 'redis', 'host' => '127.0.0.1', 'port' => $port, 'timeout' => 2, 'prefix' => 'review:',
        ]]], 'cache');
        Cache::store()->handler();
        $token = CacheLock::acquire('redis-lease', 1);
        check($token !== null && CacheLock::acquire('redis-lease') === null, 'Redis SET NX 独占成功');
        check($client->get('review:redis-lease') === $token && $client->get('review:review:redis-lease') === null, 'Redis 缓存前缀只应用一次');
        check(!CacheLock::release('redis-lease', 'wrong-owner'), 'Redis Lua 拒绝错误持有者');
        usleep(1100000);
        $next = CacheLock::acquire('redis-lease');
        check($next !== null && !CacheLock::release('redis-lease', $token) && CacheLock::release('redis-lease', $next), 'Redis 过期接替及安全释放');
        proc_terminate($redis);
        proc_close($redis);
        $redis = null;
        try {
            CacheLock::acquire('redis-offline');
            throw new LogicException('Redis failure must not downgrade');
        } catch (Predis\Connection\ConnectionException $e) {
            check(true, 'Redis 连接故障直接失败，不降级为非原子锁');
        }
    } else {
        echo "SKIP: redis-server unavailable\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    if (is_resource($redis)) { proc_terminate($redis); proc_close($redis); }
    cleanupRegressionDirectory($path);
}
exit($exit);
