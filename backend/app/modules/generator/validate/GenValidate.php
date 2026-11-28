<?php
declare(strict_types=1);

namespace app\modules\generator\validate;

use think\Validate;

class GenValidate extends Validate
{
    protected $rule = [
        'table_id'      => 'require|integer|gt:0',
        'table_name'    => 'require|max:200',
        'table_comment' => 'max:500',
        'class_name'    => 'require|max:100',
        'module_name'   => 'require|max:30',
        'business_name' => 'require|max:30',
        'function_name' => 'require|max:50',
    ];

    protected $message = [
        'table_id.require'      => '表编号不能为空',
        'table_name.require'    => '表名称不能为空',
        'class_name.require'    => '实体类名称不能为空',
        'module_name.require'   => '生成模块名不能为空',
        'business_name.require' => '生成业务名不能为空',
        'function_name.require' => '生成功能名不能为空',
    ];

    protected $scene = [
        'edit' => ['table_id', 'table_name', 'table_comment', 'class_name', 'module_name', 'business_name', 'function_name'],
    ];
}
