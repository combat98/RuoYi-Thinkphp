<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysDept extends BaseModel
{
    protected $name = 'sys_dept';
    protected $pk = 'dept_id';

    public function scopeActive($query)
    {
        return $query->where('del_flag', '0');
    }
}
