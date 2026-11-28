<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\core\BaseModel;

class SysNoticeRead extends BaseModel
{
    protected $name = 'sys_notice_read';
    protected $pk = 'read_id';
    protected $autoWriteTimestamp = false;
}
