<?php
declare(strict_types=1);

// SQLite 内存库、临时文件缓存与独立 Redis；不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\LoginGuard;
use think\facade\Cache;
use think\facade\Db;

class SlowCounterFile extends think\cache\driver\File
{
    public function get($name, $default = null): mixed
    {
        $value = parent::get($name, $default);
        // 放大旧实现的读写竞争窗口；修复后同键操作受锁保护。
        if (str_starts_with($name, 'login_fail_')) { usleep(20000); }
        return $value;
    }
}

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

function counterChecks(think\App $app, string $store, string $path): void
{
    $username = 'fixture-' . $store;
    $ip = request()->ip();
    $userKey = 'login_fail_user:' . md5($username);
    $ipKey = 'login_fail_ip:' . $ip;
    if (function_exists('pcntl_fork')) {
        $children = [];
        $start = $path . '/start-' . $store;
        for ($i = 0; $i < 5; $i++) {
            $pid = pcntl_fork();
            if ($pid === -1) { throw new RuntimeException('fork failed'); }
            if ($pid === 0) {
                // 各进程创建独立驱动，Redis 连接不跨 fork 复用。
                $workerStore = $store . '-' . getmypid();
                $options = config('cache.stores.' . $store);
                $app->config->set(['default' => $workerStore, 'stores' => [$workerStore => $options]], 'cache');
                $deadline = microtime(true) + 10;
                while (!is_file($start) && microtime(true) < $deadline) { usleep(1000); }
                try { LoginGuard::onFailure($username); exit(0); }
                catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . "\n"); exit(1); }
            }
            $children[] = $pid;
        }
        touch($start);
        $success = true;
        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
            $success = $success && pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0;
        }
        check($success, $store . ' 五个并发计数进程正常结束');
    } else {
        for ($i = 0; $i < 5; $i++) { LoginGuard::onFailure($username); }
        echo "SKIP: pcntl unavailable, only sequential counters verified\n";
    }
    check((int) Cache::get($userKey) === 5 && (int) Cache::get($ipKey) === 5, $store . ' 五次失败的账号与 IP 计数均为 5');
    try {
        LoginGuard::assertAllowed($username);
        throw new LogicException('counter limit must lock login');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '次数过多'), $store . ' 达到阈值后拒绝登录');
    }
    LoginGuard::unlock($username);
    check(!Cache::has($userKey) && (int) Cache::get($ipKey) === 5, $store . ' 解锁用户保留 IP 限制');
    LoginGuard::onSuccess($username);
    LoginGuard::assertAllowed($username);
    check(!Cache::has($userKey) && !Cache::has($ipKey), $store . ' 成功登录清除对应计数');
    LoginGuard::onCaptchaFailure();
    check(!Cache::has($userKey) && (int) Cache::get($ipKey) === 1, $store . ' 验证码失败只增加 IP 计数');
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-login-guard-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'guard_test', 'connections' => ['guard_test' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'guard_file', 'stores' => ['guard_file' => [
    'type' => '\\SlowCounterFile', 'path' => $path . '/cache',
]]], 'cache');
$app->instance('request', (new think\Request())->withServer(['REMOTE_ADDR' => '127.0.0.1']));
$redis = null;
$exit = 0;
try {
    Db::execute('CREATE TABLE sys_config (config_key TEXT, config_value TEXT)');
    counterChecks($app, 'guard_file', $path);
    $binary = trim((string) shell_exec('command -v redis-server'));
    if ($binary !== '') {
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
        $prefix = 'guard-test:';
        $prefixStore = 'guard_prefix_' . bin2hex(random_bytes(4));
        $app->config->set(['default' => $prefixStore, 'stores' => [$prefixStore => [
            'type' => 'redis', 'host' => '127.0.0.1', 'port' => $port,
            'timeout' => 2, 'prefix' => $prefix,
        ]]], 'cache');
        // 与 AppService::boot 一致：先初始化 handler，避免 Predis 首次读写重复加前缀
        Cache::store()->handler();
        $username = 'prefix-first-read';
        for ($i = 0; $i < 5; $i++) { LoginGuard::onFailure($username); }
        $userKey = 'login_fail_user:' . md5($username);
        check($client->get($prefix . $userKey) === '5', '失败计数写入 Redis 仅带一层 prefix');
        check($client->get($prefix . $prefix . $userKey) === null, '不存在重复 prefix 键');
        try {
            LoginGuard::assertAllowed($username);
            throw new LogicException('first assertAllowed must reject locked account');
        } catch (RuntimeException $e) {
            check(str_contains($e->getMessage(), '次数过多'), 'handler 初始化后首次 assertAllowed 即拒绝已达阈值的账号');
        }
        $client->flushdb();
        $app->config->set(['default' => 'guard_redis', 'stores' => ['guard_redis' => [
            'type' => 'redis', 'host' => '127.0.0.1', 'port' => $port,
            'timeout' => 2, 'prefix' => $prefix,
        ]]], 'cache');
        Cache::store()->handler();
        counterChecks($app, 'guard_redis', $path);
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
