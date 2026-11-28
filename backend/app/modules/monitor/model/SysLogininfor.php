<?php
declare(strict_types=1);

namespace app\modules\monitor\model;

use app\core\BaseModel;

class SysLogininfor extends BaseModel
{
    protected $name = 'sys_logininfor';
    protected $pk = 'info_id';
    protected $createTime = 'login_time';
    protected $updateTime = false;
}
