<?php
declare(strict_types=1);

namespace app\modules\auth\service;

use app\infrastructure\http\AddressUtils;
use app\modules\auth\service\CaptchaService;
use app\modules\system\security\LoginGuard;
use app\modules\system\security\Password;
use app\modules\system\security\TokenService;
use app\modules\system\support\MenuBuilder;
use app\modules\system\security\PermissionService;
use app\core\BaseService;
use app\infrastructure\logging\model\SysLogininfor;
use app\modules\system\model\SysConfig;
use app\modules\system\model\SysRole;
use app\modules\system\model\SysUser;
use app\modules\system\service\ModuleService;
use think\facade\Db;
use think\facade\Request;

class AuthService extends BaseService
{
    /**
     * 构造注入依赖；参数默认值仅方便测试/命令行直接 new，线上由容器解析。
     */
    public function __construct(
        private TokenService $tokenService = new TokenService(),
        private CaptchaService $captchaService = new CaptchaService(),
        private PermissionService $permissionService = new PermissionService(),
        private MenuBuilder $menuBuilder = new MenuBuilder(),
        private ModuleService $moduleService = new ModuleService(),
    ) {
    }

    public function captchaImage(): array
    {
        if (!$this->captchaService->enabled()) {
            return [
                'code' => 200,
                'msg' => '操作成功',
                'captchaEnabled' => false,
            ];
        }
        $data = $this->captchaService->create();
        return [
            'code' => 200,
            'msg' => '操作成功',
            'captchaEnabled' => true,
            'uuid' => $data['uuid'],
            'img' => $data['img'],
        ];
    }

    public function login(array $data): array
    {
        $username = trim((string) ($data['username'] ?? $data['user_name'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $code = isset($data['code']) ? (string) $data['code'] : null;
        $uuid = isset($data['uuid']) ? (string) $data['uuid'] : null;

        try {
            LoginGuard::assertAllowed($username);
        } catch (\Throwable $e) {
            $this->recordLogin($username, '1', $e->getMessage());
            return ['ok' => false, 'msg' => $e->getMessage()];
        }

        if (!$this->captchaService->validate($uuid, $code)) {
            LoginGuard::onCaptchaFailure();
            $this->recordLogin($username, '1', '验证码错误');
            return ['ok' => false, 'msg' => '验证码错误'];
        }

        $user = SysUser::with(['roles', 'posts', 'dept'])
            ->where('user_name', $username)
            ->where('del_flag', '0')
            ->find();
        if (!$user) {
            LoginGuard::onFailure($username);
            $this->recordLogin($username, '1', '用户不存在');
            return ['ok' => false, 'msg' => '用户不存在/密码错误'];
        }
        if ($user->status !== '0') {
            LoginGuard::onFailure($username);
            $this->recordLogin($username, '1', '用户已停用');
            return ['ok' => false, 'msg' => '对不起，您的账号已停用'];
        }
        if (!Password::check($password, (string) $user->getData('password'))) {
            LoginGuard::onFailure($username);
            $this->recordLogin($username, '1', '密码错误');
            return ['ok' => false, 'msg' => '用户不存在/密码错误'];
        }

        $envDefaultPassword = (string) config('ruoyi.user_password_default', 'admin123');
        $appEnv = (string) config('ruoyi.app_env', 'local');
        $isEnvDefault = $envDefaultPassword !== '' && hash_equals($envDefaultPassword, $password);
        if (!in_array($appEnv, ['local', 'testing'], true) && $isEnvDefault) {
            $this->recordLogin($username, '1', '默认密码必须先重置');
            return ['ok' => false, 'msg' => '账号使用默认密码，请联系管理员重置'];
        }

        // 仅当登录密码等于系统初始密码（默认 123456）时提示修改
        $initPassword = (string) (SysConfig::where('config_key', 'sys.user.initPassword')->value('config_value') ?: '123456');
        $initHintOn = (string) (SysConfig::where('config_key', 'sys.account.initPasswordModify')->value('config_value') ?: '1') === '1';
        $isDefaultModifyPwd = $initHintOn && $initPassword !== '' && hash_equals($initPassword, $password);

        // 先落库登录信息，成功后再签发令牌，避免缓存已改而客户端未拿到 token
        $user->login_ip = Request::ip();
        $user->login_date = date('Y-m-d H:i:s');
        try {
            if ($user->save() === false) {
                $this->recordLogin($username, '1', '更新登录信息失败');
                return ['ok' => false, 'msg' => '登录失败，请稍后重试'];
            }
        } catch (\Throwable $e) {
            $this->recordLogin($username, '1', '更新登录信息失败');
            return ['ok' => false, 'msg' => '登录失败，请稍后重试'];
        }

        try {
            $tokens = $this->tokenService->createToken($user, $isDefaultModifyPwd);
        } catch (\Throwable $e) {
            $this->recordLogin($username, '1', '签发令牌失败：' . $e->getMessage());
            return ['ok' => false, 'msg' => '登录失败，请稍后重试'];
        }
        LoginGuard::onSuccess($username);
        $this->recordLogin($username, '0', '登录成功');

        return [
            'ok' => true,
            'token' => $tokens['token'],
            'refreshToken' => $tokens['refreshToken'],
            'expiresIn' => $tokens['expiresIn'],
        ];
    }

    public function refresh(string $refreshToken): array
    {
        $tokens = $this->tokenService->refresh($refreshToken);
        if (!$tokens) {
            return ['ok' => false, 'msg' => '刷新令牌无效或已过期'];
        }
        return [
            'ok' => true,
            'token' => $tokens['token'],
            'refreshToken' => $tokens['refreshToken'],
            'expiresIn' => $tokens['expiresIn'],
        ];
    }

    public function logout(?string $token): void
    {
        $this->tokenService->delLoginUser($token);
    }

    public function getInfo(SysUser $user, ?array $loginUser = null): array
    {
        $roles = $this->permissionService->getRolePermission($user);
        $permissions = $this->permissionService->getMenuPermission($user);
        $isDefaultModifyPwd = is_array($loginUser) && array_key_exists('is_default_modify_pwd', $loginUser)
            ? (bool) $loginUser['is_default_modify_pwd']
            : false;

        $pwdExpireDays = (int) (SysConfig::where('config_key', 'sys.account.passwordValidateDays')->value('config_value') ?: 0);
        $isPasswordExpired = false;
        if ($pwdExpireDays > 0 && $user->pwd_update_date) {
            $isPasswordExpired = strtotime((string) $user->pwd_update_date) < strtotime("-{$pwdExpireDays} days");
        }
        $chrtype = (string) (SysConfig::where('config_key', 'sys.account.chrtype')->value('config_value') ?: '0');

        return [
            'code' => 200,
            'msg' => '操作成功',
            'user' => $user->hidden(['password'])->toArray(),
            'roles' => $roles,
            'permissions' => $permissions,
            'isDefaultModifyPwd' => $isDefaultModifyPwd,
            'isPasswordExpired' => $isPasswordExpired,
            'pwdChrtype' => $chrtype,
        ];
    }

    public function getRouters(SysUser $user, ?string $moduleKey = null): array
    {
        $module = $this->moduleService->resolveModule($moduleKey, $user);
        $moduleId = $module ? (int) $module['module_id'] : null;
        return [
            'code' => 200,
            'msg' => '操作成功',
            'data' => $this->menuBuilder->buildMenus($user, $moduleId),
            'module' => $module,
        ];
    }

    /** 当前用户可切换的业务模块列表 */
    public function getModules(SysUser $user): array
    {
        return [
            'code' => 200,
            'msg' => '操作成功',
            'data' => $this->moduleService->accessibleForUser($user),
        ];
    }

    public function register(array $data): array
    {
        $enabled = SysConfig::where('config_key', 'sys.account.registerUser')->value('config_value');
        if (!filter_var($enabled, FILTER_VALIDATE_BOOLEAN)) {
            return ['ok' => false, 'msg' => '当前系统没有开启注册功能！'];
        }
        $username = trim((string) ($data['username'] ?? $data['user_name'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $code = isset($data['code']) ? (string) $data['code'] : null;
        $uuid = isset($data['uuid']) ? (string) $data['uuid'] : null;

        if (!$this->captchaService->validate($uuid, $code)) {
            return ['ok' => false, 'msg' => '验证码错误'];
        }
        if (SysUser::where('user_name', $username)->where('del_flag', '0')->find()) {
            return ['ok' => false, 'msg' => '保存用户失败，注册账号已存在'];
        }
        try {
            Password::assertStrong($password);
        } catch (\InvalidArgumentException $e) {
            return ['ok' => false, 'msg' => $e->getMessage()];
        }
        $roleId = SysRole::where('role_key', 'common')->where('status', '0')->where('del_flag', '0')->value('role_id');
        if (!$roleId) {
            return ['ok' => false, 'msg' => '注册失败：未配置可用的普通角色'];
        }

        Db::startTrans();
        try {
            $user = new SysUser();
            $user->user_name = $username;
            $user->nick_name = $username;
            $user->password = $password;
            $user->pwd_update_date = date('Y-m-d H:i:s');
            $user->create_by = $username;
            $user->del_flag = '0';
            $user->status = '0';
            $user->save();
            Db::name('sys_user_role')->insert(['user_id' => $user->user_id, 'role_id' => (int) $roleId]);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollback();
            $msg = $e->getMessage();
            if (str_contains($msg, 'uk_user_name_active') || str_contains($msg, 'Duplicate entry')) {
                return ['ok' => false, 'msg' => '保存用户失败，注册账号已存在'];
            }
            return ['ok' => false, 'msg' => '注册失败'];
        }
        return ['ok' => true, 'msg' => '注册成功'];
    }

    private function recordLogin(string $username, string $status, string $msg): void
    {
        $ip = (string) Request::ip();
        $ua = AddressUtils::parseUserAgent(Request::header('user-agent'));
        SysLogininfor::create([
            'user_name'      => $username,
            'ipaddr'         => AddressUtils::normalizeIp($ip),
            'login_location' => AddressUtils::getRealAddressByIP($ip),
            'browser'        => $ua['browser'],
            'os'             => $ua['os'],
            'status'         => $status,
            'msg'            => $msg,
            'login_time'     => date('Y-m-d H:i:s'),
        ]);
    }
}
