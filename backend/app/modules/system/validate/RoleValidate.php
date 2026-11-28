<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use think\Validate;

/**
 * 角色管理
 */
class RoleValidate extends Validate
{
    protected $rule = [
        'role_id'   => 'require|integer|gt:0',
        'role_name' => 'require|max:30',
        'role_key'  => 'require|max:100|alphaDash',
        'role_sort' => 'require|integer',
        'status'    => 'require|in:0,1',
    ];

    protected $message = [
        'role_id.require'   => '角色编号不能为空',
        'role_name.require' => '角色名称不能为空',
        'role_key.require'  => '权限字符不能为空',
        'role_key.alphaDash'=> '权限字符只能包含字母、数字、下划线和破折号',
        'role_sort.require' => '显示顺序不能为空',
        'status.require'    => '状态不能为空',
        'status.in'         => '状态必须为 0 或 1',
    ];

    public function sceneAdd()
    {
        return $this->only(['role_name', 'role_key', 'role_sort', 'status']);
    }

    public function sceneEdit()
    {
        return $this->only(['role_id', 'role_name', 'role_key', 'role_sort', 'status']);
    }

    public function sceneChangeStatus()
    {
        return $this->only(['role_id', 'status']);
    }
}
