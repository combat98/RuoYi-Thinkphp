<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use app\modules\system\model\SysPost;
use think\Validate;

/** 岗位输入校验，避免绕过前端表单写入非法或重复岗位。 */
class PostValidate extends Validate
{
    protected $rule = [
        'post_id' => 'require|integer|gt:0',
        'post_code' => 'require|string|max:64|checkCode',
        'post_name' => 'require|string|max:50|checkName',
        'post_sort' => 'require|integer|egt:0',
        'status' => 'in:0,1',
        'remark' => 'string|max:500',
    ];

    protected $message = [
        'post_id' => '岗位编号必须为正整数',
        'post_code.require' => '岗位编码不能为空',
        'post_code.max' => '岗位编码不能超过64个字符',
        'post_name.require' => '岗位名称不能为空',
        'post_name.max' => '岗位名称不能超过50个字符',
        'post_sort' => '岗位排序必须为非负整数',
        'status' => '岗位状态不正确',
        'remark' => '备注不能超过500个字符',
    ];

    /** 创建时不接受客户端主键，唯一性检查不会排除伪造编号对应的记录。 */
    public function sceneAdd()
    {
        return $this->only(['post_code', 'post_name', 'post_sort', 'status', 'remark']);
    }

    public function sceneEdit()
    {
        return $this->only(['post_id', 'post_code', 'post_name', 'post_sort', 'status', 'remark']);
    }

    /** 编辑时排除自身，保留岗位编码唯一性。 */
    protected function checkCode($value, $rule, array $data): bool|string
    {
        return SysPost::where('post_code', $value)->where('post_id', '<>', (int) ($data['post_id'] ?? 0))->find()
            ? '岗位编码已存在'
            : true;
    }

    protected function checkName($value, $rule, array $data): bool|string
    {
        return SysPost::where('post_name', $value)->where('post_id', '<>', (int) ($data['post_id'] ?? 0))->find()
            ? '岗位名称已存在'
            : true;
    }
}
