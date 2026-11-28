<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use app\modules\system\model\SysModule;
use think\Validate;

/** 业务模块输入校验。 */
class ModuleValidate extends Validate
{
    protected $rule = [
        'module_id'   => 'require|integer|gt:0',
        'module_name' => 'require|string|max:50|checkName',
        'module_code' => 'require|alphaDash|max:64|checkCode',
        'icon'        => 'string|max:100',
        'description' => 'string|max:500',
        'home_path'   => 'string|max:200',
        'order_num'   => 'require|integer|egt:0',
        'status'      => 'in:0,1',
        'remark'      => 'string|max:500',
    ];

    protected $message = [
        'module_id'           => '模块编号必须为正整数',
        'module_name.require' => '模块名称不能为空',
        'module_name.max'     => '模块名称不能超过50个字符',
        'module_code.require' => '模块编码不能为空',
        'module_code.alphaDash' => '模块编码只能包含字母、数字、下划线和破折号',
        'module_code.max'     => '模块编码不能超过64个字符',
        'order_num'           => '显示顺序必须为非负整数',
        'status'              => '模块状态不正确',
    ];

    public function sceneAdd()
    {
        return $this->only(['module_name', 'module_code', 'icon', 'description', 'home_path', 'order_num', 'status', 'remark']);
    }

    public function sceneEdit()
    {
        return $this->only(['module_id', 'module_name', 'module_code', 'icon', 'description', 'home_path', 'order_num', 'status', 'remark']);
    }

    public function sceneChangeStatus()
    {
        return $this->only(['module_id', 'status']);
    }

    protected function checkCode($value, $rule, array $data): bool|string
    {
        return SysModule::where('module_code', $value)
            ->where('module_id', '<>', (int) ($data['module_id'] ?? 0))
            ->find()
            ? '模块编码已存在'
            : true;
    }

    protected function checkName($value, $rule, array $data): bool|string
    {
        return SysModule::where('module_name', $value)
            ->where('module_id', '<>', (int) ($data['module_id'] ?? 0))
            ->find()
            ? '模块名称已存在'
            : true;
    }
}
