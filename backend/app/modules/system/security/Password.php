<?php
declare(strict_types=1);

namespace app\modules\system\security;

use app\modules\system\model\SysConfig;

class Password
{
    public static function check(string $plain, string $hashed): bool
    {
        if ($hashed === '') {
            return false;
        }
        return password_verify($plain, $hashed);
    }

    public static function hash(string $plain): string
    {
        return password_hash($plain, PASSWORD_BCRYPT);
    }

    /**
     * 与前端 passwordRule.js 对齐：长度 5–20，按 sys.account.chrtype 校验
     * @throws \InvalidArgumentException
     */
    public static function assertStrong(string $plain, ?string $chrtype = null): void
    {
        $len = strlen($plain);
        if ($len < 5 || $len > 20) {
            throw new \app\core\exception\InputException('用户密码长度必须介于 5 和 20 之间');
        }
        $type = $chrtype;
        if ($type === null || $type === '') {
            $type = (string) (SysConfig::where('config_key', 'sys.account.chrtype')->value('config_value') ?: '0');
        }
        $ok = match ($type) {
            '1' => (bool) preg_match('/^[0-9]+$/', $plain),
            '2' => (bool) preg_match('/^[a-zA-Z]+$/', $plain),
            '3' => (bool) preg_match('/^(?=.*[a-zA-Z])(?=.*[0-9])[a-zA-Z0-9]+$/', $plain),
            '4' => (bool) preg_match('/^(?=.*[A-Za-z])(?=.*\d)(?=.*[~!@#$%^&*()\\-=_+])[A-Za-z\\d~!@#$%^&*()\\-=_+]+$/', $plain),
            default => (bool) preg_match('/^[^<>"\'|\\\\]+$/', $plain),
        };
        if (!$ok) {
            $msg = match ($type) {
                '1' => '密码只能为数字（0-9）',
                '2' => '密码只能为英文字母（a-z、A-Z）',
                '3' => '密码必须同时包含字母和数字',
                '4' => '密码必须同时包含字母、数字和特殊字符（~!@#$%^&*()-=_+）',
                default => '密码不能包含非法字符：< > " \' \\ |',
            };
            throw new \app\core\exception\InputException($msg);
        }
    }
}
