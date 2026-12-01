<?php
declare(strict_types=1);

// 内存库与临时缓存；不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\LoginGuard;
use app\core\http\Request as AppRequest;
use app\modules\system\controller\NoticeController;
use app\modules\system\model\SysUser;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

function body(think\Response $response): array
{
    return json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-proxy-notice-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'review', 'connections' => ['review' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'review', 'stores' => ['review' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    // --- 受信任代理：本机 Nginx 转发后应识别真实客户端 IP ---
    putenv('TRUSTED_PROXIES=127.0.0.1,::1');
    $_ENV['TRUSTED_PROXIES'] = '127.0.0.1,::1';
    $_SERVER['TRUSTED_PROXIES'] = '127.0.0.1,::1';

    $proxied = (new AppRequest())->withServer([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_REAL_IP' => '203.0.113.10',
        'HTTP_X_FORWARDED_FOR' => '203.0.113.10',
    ]);
    check($proxied->ip() === '203.0.113.10', '本机代理下采信 X-Real-IP 为真实客户端');

    $otherClient = (new AppRequest())->withServer([
        'REMOTE_ADDR' => '127.0.0.1',
        'HTTP_X_REAL_IP' => '203.0.113.20',
    ]);
    check($otherClient->ip() === '203.0.113.20', '不同客户端经代理得到不同 IP');

    $spoofed = (new AppRequest())->withServer([
        'REMOTE_ADDR' => '198.51.100.50',
        'HTTP_X_REAL_IP' => '203.0.113.99',
    ]);
    check($spoofed->ip() === '198.51.100.50', '非受信任来源伪造的 X-Real-IP 不被采信');

    Db::execute('CREATE TABLE sys_config (config_key TEXT, config_value TEXT)');
    $app->instance('request', $proxied);
    for ($i = 0; $i < 5; $i++) {
        LoginGuard::onCaptchaFailure();
    }
    try {
        LoginGuard::assertAllowed('user-a');
        throw new LogicException('client A must be locked');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '次数过多'), '客户端 A 验证码失败达到限流');
    }
    $app->instance('request', $otherClient);
    LoginGuard::assertAllowed('user-b');
    check(true, '客户端 B 不因 A 的 IP 限流被连带阻断');

    // --- 公告：仅改标题不得重新发布关闭状态 ---
    Db::execute('CREATE TABLE sys_notice (
        notice_id INTEGER PRIMARY KEY AUTOINCREMENT, notice_title TEXT, notice_type TEXT,
        notice_content TEXT, status TEXT, remark TEXT, create_by TEXT, create_time TEXT,
        update_by TEXT, update_time TEXT
    )');
    Db::execute('CREATE TABLE sys_notice_read (
        read_id INTEGER PRIMARY KEY AUTOINCREMENT, notice_id INTEGER, user_id INTEGER, read_time TEXT
    )');
    Db::name('sys_notice')->insert([
        'notice_id' => 1, 'notice_title' => 'Closed Notice', 'notice_type' => '1',
        'notice_content' => 'body', 'status' => '1', 'create_by' => 'admin',
    ]);
    $admin = new SysUser(['user_id' => 1, 'user_name' => 'admin-fixture']);
    $request = (new think\Request())->withHeader(['content-type' => 'application/json']);
    $request->setMethod('PUT');
    $request->withInput(json_encode(['noticeId' => 1, 'noticeTitle' => 'Only Title Changed'], JSON_THROW_ON_ERROR));
    $request->authUser = $admin;
    $app->instance('request', $request);
    check(body($app->make(NoticeController::class, [], true)->edit())['code'] === 200, '仅修改公告标题请求成功');
    $row = Db::name('sys_notice')->where('notice_id', 1)->find();
    check($row['notice_title'] === 'Only Title Changed' && (string) $row['status'] === '1',
        '未携带 status 时关闭公告保持关闭');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
