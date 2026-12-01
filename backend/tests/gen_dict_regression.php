<?php
declare(strict_types=1);

// SQLite 内存库；不访问业务数据。
require __DIR__ . '/bootstrap.php';

use app\modules\generator\support\GenCodeBuilder;
use app\modules\generator\model\GenTable;
use app\modules\generator\model\GenTableColumn;
use app\modules\generator\service\GenService;
use app\modules\system\controller\DictController;
use app\modules\system\model\SysUser;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-gen-dict-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'review', 'connections' => ['review' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'review', 'stores' => ['review' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    Db::execute('CREATE TABLE gen_table (
        table_id INTEGER PRIMARY KEY AUTOINCREMENT, table_name TEXT, table_comment TEXT, class_name TEXT,
        tpl_category TEXT, tpl_web_type TEXT, package_name TEXT, module_name TEXT, business_name TEXT,
        function_name TEXT, function_author TEXT, gen_type TEXT, gen_path TEXT, options TEXT, remark TEXT,
        create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT
    )');
    Db::execute('CREATE TABLE gen_table_column (
        column_id INTEGER PRIMARY KEY AUTOINCREMENT, table_id INTEGER, column_name TEXT, column_comment TEXT,
        column_type TEXT, java_type TEXT, java_field TEXT, is_pk TEXT, is_increment TEXT, is_required TEXT,
        is_insert TEXT, is_edit TEXT, is_list TEXT, is_query TEXT, query_type TEXT, html_type TEXT,
        dict_type TEXT, sort INTEGER, create_by TEXT, update_by TEXT, create_time TEXT, update_time TEXT
    )');
    Db::execute('CREATE TABLE sys_dict_type (
        dict_id INTEGER PRIMARY KEY AUTOINCREMENT, dict_name TEXT, dict_type TEXT, status TEXT, remark TEXT,
        create_by TEXT, create_time TEXT, update_by TEXT, update_time TEXT
    )');
    Db::execute('CREATE TABLE sys_dict_data (
        dict_code INTEGER PRIMARY KEY AUTOINCREMENT, dict_sort INTEGER, dict_label TEXT, dict_value TEXT,
        dict_type TEXT, css_class TEXT, list_class TEXT, is_default TEXT, status TEXT, remark TEXT,
        create_by TEXT, create_time TEXT, update_by TEXT, update_time TEXT
    )');

    Db::name('gen_table')->insert([
        'table_id' => 1, 'table_name' => 'table_a', 'class_name' => 'TableA', 'module_name' => 'biz',
        'business_name' => 'a', 'function_name' => 'A', 'function_author' => 't',
    ]);
    Db::name('gen_table')->insert([
        'table_id' => 2, 'table_name' => 'table_b', 'class_name' => 'TableB', 'module_name' => 'biz',
        'business_name' => 'b', 'function_name' => 'B', 'function_author' => 't',
    ]);
    Db::name('gen_table_column')->insert([
        'column_id' => 11, 'table_id' => 1, 'column_name' => 'a_id', 'column_comment' => 'A PK',
        'java_type' => 'int', 'java_field' => 'aId', 'is_pk' => '1', 'is_list' => '1',
    ]);
    Db::name('gen_table_column')->insert([
        'column_id' => 22, 'table_id' => 2, 'column_name' => 'b_title', 'column_comment' => 'B Title',
        'java_type' => 'string', 'java_field' => 'bTitle', 'is_pk' => '0', 'is_list' => '1', 'is_edit' => '1',
    ]);

    (new GenService())->update([
        'table_id' => 1,
        'columns' => [
            ['column_id' => 22, 'column_comment' => 'Hacked From Table A'],
            ['column_id' => 11, 'column_comment' => 'A PK Updated'],
        ],
    ], 'admin-fixture');
    check(Db::name('gen_table_column')->where('column_id', 22)->value('column_comment') === 'B Title',
        '编辑表 A 不能修改表 B 的字段配置');
    check(Db::name('gen_table_column')->where('column_id', 11)->value('column_comment') === 'A PK Updated',
        '同表字段配置可正常更新');

    $table = new GenTable([
        'table_name' => 'quote_item', 'class_name' => 'QuoteItem', 'module_name' => 'biz',
        'business_name' => 'quote', 'function_name' => "O'Reilly客户", 'function_author' => 'tester',
    ]);
    $table->setRelation('columns', new think\model\Collection([
        new GenTableColumn([
            'column_name' => 'item_id', 'java_field' => 'itemId', 'java_type' => 'int', 'is_pk' => '1',
            'is_list' => '1', 'is_query' => '0', 'is_insert' => '0', 'is_edit' => '0', 'column_comment' => 'ID',
        ]),
        new GenTableColumn([
            'column_name' => 'title', 'java_field' => 'title', 'java_type' => 'string',
            'column_comment' => '称谓"别名"', 'html_type' => 'input', 'is_pk' => '0', 'is_required' => '1',
            'is_list' => '1', 'is_query' => '1', 'is_insert' => '1', 'is_edit' => '1',
        ]),
    ]));
    $preview = (new GenCodeBuilder($table))->preview();
    $sql = $preview['sql/menu.sql.vm'] ?? '';
    $vue = $preview['vue/index.vue.vm'] ?? '';
    $php = $preview['php/controller.php.vm'] ?? '';
    check(str_contains($sql, "VALUES ('O''Reilly客户'")
        && !str_contains($sql, "VALUES ('O'Reilly客户'"), '菜单 SQL 正确转义单引号函数名');
    check(str_contains($vue, 'label="称谓&quot;别名&quot;"')
        || str_contains($vue, "label=\"称谓&#039;别名&#039;\""), 'Vue 属性转义字段描述中的双引号');
    check(str_contains($vue, 'message: "称谓\\"别名\\"不能为空"')
        || str_contains($vue, 'message: "称谓\"别名\"不能为空"'), 'JS 校验文案转义字段描述中的双引号');
    check(str_contains($php, "error('O\\'Reilly客户不存在')"), 'PHP 错误文案转义单引号函数名');

    Db::name('sys_dict_type')->insert([
        'dict_id' => 1, 'dict_name' => '状态', 'dict_type' => 'sys_old_status', 'status' => '0',
    ]);
    Db::name('sys_dict_data')->insert([
        'dict_code' => 1, 'dict_sort' => 1, 'dict_label' => '正常', 'dict_value' => '0',
        'dict_type' => 'sys_old_status', 'status' => '0',
    ]);
    Db::execute('CREATE TRIGGER fail_dict_data_update BEFORE UPDATE ON sys_dict_data
        BEGIN SELECT RAISE(ABORT, \'simulated dict_data failure\'); END');

    $admin = new SysUser(['user_id' => 1, 'user_name' => 'admin-fixture']);
    $request = (new think\Request())->withHeader(['content-type' => 'application/json']);
    $request->setMethod('PUT');
    $request->withInput(json_encode([
        'dictId' => 1, 'dictName' => '状态', 'dictType' => 'sys_new_status', 'status' => '0',
    ], JSON_THROW_ON_ERROR));
    $request->authUser = $admin;
    $app->instance('request', $request);
    $resp = json_decode($app->make(DictController::class, [], true)->typeEdit()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    check(($resp['code'] ?? 0) !== 200, '字典数据更新失败时类型编辑返回错误');
    check(Db::name('sys_dict_type')->where('dict_id', 1)->value('dict_type') === 'sys_old_status',
        '第二步失败时字典类型改名回滚');
    check(Db::name('sys_dict_data')->where('dict_code', 1)->value('dict_type') === 'sys_old_status',
        '第二步失败时字典数据仍保留旧类型且与类型一致');

    Db::execute('DROP TRIGGER fail_dict_data_update');
    $request->withInput(json_encode([
        'dictId' => 1, 'dictName' => '状态', 'dictType' => 'sys_new_status', 'status' => '0',
    ], JSON_THROW_ON_ERROR));
    $app->instance('request', $request);
    $resp = json_decode($app->make(DictController::class, [], true)->typeEdit()->getContent(), true, 512, JSON_THROW_ON_ERROR);
    check(($resp['code'] ?? 0) === 200, '去掉故障后字典类型改名成功');
    check(Db::name('sys_dict_type')->where('dict_id', 1)->value('dict_type') === 'sys_new_status'
        && Db::name('sys_dict_data')->where('dict_code', 1)->value('dict_type') === 'sys_new_status',
        '字典类型与数据同步改名');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
