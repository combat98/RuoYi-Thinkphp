<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use think\Validate;

/**
 * 部门管理
 */
class DeptValidate extends Validate
{
    protected $rule = [
        'dept_id'   => 'require|integer|gt:0',
        'parent_id' => 'integer|egt:0',
        'dept_name' => 'require|max:30',
        'order_num' => 'require|integer',
        'status'    => 'in:0,1',
        'email'     => 'email',
        'phone'     => 'mobile',
        'dept_ids'  => 'require',
        'order_nums'=> 'require',
    ];

    protected $message = [
        'dept_id.require'   => '部门编号不能为空',
        'dept_name.require' => '部门名称不能为空',
        'order_num.require' => '显示排序不能为空',
        'email.email'       => '邮箱格式不正确',
        'phone.mobile'      => '手机号码格式不正确',
        'dept_ids.require'  => '排序参数不正确',
        'order_nums.require'=> '排序参数不正确',
    ];

    public function sceneAdd()
    {
        return $this->only(['parent_id', 'dept_name', 'order_num', 'status', 'email', 'phone']);
    }

    public function sceneEdit()
    {
        return $this->only(['dept_id', 'parent_id', 'dept_name', 'order_num', 'status', 'email', 'phone']);
    }

    public function sceneUpdateSort()
    {
        return $this->only(['dept_ids', 'order_nums']);
    }
}
