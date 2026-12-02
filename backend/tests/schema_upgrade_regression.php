<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use app\core\exception\BusinessException;
use app\infrastructure\database\SchemaUpgradeService;
use app\modules\generator\model\GenTable;
use app\modules\generator\service\GenService;
use app\modules\system\model\SysUser;
use app\modules\system\service\ModuleService;
use think\facade\Db;

// 仅在显式提供测试实例 DSN 时运行；始终创建独立随机数据库，禁止复用业务库名。
$dsn = getenv('RUOYI_TEST_MYSQL_DSN');
if (!$dsn) {
    echo "SKIP: 未配置 RUOYI_TEST_MYSQL_DSN，MySQL 升级回归未执行。\n";
    exit(0);
}

/** 失败即中止，交由统一测试入口报告。 */
function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

$database = 'ruoyi_test_' . bin2hex(random_bytes(8));
$pdo = new PDO($dsn, getenv('RUOYI_TEST_MYSQL_USER') ?: 'root', getenv('RUOYI_TEST_MYSQL_PASSWORD') ?: '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$exit = 0;
try {
    $pdo->exec("CREATE DATABASE `{$database}` CHARACTER SET utf8mb4");
    $pdo->exec("USE `{$database}`");
    $pdo->exec(file_get_contents(dirname(__DIR__) . '/sql/ry_20260417.sql'));
    $app = new think\App(dirname(__DIR__));
    $app->initialize();
    $app->config->set(['default' => 'migration_test', 'connections' => ['migration_test' => [
        'type' => 'mysql', 'dsn' => $dsn . ';dbname=' . $database,
        'database' => $database, 'username' => getenv('RUOYI_TEST_MYSQL_USER') ?: 'root',
        'password' => getenv('RUOYI_TEST_MYSQL_PASSWORD') ?: '',
        'prefix' => '', 'fields_cache' => false, 'break_reconnect' => false,
    ]]], 'database');
    $upgrades = new SchemaUpgradeService();
    $menuCount = (int) $pdo->query('SELECT COUNT(*) FROM sys_menu')->fetchColumn();
    check(count($upgrades->upgrade()) === 3, '最新全量库自动确认结构并记录三个升级版本');
    check($upgrades->upgrade() === [] && (int) $pdo->query('SELECT COUNT(*) FROM sys_menu')->fetchColumn() >= $menuCount,
        '重复升级不重复写版本；模块菜单可增量写入');
    $menuFields = Db::connect()->getFields('sys_menu');
    check(isset($menuFields['module_id']), '菜单表具备 module_id 字段');
    check((int) $pdo->query("SELECT COUNT(*) FROM sys_module WHERE module_code='system'")->fetchColumn() === 1, '默认系统模块已初始化');

    $pdo->exec('TRUNCATE TABLE ruoyi_migration');
    $pdo->exec('ALTER TABLE sys_user DROP INDEX uk_user_name_active, DROP COLUMN user_name_active');
    $pdo->exec('ALTER TABLE sys_job_log DROP INDEX idx_sys_job_log_job_id, DROP COLUMN job_id');
    $pdo->exec('ALTER TABLE mp_user DROP COLUMN token_version');
    check(count($upgrades->upgrade()) === 3, '旧库缺失字段与索引可一次升级');
    $fields = Db::connect()->getFields('mp_user');
    check(isset($fields['token_version']), '小程序历史表补齐令牌版本字段');

    $pdo->exec('TRUNCATE TABLE ruoyi_migration');
    $pdo->exec('ALTER TABLE sys_user DROP INDEX uk_user_name_active');
    $pdo->exec('ALTER TABLE sys_job_log DROP INDEX idx_sys_job_log_job_id');
    check(count($upgrades->upgrade()) === 3, '手工补丁只完成字段时可继续补齐索引');

    $pdo->exec("DELETE FROM ruoyi_migration WHERE version = '20261004_integrity'");
    $pdo->exec('ALTER TABLE sys_user DROP INDEX uk_user_name_active');
    $pdo->exec("INSERT INTO sys_user (user_name, nick_name, del_flag) VALUES ('admin', 'fixture', '0')");
    $duplicateId = (int) $pdo->lastInsertId();
    try {
        $upgrades->upgrade();
        throw new LogicException('重复账号应阻止唯一索引升级');
    } catch (BusinessException $exception) {
        check(str_contains($exception->getMessage(), '重复的有效用户名'), '重复有效账号时返回可处理的业务提示');
    }
    check((int) $pdo->query("SELECT COUNT(*) FROM ruoyi_migration WHERE version = '20261004_integrity'")->fetchColumn() === 0,
        '失败升级不写入成功版本');
    $pdo->exec('DELETE FROM sys_user WHERE user_id = ' . $duplicateId);
    check($upgrades->upgrade() === ['20261004_integrity'], '清理重复账号后可重试未完成版本');

    $lock = 'ruoyi_upgrade_' . substr(hash('sha256', $database), 0, 32);
    $statement = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $statement->execute([$lock]);
    check((int) $statement->fetchColumn() === 1, '测试连接获取升级互斥锁');
    try {
        $upgrades->upgrade();
        throw new LogicException('持锁期间应拒绝并发升级');
    } catch (BusinessException $exception) {
        check(str_contains($exception->getMessage(), '其他进程正在升级'), '第二个连接不能并发执行升级');
    } finally {
        $statement = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $statement->execute([$lock]);
    }
    check($upgrades->upgrade() === [], '升级入口可重复执行且不重复写入版本');

    // 普通编辑和专用状态接口都必须拒绝停用内置模块。
    $operator = SysUser::find(1);
    $modules = new ModuleService();
    $systemId = (int) Db::name('sys_module')->where('module_code', 'system')->value('module_id');
    foreach ([
        fn () => $modules->update(['module_id' => $systemId, 'status' => 1], $operator),
        fn () => $modules->changeStatus($systemId, '1', $operator),
    ] as $disableSystem) {
        try {
            $disableSystem();
            throw new LogicException('内置系统模块不应被停用');
        } catch (BusinessException $exception) {
            check($exception->getMessage() === '内置系统模块不能停用', '停用系统模块的请求被拒绝');
        }
    }
    check((string) $modules->detail($systemId)['status'] === '0', '停用请求失败后系统模块仍可用');

    // 选择业务模块的父菜单后，生成的页面和所有按钮应跟随父菜单归属。
    $moduleId = Db::name('sys_module')->insertGetId(['module_name' => '业务测试', 'module_code' => 'review_module']);
    $parentMenuId = Db::name('sys_menu')->insertGetId([
        'menu_name' => '业务目录', 'menu_type' => 'M', 'module_id' => $moduleId,
    ]);
    $pdo->exec('CREATE TABLE review_menu_fixture (id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY)');
    $generator = new GenService();
    $generator->importTables('review_menu_fixture', 'admin');
    $table = GenTable::where('table_name', 'review_menu_fixture')->findOrFail();
    $table->save(['options' => json_encode(['parentMenuId' => $parentMenuId], JSON_THROW_ON_ERROR)]);
    $pdo->exec($generator->preview((int) $table->table_id)['sql/menu.sql.vm']);
    $menus = Db::name('sys_menu')->whereLike('perms', '%:fixture:%')->select()->toArray();
    check(count($menus) === 5 && array_unique(array_map('intval', array_column($menus, 'module_id'))) === [(int) $moduleId],
        'MySQL 生成的菜单和按钮继承父菜单的业务模块');
    $page = array_values(array_filter($menus, static fn (array $menu): bool => $menu['menu_type'] === 'C'))[0];
    check((int) $page['parent_id'] === (int) $parentMenuId, '生成页面保持所选上级菜单');
} catch (Throwable $exception) {
    fwrite(STDERR, "FAIL: {$exception->getMessage()}\n{$exception->getTraceAsString()}\n");
    $exit = 1;
} finally {
    // 数据库名始终由脚本自身生成，清理范围限定为本次测试库。
    $pdo->exec("DROP DATABASE IF EXISTS `{$database}`");
}
exit($exit);
