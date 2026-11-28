<?php
declare(strict_types=1);

namespace app\modules\monitor\model;

use app\core\BaseModel;

class SysJob extends BaseModel
{
    protected $name = 'sys_job';
    protected $pk = 'job_id';
}
