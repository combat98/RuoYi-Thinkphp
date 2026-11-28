<?php
declare(strict_types=1);

namespace app\modules\system\validate;

use think\Validate;

/**
 * 菜单管理
 */
class MenuValidate extends Validate
{
    protected $rule = [
        'menu_id'   => 'require|integer|gt:0',
        'parent_id' => 'integer|egt:0',
        'menu_name' => 'require|max:50',
        'order_num' => 'require|integer',
        'menu_type' => 'require|in:M,C,F',
        'status'    => 'in:0,1',
        'visible'   => 'in:0,1',
        'perms'     => 'max:100|checkPermsFormat',
        'path'      => 'max:200',
        'component' => 'max:255',
        'menu_ids'  => 'require',
        'order_nums'=> 'require',
        'module_id' => 'integer|egt:0',
    ];

    protected $message = [
        'menu_id.require'   => '菜单编号不能为空',
        'menu_name.require' => '菜单名称不能为空',
        'order_num.require' => '显示排序不能为空',
        'menu_type.require' => '菜单类型不能为空',
        'menu_type.in'      => '菜单类型不正确',
        'menu_ids.require'  => '排序参数不正确',
        'order_nums.require'=> '排序参数不正确',
    ];

    protected function checkPermsFormat($value): bool|string
    {
        if ($value === null || $value === '') {
            return true;
        }
        $parts = preg_split('/\s*,\s*/', (string) $value) ?: [];
        foreach ($parts as $p) {
            if ($p === '') {
                continue;
            }
            // 禁止全局超级权限，避免菜单管理员自提权
            if ($p === '*:*:*' || $p === '*' || $p === '*:*') {
                return '不允许设置超级权限标识';
            }
            $segments = explode(':', $p);
            // 禁止 *:xxx、system:*:* 等跨模块通配（允许 system:user:*）
            if (($segments[0] ?? '') === '*') {
                return '不允许设置跨模块超级权限标识';
            }
            if (count($segments) >= 3 && ($segments[1] ?? '') === '*' && ($segments[2] ?? '') === '*') {
                return '不允许设置跨模块超级权限标识';
            }
            if (!preg_match('/^[a-zA-Z0-9_:\-\.\/\*]+$/', $p)) {
                return '权限标识格式不正确';
            }
        }
        return true;
    }

    public function sceneAdd()
    {
        return $this->only(['parent_id', 'menu_name', 'order_num', 'menu_type', 'status', 'visible', 'perms', 'path', 'component', 'module_id']);
    }

    public function sceneEdit()
    {
        return $this->only(['menu_id', 'parent_id', 'menu_name', 'order_num', 'menu_type', 'status', 'visible', 'perms', 'path', 'component', 'module_id']);
    }

    public function sceneUpdateSort()
    {
        return $this->only(['menu_ids', 'order_nums']);
    }
}
