<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use app\modules\system\security\Password;
use think\Validate;

/**
 * 用户管理 / 个人中心
 */
class UserValidate extends Validate
{
    protected $rule = [
        'user_id'       => 'require|integer|gt:0',
        'user_name'     => 'require|length:2,30',
        'nick_name'     => 'require|max:30',
        'password'      => 'require|length:5,20|checkPasswordStrong',
        'old_password'  => 'require',
        'new_password'  => 'require|length:5,20|checkPasswordStrong',
        'email'         => 'email',
        'phonenumber'   => 'mobile',
        'status'        => 'require|in:0,1',
        'sex'           => 'in:0,1,2',
    ];

    protected $message = [
        'user_id.require'      => '用户编号不能为空',
        'user_name.require'    => '用户名不能为空',
        'user_name.length'     => '用户名长度必须介于 2 和 30 之间',
        'nick_name.require'    => '用户昵称不能为空',
        'password.require'     => '用户密码不能为空',
        'password.length'      => '用户密码长度必须介于 5 和 20 之间',
        'old_password.require' => '旧密码不能为空',
        'new_password.require' => '新密码不能为空',
        'new_password.length'  => '用户密码长度必须介于 5 和 20 之间',
        'email.email'          => '邮箱格式不正确',
        'phonenumber.mobile'   => '手机号码格式不正确',
        'status.require'       => '状态不能为空',
        'status.in'            => '状态必须为 0 或 1',
    ];

    protected function checkPasswordStrong($value): bool|string
    {
        try {
            Password::assertStrong((string) $value);
            return true;
        } catch (\InvalidArgumentException $e) {
            return $e->getMessage();
        }
    }

    public function sceneAdd()
    {
        return $this->only(['user_name', 'nick_name', 'password', 'email', 'phonenumber', 'status', 'sex'])
            ->remove('password', 'require');
    }

    public function sceneEdit()
    {
        return $this->only(['user_id', 'nick_name', 'email', 'phonenumber', 'status', 'sex']);
    }

    public function sceneResetPwd()
    {
        return $this->only(['user_id', 'password']);
    }

    public function sceneChangeStatus()
    {
        return $this->only(['user_id', 'status']);
    }

    public function sceneUpdatePwd()
    {
        return $this->only(['old_password', 'new_password']);
    }

    public function sceneUpdateProfile()
    {
        return $this->only(['nick_name', 'email', 'phonenumber', 'sex']);
    }
}
