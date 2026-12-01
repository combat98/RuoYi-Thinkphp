<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysConfig extends BaseModel
{
    protected $name = 'sys_config';
    protected $pk = 'config_id';
}
