<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\core\auth\AuthenticatedUser;
use app\modules\system\security\Password;
use app\infrastructure\database\BaseModel;

class SysUser extends BaseModel implements AuthenticatedUser
{
    protected $name = 'sys_user';
    protected $pk = 'user_id';
    protected $hidden = ['password'];

    protected $type = [
        'login_date'      => 'datetime',
        'pwd_update_date' => 'datetime',
    ];

    /** 显式提供后台账号 ID，框架层无需了解数据列名。 */
    public function getAuthId(): int
    {
        return (int) $this->user_id;
    }

    /** 提供操作审计使用的后台账号名。 */
    public function getAuthUsername(): string
    {
        return (string) $this->user_name;
    }

    public static function onBeforeInsert(SysUser $model): void
    {
        if (isset($model->password) && $model->password !== '' && !preg_match('/^\$2[aby]\$/', (string) $model->password)) {
            $model->password = Password::hash((string) $model->password);
        }
    }

    public static function onBeforeUpdate(SysUser $model): void
    {
        if (isset($model->password) && $model->password !== '' && !preg_match('/^\$2[aby]\$/', (string) $model->password)) {
            $model->password = Password::hash((string) $model->password);
        }
    }

    public function dept()
    {
        return $this->belongsTo(SysDept::class, 'dept_id', 'dept_id');
    }

    public function roles()
    {
        // foreignKey=关联模型在中间表字段, localKey=当前模型在中间表字段
        return $this->belongsToMany(SysRole::class, 'sys_user_role', 'role_id', 'user_id')
            ->where('sys_role.del_flag', '0');
    }

    public function posts()
    {
        return $this->belongsToMany(SysPost::class, 'sys_user_post', 'post_id', 'user_id')
            ->where('sys_post.status', '0');
    }

    public function isAdmin(): bool
    {
        if ((int) $this->user_id === 1) {
            return true;
        }
        foreach ($this->roles ?? [] as $role) {
            if (($role->role_key ?? '') === 'admin' && ($role->status ?? '') === '0' && ($role->del_flag ?? '0') === '0') {
                return true;
            }
        }
        return false;
    }

    public function scopeActive($query)
    {
        return $query->where('del_flag', '0');
    }
}
