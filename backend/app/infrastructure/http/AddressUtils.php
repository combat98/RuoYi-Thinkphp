<?php
declare(strict_types=1);

namespace app\infrastructure\http;

class AddressUtils
{
    private const UNKNOWN = 'XX XX';

    public static function getRealAddressByIP(?string $ip): string
    {
        $ip = self::normalizeIp((string) $ip);
        if ($ip === '') {
            return self::UNKNOWN;
        }
        if (self::isInternalIp($ip)) {
            return '内网IP';
        }
        if (!(bool) config('ruoyi.address_enabled', false)) {
            return self::UNKNOWN;
        }
        return self::UNKNOWN;
    }

    public static function normalizeIp(string $ip): string
    {
        $ip = trim($ip);
        if ($ip === '::1' || $ip === '0:0:0:0:0:0:0:1') {
            return '127.0.0.1';
        }
        if (str_starts_with($ip, '::ffff:')) {
            return substr($ip, 7);
        }
        return $ip;
    }

    public static function isInternalIp(string $ip): bool
    {
        return $ip === '127.0.0.1'
            || str_starts_with($ip, '10.')
            || str_starts_with($ip, '192.168.')
            || preg_match('/^172\.(1[6-9]|2\d|3[01])\./', $ip) === 1;
    }

    public static function parseUserAgent(?string $ua): array
    {
        $ua = (string) $ua;
        $browser = 'Unknown';
        $os = 'Unknown';
        if (stripos($ua, 'Edg') !== false) {
            $browser = 'Edge';
        } elseif (stripos($ua, 'Chrome') !== false) {
            $browser = 'Chrome';
        } elseif (stripos($ua, 'Firefox') !== false) {
            $browser = 'Firefox';
        } elseif (stripos($ua, 'Safari') !== false) {
            $browser = 'Safari';
        }
        if (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Mac') !== false) {
            $os = 'Mac OS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        } elseif (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            $os = 'iOS';
        }
        return ['browser' => $browser, 'os' => $os];
    }
}
