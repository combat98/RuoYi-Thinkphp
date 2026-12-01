<?php
declare(strict_types=1);

require __DIR__ . '/bootstrap.php';

use app\modules\system\support\MenuBuilder;
use app\modules\system\security\PermissionService;
use app\modules\system\model\SysModule;
use app\modules\system\model\SysUser;
use app\modules\system\service\ModuleService;
use think\facade\Db;

/**
 * 业务模块过滤回归：依赖当前配置库已执行 20261128_sys_module 升级。
 * 未安装模块表时跳过，适用于当前配置的数据库。
 */
function check(bool $ok, string $msg): void
{
    if (!$ok) {
        throw new RuntimeException($msg);
    }
    echo "PASS: {$msg}\n";
}

$app = new think\App(dirname(__DIR__));
$app->initialize();

try {
    $tables = Db::connect()->getFields('sys_module');
} catch (Throwable $e) {
    echo "SKIP: 无法检查 sys_module（" . $e->getMessage() . "）\n";
    exit(0);
}
if ($tables === []) {
    echo "SKIP: 未安装 sys_module，请先执行数据库升级。\n";
    exit(0);
}

$system = SysModule::where('module_code', 'system')->find();
check($system !== null, '存在默认系统模块');

$admin = SysUser::with(['roles'])->where('user_name', 'admin')->where('del_flag', '0')->find();
if ($admin === null) {
    echo "SKIP: 无 admin 用户，跳过权限过滤断言。\n";
    exit(0);
}

$service = new ModuleService();
$accessible = $service->accessibleForUser($admin);
$codes = array_column($accessible, 'module_code');
check($accessible !== [] && in_array('system', $codes, true), '管理员可访问系统模块');

$resolved = $service->resolveModule('system', $admin);
check((int) ($resolved['module_id'] ?? 0) === (int) $system->module_id, '可按编码解析当前模块');

$menus = (new PermissionService())->getMenuList($admin, (int) $system->module_id);
check($menus !== [], '按系统模块过滤后仍有菜单');

$routers = (new MenuBuilder())->buildMenus($admin, (int) $system->module_id);
check(is_array($routers) && $routers !== [], '可构建模块路由树');

echo "OK module regression\n";
