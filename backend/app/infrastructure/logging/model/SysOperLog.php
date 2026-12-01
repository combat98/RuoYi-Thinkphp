<?php
declare(strict_types=1);

namespace app\infrastructure\logging\model;

use app\infrastructure\database\BaseModel;

class SysOperLog extends BaseModel
{
    protected $name = 'sys_oper_log';
    protected $pk = 'oper_id';
    protected $createTime = 'oper_time';
    protected $updateTime = false;
}
