<?php
declare(strict_types=1);

namespace app\modules\auth\validate;

use app\modules\system\security\Password;
use think\Validate;

/**
 * 登录 / 注册 / 刷新令牌
 */
class AuthValidate extends Validate
{
    protected $rule = [
        'username'      => 'require|length:2,30',
        'password'      => 'require|length:5,20|checkPasswordStrong',
        'refresh_token' => 'require',
    ];

    protected $message = [
        'username.require'      => '用户/密码必须填写',
        'username.length'       => '用户名长度必须介于 2 和 30 之间',
        'password.require'      => '用户/密码必须填写',
        'password.length'       => '用户密码长度必须介于 5 和 20 之间',
        'refresh_token.require' => 'refreshToken 不能为空',
    ];

    protected $scene = [
        'login'    => ['username', 'password'],
        'register' => ['username', 'password'],
        'refresh'  => ['refresh_token'],
    ];

    protected function checkPasswordStrong($value): bool|string
    {
        // 登录仅校验长度；强度留给注册场景（通过 scene 中含此规则）
        try {
            Password::assertStrong((string) $value);
            return true;
        } catch (\InvalidArgumentException $e) {
            return $e->getMessage();
        }
    }

    public function sceneLogin()
    {
        // 登录只校验必填，长度/强度留给注册与改密
        return $this->only(['username', 'password'])
            ->remove('username', 'length')
            ->remove('password', ['length', 'checkPasswordStrong']);
    }

    public function sceneRegister()
    {
        return $this->only(['username', 'password']);
    }

    public function sceneRefresh()
    {
        return $this->only(['refresh_token']);
    }
}
