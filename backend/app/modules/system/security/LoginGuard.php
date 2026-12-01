<?php
declare(strict_types=1);

namespace app\modules\system\security;

use app\infrastructure\cache\CacheLock;
use app\infrastructure\http\AddressUtils;
use think\facade\Cache;
use think\facade\Request;
use app\core\exception\BusinessException;

/**
 * 登录防护：IP 黑名单 + 失败限流
 */
class LoginGuard
{
    private const FAIL_LIMIT = 5;
    private const LOCK_SECONDS = 600;

    public static function assertAllowed(string $username): void
    {
        $ip = AddressUtils::normalizeIp((string) Request::ip());
        if (self::isBlacklisted($ip)) {
            throw new BusinessException('当前 IP 已被列入登录黑名单');
        }
        if (self::isLocked($username, $ip)) {
            throw new BusinessException('登录失败次数过多，请稍后再试');
        }
    }

    public static function onSuccess(string $username): void
    {
        $ip = AddressUtils::normalizeIp((string) Request::ip());
        self::clearCounter(self::userKey($username));
        self::clearCounter(self::ipKey($ip));
    }

    /** 解除用户登录失败锁定（不清理 IP 计数，避免误放行其他用户） */
    public static function unlock(string $username): void
    {
        self::clearCounter(self::userKey($username));
    }

    public static function onFailure(string $username): void
    {
        $ip = AddressUtils::normalizeIp((string) Request::ip());
        self::bump(self::userKey($username));
        self::bump(self::ipKey($ip));
    }

    /** 验证码错误只累计 IP，避免攻击者无需密码即可锁死指定账号 */
    public static function onCaptchaFailure(): void
    {
        $ip = AddressUtils::normalizeIp((string) Request::ip());
        self::bump(self::ipKey($ip));
    }

    public static function isBlacklisted(string $ip): bool
    {
        $raw = (string) (\app\modules\system\model\SysConfig::where('config_key', 'sys.login.blackIPList')->value('config_value') ?: '');
        if (trim($raw) === '') {
            return false;
        }
        foreach (preg_split('/[;,\s]+/', $raw) ?: [] as $pattern) {
            $pattern = trim($pattern);
            if ($pattern === '') {
                continue;
            }
            if (self::matchIp($ip, $pattern)) {
                return true;
            }
        }
        return false;
    }

    private static function isLocked(string $username, string $ip): bool
    {
        $u = (int) Cache::get(self::userKey($username), 0);
        $i = (int) Cache::get(self::ipKey($ip), 0);
        return $u >= self::FAIL_LIMIT || $i >= self::FAIL_LIMIT;
    }

    private static function bump(string $key): void
    {
        self::withCounterLock($key, static function () use ($key): void {
            $n = (int) Cache::get($key, 0) + 1;
            if (!Cache::set($key, $n, self::LOCK_SECONDS)) {
                throw new BusinessException('登录防护计数写入失败');
            }
        });
    }

    private static function clearCounter(string $key): void
    {
        self::withCounterLock($key, static fn () => Cache::delete($key));
    }

    /** 增加与清除计数使用同一把锁，兼容文件缓存及 Redis。 */
    private static function withCounterLock(string $key, callable $fn): void
    {
        $lockKey = 'lock:login_guard:' . hash('sha256', $key);
        $token = null;
        for ($i = 0; $i < 40; $i++) {
            $token = CacheLock::acquire($lockKey, 15);
            if ($token !== null) {
                break;
            }
            usleep(50000);
        }
        if ($token === null) {
            throw new BusinessException('登录防护繁忙，请稍后重试');
        }
        try {
            $fn();
        } finally {
            CacheLock::release($lockKey, $token);
        }
    }

    private static function userKey(string $username): string
    {
        return 'login_fail_user:' . md5(strtolower(trim($username)));
    }

    private static function ipKey(string $ip): string
    {
        return 'login_fail_ip:' . $ip;
    }

    private static function matchIp(string $ip, string $pattern): bool
    {
        if ($pattern === '*' || $pattern === $ip) {
            return true;
        }
        // 简单通配：192.168.*.*
        if (str_contains($pattern, '*')) {
            $regex = '/^' . str_replace(['.', '*'], ['\\.', '.*'], $pattern) . '$/';
            return (bool) preg_match($regex, $ip);
        }
        // CIDR：10.0.0.0/8
        if (str_contains($pattern, '/') && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            [$subnet, $mask] = array_pad(explode('/', $pattern, 2), 2, null);
            $mask = (int) $mask;
            if ($subnet && $mask >= 0 && $mask <= 32 && filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $ipLong = ip2long($ip);
                $subLong = ip2long($subnet);
                $maskLong = -1 << (32 - $mask);
                return ($ipLong & $maskLong) === ($subLong & $maskLong);
            }
        }
        return false;
    }
}
