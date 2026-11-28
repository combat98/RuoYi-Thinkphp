<?php
declare(strict_types=1);

namespace app\modules\monitor\validate;

use think\Validate;

/**
 * 定时任务输入校验
 */
class JobValidate extends Validate
{
    protected $rule = [
        'job_id'          => 'require|integer|gt:0',
        'job_name'        => 'require|max:64',
        'job_group'       => 'max:64',
        'invoke_target'   => 'require|max:500',
        'cron_expression' => 'require|max:255',
        'misfire_policy'  => 'in:1,2,3',
        'concurrent'      => 'in:0,1',
        'status'          => 'in:0,1',
    ];

    protected $message = [
        'job_id.require'          => '任务编号不能为空',
        'job_name.require'        => '任务名称不能为空',
        'invoke_target.require'   => '调用目标字符串不能为空',
        'cron_expression.require' => 'cron执行表达式不能为空',
    ];
}
