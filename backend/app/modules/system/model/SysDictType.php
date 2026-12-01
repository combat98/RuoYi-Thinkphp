<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysDictType extends BaseModel
{
    protected $name = 'sys_dict_type';
    protected $pk = 'dict_id';
}
