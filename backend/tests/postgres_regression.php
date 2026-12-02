<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use app\infrastructure\database\PostgresCatalog;
use app\infrastructure\database\PostgresConnection;
use app\core\exception\BusinessException;
use app\modules\generator\service\GenService;
use app\modules\system\model\SysUser;
use app\modules\system\service\NoticeService;
use app\infrastructure\database\SchemaUpgradeService;
use app\modules\system\service\UserService;
use think\facade\Db;

$dsn = getenv('RUOYI_TEST_PGSQL_DSN');
if (!$dsn) {
    echo "SKIP: 未配置 RUOYI_TEST_PGSQL_DSN，PostgreSQL 集成回归未执行。\n";
    exit(0);
}

/** 检查 PostgreSQL 上的数据库行为，失败即交由统一测试入口报告。 */
function check(bool $ok, string $message): void
{
    if (!$ok) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
}

/** 验证升级失败时仍返回业务可处理的原因。 */
function rejectsUpgrade(SchemaUpgradeService $service, string $message): void
{
    try {
        $service->upgrade();
    } catch (BusinessException $exception) {
        check(str_contains($exception->getMessage(), $message), $message);
        return;
    }
    throw new RuntimeException('升级应当拒绝：' . $message);
}

// 只在显式配置的测试实例创建随机数据库，初始化和 DDL 均与业务库隔离。
$database = 'ruoyi_test_' . bin2hex(random_bytes(8));
$username = getenv('RUOYI_TEST_PGSQL_USER') ?: 'postgres';
$password = getenv('RUOYI_TEST_PGSQL_PASSWORD') ?: '';
$adminPdo = new PDO($dsn . ';dbname=postgres', $username, $password);
$testDsn = $dsn . ';dbname=' . $database;
$adminPdo->exec('CREATE DATABASE ' . $database);
$exit = 0;
try {
    $schema = file_get_contents(dirname(__DIR__) . '/sql/ruoyi_postgresql.sql');
    if ($schema === false) {
        throw new RuntimeException('读取 PostgreSQL 初始化脚本失败');
    }
    $pdo = new PDO($testDsn, $username, $password);
    $pdo->exec($schema);

    $app = new think\App(dirname(__DIR__));
    $app->initialize();
    $app->config->set(['default' => 'pgsql_test', 'connections' => ['pgsql_test' => [
        'type' => PostgresConnection::class,
        'dsn' => $testDsn,
        'database' => $database,
        'username' => $username,
        'password' => $password,
        'prefix' => '',
        'fields_cache' => false,
    ]]], 'database');

    $upgrade = new SchemaUpgradeService();
    $pdo->beginTransaction();
    try {
        $pdo->query("SELECT pg_advisory_xact_lock(hashtext('ruoyi:schema-upgrade'))");
        rejectsUpgrade($upgrade, '其他进程正在升级');
    } finally {
        $pdo->rollBack();
    }
    check($upgrade->upgrade() === [], '全量 SQL 已包含所有升级版本');
    check(Db::connect()->getFields('mp_user') !== [] && Db::connect()->getFields('sys_module') !== [],
        '单文件导入创建小程序与业务模块的表');
    check((int) Db::name('sys_menu')->where('perms', 'mp:user:list')->count() === 1, '小程序菜单只安装一次');
    check((int) Db::name('sys_menu')->where('perms', 'system:module:list')->value('module_id') > 0, '模块管理菜单归入系统模块');
    $pdo->exec("ALTER TABLE mp_user DROP COLUMN token_version;
        DELETE FROM ruoyi_migration WHERE version = '20261113_mp_install'");
    check($upgrade->upgrade() === ['20261113_mp_install']
        && isset(Db::connect()->getFields('mp_user')['token_version']), '小程序历史表可补齐令牌版本字段');
    $pdo->exec("DELETE FROM sys_role_menu WHERE menu_id IN (
            SELECT menu_id FROM sys_menu WHERE perms LIKE 'system:module:%'
        );
        DELETE FROM sys_menu WHERE perms LIKE 'system:module:%';
        ALTER TABLE sys_menu DROP COLUMN module_id;
        DROP TABLE sys_module;
        DELETE FROM ruoyi_migration WHERE version = '20261128_sys_module'");
    check($upgrade->upgrade() === ['20261128_sys_module'], '历史库可从全量 SQL 单独执行模块升级段');
    check((int) Db::name('sys_menu')->where('perms', 'system:module:list')->value('module_id') > 0,
        '模块升级恢复菜单归属');
    check($upgrade->upgrade() === [], '重复升级不再写入');

    // 模拟历史缺列和重复用户名，确认失败的 PostgreSQL DDL 与版本记录一起回滚。
    $pdo->exec("ALTER TABLE sys_user DROP COLUMN user_name_active;
        DELETE FROM ruoyi_migration WHERE version = '20261004_integrity';
        INSERT INTO sys_user (user_name, nick_name) VALUES ('admin', '测试重复账号')");
    rejectsUpgrade($upgrade, '存在重复的有效用户名');
    check(!isset(Db::connect()->getFields('sys_user')['user_name_active']), '失败后的 DDL 已回滚');
    $pdo->exec("DELETE FROM sys_user WHERE nick_name = '测试重复账号'");
    check($upgrade->upgrade() === ['20261004_integrity'], '修复历史重复用户名后可重新升级');

    $operator = SysUser::find(1);
    $users = new UserService();
    $users->create([
        'user_name' => 'pg_fixture', 'nick_name' => 'PG 验证', 'password' => 'Fixture_Pg_123',
        'dept_id' => 103, 'status' => '0', 'role_ids' => [2], 'post_ids' => [1],
    ], 'admin', $operator);
    [$rows, $total] = $users->list(['user_name' => 'pg_fixture'], 1, 1, $operator);
    $id = (int) ($rows[0]['user_id'] ?? 0);
    check($total === 1 && $id >= 100, '用户自增序列避开种子 ID，分页总数正确');
    check((int) Db::name('sys_user_role')->where('user_id', $id)->value('role_id') === 2, '关联表没有自增列时事务仍可写入');

    $notices = new NoticeService();
    Db::transaction(function () use ($notices): void {
        $notices->markRead(1, [1]);
        $notices->markRead(1, [1]);
        check((int) Db::name('sys_notice_read')->where('user_id', 1)->count() === 1, '事务内重复标记公告已读保持幂等');
    });
    [$top] = $notices->listTop(1);
    check(in_array(true, array_column($top, 'is_read'), true), '公告列表返回已读状态');

    $generator = new GenService();
    [$tables, $total] = $generator->dbList(['table_name' => 'sys_user', 'table_comment' => '用户信息表'], 1, 1);
    check($total === 1 && $tables[0]['table_name'] === 'sys_user', '按表名和表注释查询 PostgreSQL 元数据');
    $generator->createTable('CREATE TABLE public.pg_widget (
        id bigint GENERATED BY DEFAULT AS IDENTITY PRIMARY KEY, enabled boolean NOT NULL DEFAULT true
    )', 'admin');
    [$tables, $total] = $generator->list(['table_name' => 'pg_widget'], 1, 1);
    check($total === 1, '有排序的代码生成列表仍能计算分页总数');
    $tableId = (int) $tables[0]['table_id'];
    $bundle = $generator->getInfoBundle($tableId);
    $columns = array_column($bundle['rows'], null, 'column_name');
    check($columns['id']['is_pk'] === '1' && $columns['id']['is_increment'] === '1', '导入 identity 主键');
    check($columns['enabled']['java_type'] === 'bool', '导入 PostgreSQL 布尔类型');
    $sql = $generator->preview($tableId)['sql/menu.sql.vm'] ?? '';
    check(str_contains($sql, 'RETURNING menu_id'), '菜单预览采用 PostgreSQL SQL');
    $pdo->exec($sql);
    $moduleId = (int) Db::name('sys_module')->where('module_code', 'system')->value('module_id');
    $menuModules = Db::name('sys_menu')->whereLike('perms', '%:widget:%')->column('module_id');
    check(count($menuModules) === 5 && array_unique(array_map('intval', $menuModules)) === [$moduleId],
        'PostgreSQL 生成的顶级菜单和四个按钮都归入系统模块');
    check(PostgresCatalog::status()['db'] === $database, '数据库监控能读取当前数据库连接指标');
} catch (Throwable $exception) {
    fwrite(STDERR, "FAIL: {$exception->getMessage()}\n{$exception->getTraceAsString()}\n");
    $exit = 1;
} finally {
    // FORCE 仅作用于本脚本刚创建的随机测试库及其连接。
    $adminPdo->exec('DROP DATABASE ' . $database . ' WITH (FORCE)');
}
exit($exit);
