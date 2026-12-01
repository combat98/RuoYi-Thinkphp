<?php
declare(strict_types=1);

namespace app\modules\mp\model;

use app\infrastructure\database\BaseModel;

class MpUser extends BaseModel
{
    protected $name = 'mp_user';
    protected $pk = 'mp_user_id';
    protected $hidden = ['token_version'];
    protected $type = ['login_date' => 'datetime'];

    public function isNormal(): bool
    {
        return (string) $this->status === '0';
    }
}
