<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysPost extends BaseModel
{
    protected $name = 'sys_post';
    protected $pk = 'post_id';
}
