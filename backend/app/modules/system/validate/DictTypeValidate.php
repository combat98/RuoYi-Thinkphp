<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use app\modules\system\model\SysDictType;
use think\Validate;

/** 字典类型校验；类型标识是字典数据的关联键，必须合法且唯一。 */
class DictTypeValidate extends Validate
{
    protected $rule = [
        'dict_id' => 'require|integer|gt:0',
        'dict_name' => 'require|string|max:100',
        'dict_type' => 'require|string|max:100|alphaDash|checkType',
        'status' => 'in:0,1',
        'remark' => 'string|max:500',
    ];

    protected $message = [
        'dict_id' => '字典编号必须为正整数',
        'dict_name.require' => '字典名称不能为空',
        'dict_name.max' => '字典名称不能超过100个字符',
        'dict_type.require' => '字典类型不能为空',
        'dict_type.max' => '字典类型不能超过100个字符',
        'dict_type.alphaDash' => '字典类型只能包含字母、数字、下划线或短横线',
        'status' => '字典状态不正确',
        'remark' => '备注不能超过500个字符',
    ];

    public function sceneAdd()
    {
        return $this->only(['dict_name', 'dict_type', 'status', 'remark']);
    }

    public function sceneEdit()
    {
        return $this->only(['dict_id', 'dict_name', 'dict_type', 'status', 'remark']);
    }

    /** 防止类型重名导致不同字典的数据被合并。 */
    protected function checkType($value, $rule, array $data): bool|string
    {
        return SysDictType::where('dict_type', $value)->where('dict_id', '<>', (int) ($data['dict_id'] ?? 0))->find()
            ? '字典类型已存在'
            : true;
    }
}
