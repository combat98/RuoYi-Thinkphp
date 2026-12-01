<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysModule extends BaseModel
{
    protected $name = 'sys_module';
    protected $pk = 'module_id';
}
