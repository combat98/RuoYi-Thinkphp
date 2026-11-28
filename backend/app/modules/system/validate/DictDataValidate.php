<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use app\modules\system\model\SysDictData;
use app\modules\system\model\SysDictType;
use think\Validate;

/** 字典数据校验，限制字段长度、枚举及同类型内的数据键值。 */
class DictDataValidate extends Validate
{
    protected $rule = [
        'dict_code' => 'require|integer|gt:0',
        'dict_sort' => 'require|integer|egt:0',
        'dict_label' => 'require|string|max:100',
        'dict_type' => 'require|string|max:100|checkType',
        'dict_value' => 'require|string|max:100|checkValue',
        'css_class' => 'string|max:100',
        'list_class' => 'string|max:100',
        'is_default' => 'in:Y,N',
        'status' => 'in:0,1',
        'remark' => 'string|max:500',
    ];

    protected $message = [
        'dict_code' => '字典数据编号必须为正整数',
        'dict_sort' => '字典排序必须为非负整数',
        'dict_label.require' => '数据标签不能为空',
        'dict_label.max' => '数据标签不能超过100个字符',
        'dict_value.require' => '数据键值不能为空',
        'dict_value.max' => '数据键值不能超过100个字符',
        'dict_type.require' => '字典类型不能为空',
        'dict_type.max' => '字典类型不能超过100个字符',
        'is_default' => '默认标识只能为Y或N',
        'status' => '字典状态不正确',
        'css_class' => '样式属性不能超过100个字符',
        'list_class' => '回显样式不能超过100个字符',
        'remark' => '备注不能超过500个字符',
    ];

    public function sceneAdd()
    {
        return $this->only([
            'dict_sort', 'dict_label', 'dict_value', 'dict_type',
            'css_class', 'list_class', 'is_default', 'status', 'remark',
        ]);
    }

    public function sceneEdit()
    {
        return $this->only([
            'dict_code', 'dict_sort', 'dict_label', 'dict_value', 'dict_type',
            'css_class', 'list_class', 'is_default', 'status', 'remark',
        ]);
    }

    /** 字典数据必须指向真实类型，避免创建无法在后台归类的孤立数据。 */
    protected function checkType($value): bool|string
    {
        return SysDictType::where('dict_type', $value)->find() ? true : '字典类型不存在';
    }

    protected function checkValue($value, $rule, array $data): bool|string
    {
        return SysDictData::where('dict_type', $data['dict_type'] ?? '')
            ->where('dict_value', $value)
            ->where('dict_code', '<>', (int) ($data['dict_code'] ?? 0))
            ->find() ? '该字典类型下的数据键值已存在' : true;
    }
}
