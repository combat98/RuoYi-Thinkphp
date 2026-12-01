<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

/**
 * 解析当前缓存驱动（.env CACHE_DRIVER = redis | file）
 */
class CacheDriver
{
    public static function name(): string
    {
        $raw = strtolower(trim((string) config('cache.default', 'file')));
        return $raw === 'redis' ? 'redis' : 'file';
    }

    public static function isRedis(): bool
    {
        return self::name() === 'redis';
    }

    public static function isFile(): bool
    {
        return self::name() === 'file';
    }

    /** @return RedisMonitor|FileMonitor */
    public static function monitor(): RedisMonitor|FileMonitor
    {
        return self::isRedis() ? new RedisMonitor() : new FileMonitor();
    }
}
