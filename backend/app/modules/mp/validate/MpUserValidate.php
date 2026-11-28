<?php
declare(strict_types=1);

namespace app\modules\mp\validate;

use think\Validate;

class MpUserValidate extends Validate
{
    protected $rule = [
        'mp_user_id' => 'require|integer|gt:0',
        'code'       => 'require|max:128',
        'nickName'   => 'max:64',
        'avatarUrl'  => 'max:500',
        'status'     => 'require|in:0,1',
    ];

    protected $scene = [
        'login'     => ['code', 'nickName', 'avatarUrl'],
        'bindPhone' => ['code'],
        'edit'      => ['mp_user_id'],
        'status'    => ['mp_user_id', 'status'],
    ];
}
