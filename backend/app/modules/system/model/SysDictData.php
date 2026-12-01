<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysDictData extends BaseModel
{
    protected $name = 'sys_dict_data';
    protected $pk = 'dict_code';
}
