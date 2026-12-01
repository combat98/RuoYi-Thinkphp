<?php
declare(strict_types=1);

namespace app\modules\system\model;

use app\infrastructure\database\BaseModel;

class SysNotice extends BaseModel
{
    protected $name = 'sys_notice';
    protected $pk = 'notice_id';

    /**
     * longblob 内容统一按字符串返回，避免前端拿到二进制。
     */
    public function getNoticeContentAttr($value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_resource($value)) {
            return (string) stream_get_contents($value);
        }
        return (string) $value;
    }
}
