<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use think\Validate;

/**
 * 参数配置
 */
class ConfigValidate extends Validate
{
    protected $rule = [
        'config_id'    => 'require|integer|gt:0',
        'config_name'  => 'require|max:100',
        'config_key'   => 'require|max:100',
        'config_value' => 'require',
        'config_type'  => 'in:Y,N',
    ];

    protected $message = [
        'config_id.require'    => '参数主键不能为空',
        'config_name.require'  => '参数名称不能为空',
        'config_key.require'   => '参数键名不能为空',
        'config_value.require' => '参数键值不能为空',
        'config_type.in'       => '系统内置标识不正确',
    ];

    public function sceneAdd()
    {
        return $this->only(['config_name', 'config_key', 'config_value', 'config_type']);
    }

    public function sceneEdit()
    {
        return $this->only(['config_id', 'config_name', 'config_key', 'config_value', 'config_type']);
    }
}
