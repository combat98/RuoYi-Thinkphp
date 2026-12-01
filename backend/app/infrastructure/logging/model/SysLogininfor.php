<?php
declare(strict_types=1);

namespace app\infrastructure\logging\model;

use app\infrastructure\database\BaseModel;

class SysLogininfor extends BaseModel
{
    protected $name = 'sys_logininfor';
    protected $pk = 'info_id';
    protected $createTime = 'login_time';
    protected $updateTime = false;
}
