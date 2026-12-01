<?php
declare(strict_types=1);

// SQLite 内存库和临时文件：验证分层调整后的真实业务行为，不访问现有业务数据库。
require __DIR__ . '/bootstrap.php';

use app\common\utils\TreeTraversal;
use app\core\exception\BusinessException;
use app\core\exception\InputException;
use app\core\exception\ExceptionHandle;
use app\modules\generator\service\GenService;
use app\modules\system\controller\ConfigController;
use app\modules\system\model\SysUser;
use app\modules\system\service\DeptService;
use app\modules\system\service\MenuService;
use app\infrastructure\database\SchemaUpgradeService;
use think\facade\Db;

/** 失败立即中止当前脚本，由统一运行器汇总结果。 */
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

/** 校验预期业务拒绝，避免异常被误吞后测试仍成功。 */
function rejected(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (BusinessException $exception) {
        check(str_contains($exception->getMessage(), $message), $message);
        return;
    }
    throw new RuntimeException('预期操作被拒绝：' . $message);
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-architecture-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'architecture', 'connections' => ['architecture' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'architecture', 'stores' => ['architecture' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    check($app->make(think\Request::class) instanceof app\core\http\Request
        && $app->make(think\exception\Handle::class) instanceof ExceptionHandle,
        '框架请求和异常处理绑定使用新路径');
    check(class_exists(app\infrastructure\database\BaseModel::class)
        && class_exists(app\modules\system\middleware\AuthMiddleware::class),
        'ORM 基类和后台认证中间件使用新路径自动加载');

    $handler = new ExceptionHandle($app);
    $request = new think\Request();
    $unknown = $handler->render($request, new RuntimeException('SQL secret /private/database'));
    check(!str_contains($unknown->getContent(), 'secret')
        && json_decode($unknown->getContent(), true)['code'] === 500, '未知异常始终返回脱敏 JSON');
    $business = json_decode($handler->render($request, new BusinessException('权限不足', 403))->getContent(), true);
    check($business['msg'] === '权限不足' && $business['code'] === 403, '业务异常保留提示及业务码');
    check(json_decode($handler->render($request, new InputException('字段格式不正确'))->getContent(), true)['msg']
        === '字段格式不正确', '明确标记的输入错误保留校验提示');

    $cyclic = [['id' => 2, 'parent_id' => 1], ['id' => 1, 'parent_id' => 2], ['id' => 3, 'parent_id' => 2]];
    check(TreeTraversal::selfAndChildrenIds(1, $cyclic, 'id') === [1, 2, 3], '树遍历可处理环和乱序节点');

    Db::execute('CREATE TABLE sys_user (user_id INTEGER PRIMARY KEY, user_name TEXT, dept_id INTEGER, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_role (role_id INTEGER PRIMARY KEY, role_key TEXT, status TEXT, del_flag TEXT)');
    Db::execute('CREATE TABLE sys_user_role (user_id INTEGER, role_id INTEGER)');
    Db::execute('CREATE TABLE sys_dept (dept_id INTEGER PRIMARY KEY, parent_id INTEGER, dept_name TEXT, ancestors TEXT, order_num INTEGER, status TEXT, del_flag TEXT, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_menu (menu_id INTEGER PRIMARY KEY, parent_id INTEGER, menu_name TEXT, order_num INTEGER, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT)');
    Db::execute('CREATE TABLE sys_role_menu (role_id INTEGER, menu_id INTEGER)');
    Db::name('sys_user')->insertAll([
        ['user_id' => 1, 'user_name' => 'admin', 'dept_id' => 1, 'status' => '0', 'del_flag' => '0'],
        ['user_id' => 2, 'user_name' => 'limited', 'dept_id' => 2, 'status' => '0', 'del_flag' => '0'],
    ]);
    $admin = SysUser::find(1);
    $limited = SysUser::find(2);
    $departments = new DeptService();
    foreach ([[1, 0, '0'], [2, 1, '0,1'], [3, 2, '0,1,2'], [4, 0, '0']] as [$id, $parent, $ancestors]) {
        Db::name('sys_dept')->insert([
            'dept_id' => $id, 'parent_id' => $parent, 'ancestors' => $ancestors,
            'dept_name' => '部门' . $id, 'order_num' => 0, 'del_flag' => '0', 'status' => '0',
        ]);
    }
    rejected(fn () => $departments->update(['dept_id' => 1, 'parent_id' => 3], $admin), '上级部门不能是自己的下级');
    rejected(fn () => $departments->update(['dept_id' => 2, 'parent_id' => 4], $limited), '没有权限操作该部门数据');
    $departments->update(['dept_id' => 2, 'parent_id' => 4], $admin);
    check(Db::name('sys_dept')->where('dept_id', 3)->value('ancestors') === '0,4,2', '移动部门同步后代 ancestors');
    Db::execute("CREATE TRIGGER reject_child BEFORE UPDATE ON sys_dept WHEN OLD.dept_id = 3 BEGIN SELECT RAISE(ABORT, 'fixture failure'); END");
    try {
        $departments->update(['dept_id' => 2, 'parent_id' => 1], $admin);
        throw new LogicException('预期子节点更新失败');
    } catch (think\db\exception\PDOException) {
        check((int) Db::name('sys_dept')->where('dept_id', 2)->value('parent_id') === 4
            && Db::name('sys_dept')->where('dept_id', 3)->value('ancestors') === '0,4,2', '子节点更新失败时部门移动整体回滚');
    }
    Db::execute('DROP TRIGGER reject_child');
    $departments->updateSort(['dept_ids' => '2,3', 'order_nums' => '5,6'], $admin);
    check((int) Db::name('sys_dept')->where('dept_id', 3)->value('order_num') === 6, '部门排序服务保留批量更新行为');
    $menus = new MenuService();
    rejected(fn () => $menus->create(['menu_name' => 'forbidden'], $limited), '仅超级管理员');
    Db::name('sys_menu')->insertAll([
        ['menu_id' => 1, 'parent_id' => 0, 'menu_name' => '根', 'order_num' => 0],
        ['menu_id' => 2, 'parent_id' => 1, 'menu_name' => '子', 'order_num' => 0],
    ]);
    rejected(fn () => $menus->update(['menu_id' => 1, 'parent_id' => 2], $admin), '上级菜单不能选择自己的下级');

    Db::execute('CREATE TABLE sys_config (config_id INTEGER PRIMARY KEY, config_name TEXT, config_key TEXT, config_value TEXT, config_type TEXT, remark TEXT, create_time TEXT)');
    foreach ([1 => '2026-01-01', 2 => '2026-11-13'] as $id => $date) {
        Db::name('sys_config')->insert([
            'config_id' => $id, 'config_name' => '参数' . $id, 'config_key' => 'fixture.' . $id,
            'config_value' => 'value', 'config_type' => 'N', 'remark' => '', 'create_time' => $date . ' 12:00:00',
        ]);
    }
    $request = (new think\Request())->withGet(['params' => ['beginTime' => '2026-11-01', 'endTime' => '2026-11-30']]);
    $app->instance('request', $request);
    $config = $app->make(ConfigController::class, [], true);
    $list = json_decode($config->list()->getContent(), true);
    $file = $config->export()->getData();
    $sheet = PhpOffice\PhpSpreadsheet\IOFactory::load($file);
    $rows = $sheet->getActiveSheet()->toArray();
    check($list['total'] === 1 && count($rows) === 2 && (int) $rows[1][0] === 2, '实际列表和 Excel 导出应用同一时间筛选');
    $sheet->disconnectWorksheets();
    unlink($file);

    $generator = new class extends GenService {
        public function genCodeFiles(string $tableName): array
        {
            if ($tableName === 'invalid') {
                throw new BusinessException('表配置不存在');
            }
            return [['path' => $tableName . '.php', 'content' => '<?php', 'template' => 'php']];
        }
    };
    rejected(fn () => $generator->createArchive('valid,invalid', $path . '/partial.zip'), '表配置不存在');
    check(!is_file($path . '/partial.zip'), '批量生成失败时删除部分压缩包');
    rejected(fn () => $generator->createArchive(' , ', $path . '/empty.zip'), '请选择要生成的表');
    $generator->createArchive('valid,valid,second', $path . '/complete.zip');
    $zip = new ZipArchive();
    $zip->open($path . '/complete.zip');
    check($zip->numFiles === 2 && $zip->getFromName('second.php') === '<?php', '批量生成成功包含全部文件并去重');
    $zip->close();
    rejected(fn () => (new SchemaUpgradeService())->upgrade(), '需要 MySQL');
} catch (Throwable $exception) {
    fwrite(STDERR, "FAIL: {$exception->getMessage()}\n{$exception->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
