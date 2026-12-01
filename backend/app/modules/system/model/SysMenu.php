<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysMenu extends BaseModel
{
    protected $name = 'sys_menu';
    protected $pk = 'menu_id';
}
