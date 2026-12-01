<?php
declare(strict_types=1);

// php tests/mp_regression.php：SQLite 内存库 + 独立临时缓存，不访问业务数据库。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\TokenService;
use app\modules\mp\middleware\MpAuthMiddleware;
use app\modules\mp\controller\AuthController;
use app\modules\mp\service\MpAuthService;
use app\modules\mp\service\MpTokenService;
use app\modules\mp\service\MpUserService;
use app\modules\mp\service\WechatMpService;
use think\facade\Db;
use think\Request;

$app = new think\App(dirname(__DIR__));
$app->initialize();
$cachePath = sys_get_temp_dir() . '/ruoyi-mp-tests-' . bin2hex(random_bytes(8));
$app->config->set(['default' => 'mp_test', 'connections' => ['mp_test' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'mp_test', 'stores' => ['mp_test' => [
    'type' => 'File', 'path' => $cachePath, 'prefix' => '', 'expire' => 0,
]]], 'cache');
$app->config->set(['app_env' => 'testing', 'jwt_secret' => str_repeat('test-only-', 8)], 'ruoyi');
$app->config->set(['mp_mock' => true, 'mp_expire' => 60], 'wechat');

function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

function mpRequest(think\App $app, string $token, string $method = 'GET', array $data = []): Request
{
    $request = (new Request())->withHeader(['authorization' => 'Bearer ' . $token, 'content-type' => 'application/json']);
    $request->setMethod($method);
    $request->withInput(json_encode($data, JSON_THROW_ON_ERROR));
    $app->instance('request', $request);
    return $request;
}

function authenticated(think\App $app, string $token): bool
{
    $response = (new MpAuthMiddleware())->handle(mpRequest($app, $token), fn () => json(['code' => 200]));
    return json_decode($response->getContent(), true)['code'] === 200;
}

$exit = 0;
try {
    Db::execute("CREATE TABLE mp_user (mp_user_id INTEGER PRIMARY KEY AUTOINCREMENT, openid TEXT UNIQUE NOT NULL, unionid TEXT, nick_name TEXT, avatar TEXT, phonenumber TEXT, sex TEXT, status TEXT, token_version INTEGER DEFAULT 0, login_ip TEXT, login_date TEXT, create_time TEXT, update_time TEXT, remark TEXT)");
    Db::execute("CREATE TABLE sys_logininfor (info_id INTEGER PRIMARY KEY AUTOINCREMENT, user_name TEXT, ipaddr TEXT, login_location TEXT, browser TEXT, os TEXT, status TEXT, msg TEXT, login_time TEXT)");
    $auth = new MpAuthService();
    $users = new MpUserService();
    $tokens = new MpTokenService();
    $login = $auth->loginByCode('fixture-user', ['nick_name' => '迁移测试用户']);
    $id = (int) $login['user']['mp_user_id'];
    check(authenticated($app, $login['token']), '小程序用户登录及鉴权');
    check(!isset($login['user']['token_version']) && !isset($login['user']['session_key']), '用户响应不暴露会话内部字段');
    $again = $auth->loginByCode('fixture-user');
    check((int) $again['user']['mp_user_id'] === $id && Db::name('mp_user')->count() === 1, '重复登录复用同一用户');
    check((new TokenService())->getLoginUser($login['token']) === null, '小程序令牌不能登录后台');
    $adminToken = Firebase\JWT\JWT::encode(['type' => 'access', 'login_user_key' => 'admin-fixture', 'exp' => time()+60], config('ruoyi.jwt_secret'), 'HS256');
    check($tokens->getLoginUser($adminToken) === null, '后台令牌不能登录小程序');
    [$rows, $total] = $users->list(['nick_name' => '迁移'], 1, 10);
    check($total === 1 && count($rows) === 1, '后台列表查询和筛选');
    $request = mpRequest($app, $login['token'], 'PUT', ['nickName' => '新昵称', 'phonenumber' => '13800000000', 'status' => '1']);
    $response = (new MpAuthMiddleware())->handle($request, fn () => $app->make(AuthController::class, [], true)->updateProfile());
    $body = json_decode($response->getContent(), true);
    check(($body['code'] ?? 0) === 200 && $users->find($id)->nick_name === '新昵称', '本人资料接口可更新昵称');
    check($users->find($id)->phonenumber === '', '本人资料接口不能直接写入手机号');
    check($users->find($id)->status === '0', '本人资料接口不能修改账号状态');
    $tokens->delLoginUser($login['token']);
    check(!authenticated($app, $login['token']), '退出后会话失效');
    $users->update($id, ['status' => '1']);
    check(!authenticated($app, $again['token']), '后台停用用户后会话失效');
    try {
        $auth->loginByCode('fixture-user');
        throw new LogicException('停用账号不应登录成功');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '停用'), '停用账号无法重新登录');
    }
    $users->update($id, ['status' => '0']);
    check(!authenticated($app, $again['token']), '重新启用不会恢复旧会话');
    $renewed = $auth->loginByCode('fixture-user');
    check(authenticated($app, $renewed['token']), '启用账号后可重新登录');
    $users->remove([$id]);
    check(!authenticated($app, $renewed['token']), '删除账号后会话失效');
    require dirname(__DIR__) . '/route/app.php';
    $routes = $app->route->getRuleList();
    $mpRoutes = array_filter($routes, fn ($row) => str_starts_with($row['rule'], 'mp/'));
    check(count($mpRoutes) === 11, '完整注册十一个小程序及管理接口');
    foreach ($mpRoutes as $row) {
        if (str_contains((string) $row['route'], 'mp\\controller\\UserController@') || str_starts_with((string) $row['route'], 'mp.User/')) {
            $middleware = json_encode($row['option']['middleware']);
            check(str_contains($middleware, 'AuthMiddleware') && str_contains($middleware, 'PermissionMiddleware'), '后台接口鉴权及权限: ' . $row['rule']);
        }
    }
    $request = mpRequest($app, '', 'POST', ['code' => 'routed-fixture']);
    $request->setPathinfo('mp/login');
    $response = $app->route->dispatch($request);
    $body = json_decode($response->getContent(), true);
    check(($body['code'] ?? 0) === 200 && !empty($body['token']), '实际路由分发微信登录');
    $app->config->set(['app_env' => 'production'], 'ruoyi');
    try {
        (new WechatMpService())->code2Session('fixture');
        throw new LogicException('生产环境不应允许模拟登录');
    } catch (RuntimeException $e) {
        check(str_contains($e->getMessage(), '禁止'), '生产环境禁止模拟登录');
    }
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    if (is_dir($cachePath)) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($cachePath, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($cachePath);
    }
}
exit($exit);
