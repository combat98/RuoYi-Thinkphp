<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysRole extends BaseModel
{
    protected $name = 'sys_role';
    protected $pk = 'role_id';

    public function menus()
    {
        return $this->belongsToMany(SysMenu::class, 'sys_role_menu', 'menu_id', 'role_id');
    }

    public function users()
    {
        return $this->belongsToMany(SysUser::class, 'sys_user_role', 'user_id', 'role_id');
    }

    public function scopeActive($query)
    {
        return $query->where('del_flag', '0');
    }
}
