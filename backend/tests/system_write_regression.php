<?php
declare(strict_types=1);

// 本轮修复的定向回归：仅使用 SQLite 内存库及临时文件缓存。
require __DIR__ . '/bootstrap.php';

use app\modules\system\security\TokenService;
use app\core\exception\BusinessException;
use app\infrastructure\logging\OperLogMiddleware;
use app\modules\system\controller\DeptController;
use app\modules\system\controller\DictController;
use app\modules\system\controller\PostController;
use app\modules\system\model\SysUser;
use app\modules\system\service\DeptService;
use app\modules\system\service\UserService;
use think\exception\ValidateException;
use think\facade\Db;

/** 断言业务结果，不依赖实现内部调用顺序。 */
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

/** 校验拒绝原因，防止其他异常被误认为预期失败。 */
function rejected(callable $operation, string $exceptionClass, string $message): void
{
    try {
        $operation();
    } catch (Throwable $exception) {
        if (!$exception instanceof $exceptionClass) {
            throw $exception;
        }
        check(str_contains($exception->getMessage(), $message), $message);
        return;
    }
    throw new LogicException('预期拒绝：' . $message);
}

/** 为真实控制器绑定 JSON 请求及当前操作人。 */
function requestFor(think\App $app, SysUser $user, array $data, string $method = 'PUT'): think\Request
{
    $request = (new think\Request())->withHeader(['content-type' => 'application/json']);
    $request->setMethod($method);
    $request->withInput(json_encode($data, JSON_THROW_ON_ERROR));
    $request->authUser = $user;
    $app->instance('request', $request);
    return $request;
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-system-write-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'write_test', 'connections' => ['write_test' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'write_test', 'stores' => ['write_test' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY, user_name TEXT, dept_id INTEGER, status TEXT, del_flag TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY, role_key TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_dept (dept_id INTEGER PRIMARY KEY AUTOINCREMENT, parent_id INTEGER, ancestors TEXT, dept_name TEXT, order_num INTEGER, status TEXT, del_flag TEXT, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_post (post_id INTEGER PRIMARY KEY AUTOINCREMENT, post_code TEXT, post_name TEXT, post_sort INTEGER, status TEXT, remark TEXT, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_dict_type (dict_id INTEGER PRIMARY KEY AUTOINCREMENT, dict_name TEXT, dict_type TEXT, status TEXT, remark TEXT, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_dict_data (dict_code INTEGER PRIMARY KEY AUTOINCREMENT, dict_sort INTEGER, dict_label TEXT, dict_value TEXT, dict_type TEXT, css_class TEXT, list_class TEXT, is_default TEXT, status TEXT, remark TEXT, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_oper_log (oper_id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, business_type INTEGER, method TEXT, request_method TEXT, operator_type INTEGER, oper_name TEXT, dept_name TEXT, oper_url TEXT, oper_ip TEXT, oper_location TEXT, oper_param TEXT, json_result TEXT, status INTEGER, error_msg TEXT, oper_time TEXT, cost_time INTEGER)');
    foreach ([1, 2, 3, 4] as $id) {
        Db::name('sys_user')->insert(['user_id' => $id, 'user_name' => 'user-' . $id, 'status' => '0', 'del_flag' => '0']);
    }
    $admin = SysUser::find(1);
    Db::name('sys_dept')->insert([
        'dept_id' => 10, 'parent_id' => 0, 'ancestors' => '0', 'dept_name' => '根部门',
        'order_num' => 0, 'status' => '0', 'del_flag' => '0', 'create_by' => 'original',
    ]);
    Db::name('sys_dept')->insert([
        'dept_id' => 11, 'parent_id' => 10, 'ancestors' => '0,10', 'dept_name' => '子部门',
        'order_num' => 0, 'status' => '0', 'del_flag' => '0',
    ]);
    requestFor($app, $admin, [
        'deptId' => 10, 'deptName' => '新名称', 'orderNum' => 1,
        'delFlag' => '2', 'ancestors' => 'forged', 'createBy' => 'forged',
    ]);
    $app->make(DeptController::class, [], true)->edit();
    $dept = Db::name('sys_dept')->where('dept_id', 10)->find();
    check($dept['dept_name'] === '新名称' && $dept['del_flag'] === '0'
        && $dept['ancestors'] === '0' && $dept['create_by'] === 'original', '部门编辑只更新业务字段，不能伪造删除标记与审计信息');
    rejected(fn () => (new DeptService())->remove(10, $admin), BusinessException::class, '存在下级部门');

    $post = ['postCode' => 'engineer', 'postName' => '工程师', 'postSort' => 0, 'status' => '0'];
    requestFor($app, $admin, $post + ['postId' => 99, 'createBy' => 'forged'], 'POST');
    $app->make(PostController::class, [], true)->add();
    $saved = Db::name('sys_post')->order('post_id')->find();
    check((int) $saved['post_id'] !== 99 && $saved['create_by'] === 'user-1', '新增岗位忽略客户端主键与审计字段');
    requestFor($app, $admin, $post + ['postId' => $saved['post_id']], 'POST');
    rejected(fn () => $app->make(PostController::class, [], true)->add(), ValidateException::class, '岗位编码已存在');
    requestFor($app, $admin, array_replace($post, ['postCode' => 'other']), 'POST');
    rejected(fn () => $app->make(PostController::class, [], true)->add(), ValidateException::class, '岗位名称已存在');
    requestFor($app, $admin, ['postCode' => 'empty'], 'POST');
    rejected(fn () => $app->make(PostController::class, [], true)->add(), ValidateException::class, '岗位名称不能为空');
    requestFor($app, $admin, array_replace($post, ['postCode' => 'invalid', 'postName' => '非法状态岗位', 'status' => '9']), 'POST');
    rejected(fn () => $app->make(PostController::class, [], true)->add(), ValidateException::class, '岗位状态不正确');
    requestFor($app, $admin, $post + ['postId' => $saved['post_id'], 'createBy' => 'forged']);
    $app->make(PostController::class, [], true)->edit();
    check(Db::name('sys_post')->value('create_by') === 'user-1', '岗位编辑允许保留自身编码，禁止覆盖创建人');

    $type = ['dictName' => '状态', 'dictType' => 'fixture_status', 'status' => '0'];
    requestFor($app, $admin, $type + ['dictId' => 99, 'createBy' => 'forged'], 'POST');
    $app->make(DictController::class, [], true)->typeAdd();
    $saved = Db::name('sys_dict_type')->order('dict_id')->find();
    check((int) $saved['dict_id'] !== 99 && $saved['create_by'] === 'user-1', '字典类型写入限制主键和审计字段');
    requestFor($app, $admin, $type + ['dictId' => $saved['dict_id']], 'POST');
    rejected(fn () => $app->make(DictController::class, [], true)->typeAdd(), ValidateException::class, '字典类型已存在');
    $data = ['dictSort' => 0, 'dictLabel' => '正常', 'dictValue' => '0', 'dictType' => 'fixture_status', 'status' => '0'];
    requestFor($app, $admin, $data, 'POST');
    $app->make(DictController::class, [], true)->dataAdd();
    check(Db::name('sys_dict_data')->count() === 1, '字典数据接受合法的零值和零排序');
    requestFor($app, $admin, $data, 'POST');
    rejected(fn () => $app->make(DictController::class, [], true)->dataAdd(), ValidateException::class, '数据键值已存在');
    requestFor($app, $admin, array_replace($data, ['dictType' => 'missing']), 'POST');
    rejected(fn () => $app->make(DictController::class, [], true)->dataAdd(), ValidateException::class, '字典类型不存在');
    requestFor($app, $admin, $data + ['dictCode' => 1, 'createBy' => 'forged']);
    $app->make(DictController::class, [], true)->dataEdit();
    check(Db::name('sys_dict_data')->value('create_by') === 'user-1', '字典数据编辑校验保留自身键值并保护审计字段');
    requestFor($app, $admin, $data);
    rejected(fn () => $app->make(DictController::class, [], true)->dataEdit(), ValidateException::class, '编号必须为正整数');

    Db::name('sys_dict_type')->where('dict_id', $saved['dict_id'])->update(['create_time' => '2026-01-01 00:00:00']);
    Db::name('sys_dict_type')->insert(['dict_name' => '新字典', 'dict_type' => 'fixture_recent', 'status' => '0', 'create_time' => '2026-11-13 12:00:00']);
    $request = (new think\Request())->withGet(['params' => ['beginTime' => '2026-11-01', 'endTime' => '2026-11-30']]);
    $request->authUser = $admin;
    $app->instance('request', $request);
    $controller = $app->make(DictController::class, [], true);
    $list = json_decode($controller->typeList()->getContent(), true);
    $file = $controller->typeExport()->getData();
    $book = PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $rows = $book->getActiveSheet()->toArray();
    check($list['total'] === 1 && count($rows) === 2 && $rows[1][2] === 'fixture_recent', '字典类型导出与列表应用相同时间筛选');
    $book->disconnectWorksheets();
    unlink($file);

    $tokens = new class extends TokenService {
        public bool $fail = true;

        /** 模拟第二个用户撤销会话时缓存故障，不连接任何外部缓存。 */
        public function invalidateUserSessions(int $userId): void
        {
            if ($this->fail && $userId === 4) {
                throw new RuntimeException('fixture cache failure');
            }
        }
    };
    $users = new UserService(tokenService: $tokens);
    rejected(fn () => $users->remove([3, 4], $admin), BusinessException::class, '撤销用户会话失败');
    check(Db::name('sys_user')->whereIn('user_id', [3, 4])->where('del_flag', '0')->count() === 2, '第二个用户处理失败时整个批次回滚');
    rejected(fn () => $users->remove([3, 1], $admin), BusinessException::class, '不允许操作超级管理员用户');
    check(Db::name('sys_user')->where('user_id', 3)->value('del_flag') === '0', '批次包含受保护目标时不会部分删除');
    rejected(fn () => $users->remove([3], SysUser::find(2)), BusinessException::class, '没有权限访问该用户数据');
    Db::execute('DROP TABLE sys_user_role');
    rejected(fn () => $users->remove([3], SysUser::find(2)), think\db\exception\PDOException::class, 'sys_user_role');
    check(Db::name('sys_user')->where('user_id', 3)->value('del_flag') === '0', '权限查询的数据库异常不会被跳过或返回部分成功');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    $tokens->fail = false;
    check($users->remove([3, 4, 3], $admin) === 2, '合法批量删除统一提交并去重');

    $request = requestFor($app, $admin, ['password' => 'do-not-log', 'deptId' => 10]);
    $request->setController('system.Dept');
    $request->setAction('edit');
    $middleware = new OperLogMiddleware();
    $failure = new BusinessException('禁止修改该部门');
    try {
        $middleware->handle($request, static function () use ($failure): never {
            throw $failure;
        });
    } catch (BusinessException $exception) {
        check($exception === $failure, '日志中间件保留原始异常交给全局处理');
    }
    $log = Db::name('sys_oper_log')->order('oper_id', 'desc')->find();
    check($log !== null && (int) $log['status'] === 1 && $log['error_msg'] === '禁止修改该部门'
        && !str_contains($log['oper_param'], 'do-not-log'), '业务异常请求写入失败操作日志并脱敏密码');
    try {
        $middleware->handle($request, static function (): never {
            throw new RuntimeException('SQL secret /private/database');
        });
    } catch (RuntimeException) {
        $log = Db::name('sys_oper_log')->order('oper_id', 'desc')->find();
        check((int) $log['status'] === 1 && !str_contains($log['error_msg'], 'secret'), '未知异常的操作日志只记录通用失败摘要');
    }
    $response = $middleware->handle($request, static fn () => json(['code' => 200, 'msg' => '成功']));
    check(json_decode($response->getContent(), true)['code'] === 200
        && (int) Db::name('sys_oper_log')->order('oper_id', 'desc')->value('status') === 0, '成功响应继续记录成功日志');
    $download = new class($path . '/unused.zip') extends think\response\File {
        public function getContent(): string
        {
            throw new LogicException('日志不得读取下载内容');
        }
    };
    check($middleware->handle($request, static fn () => $download) === $download,
        '下载日志不读取文件内容且保留原响应');
} catch (Throwable $exception) {
    fwrite(STDERR, "FAIL: {$exception->getMessage()}\n{$exception->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
