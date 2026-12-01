<?php
declare(strict_types=1);

namespace app\core\auth;

/** 控制器需要的认证身份信息，与业务用户模型的存储无关。 */
interface AuthenticatedUser
{
    /** 返回当前认证身份的业务主键。 */
    public function getAuthId(): int;

    /** 返回当前认证身份用于业务审计的用户名。 */
    public function getAuthUsername(): string;
}
