<?php
declare(strict_types=1);

namespace app\modules\monitor\model;

use app\infrastructure\database\BaseModel;

class SysJobLog extends BaseModel
{
    protected $name = 'sys_job_log';
    protected $pk = 'job_log_id';
    protected $updateTime = false;
}
