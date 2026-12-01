<?php
declare(strict_types=1);

namespace app\modules\auth\controller;

use app\modules\system\security\Password;
use app\modules\system\security\TokenService;
use app\core\http\response\AjaxResult;
use app\common\utils\CamelCase;
use app\core\BaseController;
use app\modules\auth\service\AuthService;
use app\modules\auth\validate\AuthValidate;
use think\App;

class AuthController extends BaseController
{
    public function __construct(
        App $app,
        protected AuthService $authService,
        protected TokenService $tokenService,
    ) {
        parent::__construct($app);
    }

    public function captchaImage()
    {
        // 不做字段名再转换，保证 captchaEnabled / img / uuid 原样返回给若依前端
        return AjaxResult::rawExact($this->authService->captchaImage());
    }

    public function login()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        // 兼容 user_name 字段
        if (empty($data['username']) && !empty($data['user_name'])) {
            $data['username'] = $data['user_name'];
        }
        $this->validate($data, AuthValidate::class . '.login');
        $result = $this->authService->login($data);
        if (!($result['ok'] ?? false)) {
            return $this->error($result['msg'] ?? '登录失败');
        }
        return $this->raw([
            'code' => 200,
            'msg' => '操作成功',
            'token' => $result['token'],
            'refreshToken' => $result['refreshToken'],
            'expiresIn' => $result['expiresIn'],
        ]);
    }

    public function refresh()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $refreshToken = (string) ($data['refresh_token'] ?? $data['refreshToken'] ?? '');
        $this->validate(['refresh_token' => $refreshToken], AuthValidate::class . '.refresh');
        $result = $this->authService->refresh($refreshToken);
        if (!($result['ok'] ?? false)) {
            return $this->error($result['msg'] ?? '刷新失败', 401);
        }
        return $this->raw([
            'code' => 200,
            'msg' => '操作成功',
            'token' => $result['token'],
            'refreshToken' => $result['refreshToken'],
            'expiresIn' => $result['expiresIn'],
        ]);
    }

    public function logout()
    {
        $this->authService->logout($this->tokenService->getTokenFromRequest());
        return $this->success();
    }

    public function getInfo()
    {
        $user = $this->getAuthUser();
        return $this->raw($this->authService->getInfo($user, $this->getLoginUser()));
    }

    public function getRouters()
    {
        $moduleKey = (string) (
            $this->request->param('moduleCode')
            ?: $this->request->param('moduleId')
            ?: $this->request->header('X-Module-Code', '')
        );
        return $this->raw($this->authService->getRouters($this->getAuthUser(), $moduleKey !== '' ? $moduleKey : null));
    }

    public function getModules()
    {
        return $this->raw($this->authService->getModules($this->getAuthUser()));
    }

    public function register()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        if (empty($data['username']) && !empty($data['user_name'])) {
            $data['username'] = $data['user_name'];
        }
        $this->validate($data, AuthValidate::class . '.register');
        $result = $this->authService->register($data);
        if (!($result['ok'] ?? false)) {
            return $this->error($result['msg'] ?? '注册失败');
        }
        return $this->success($result['msg'] ?? '注册成功');
    }

    public function unlockScreen()
    {
        $user = $this->getAuthUser();
        $password = (string) $this->request->post('password', '');
        if (!Password::check($password, (string) $user->getData('password'))) {
            return $this->error('密码错误');
        }
        return $this->success();
    }
}
