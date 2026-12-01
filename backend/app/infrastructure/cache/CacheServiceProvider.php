<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

use think\facade\Cache;
use think\Service;

/**
 * 初始化底层缓存驱动，使跨模块缓存使用统一的 Redis 前缀。
 */
class CacheServiceProvider extends Service
{
    public function boot(): void
    {
        // Predis + 非空 prefix 时，框架 Redis 驱动首次 getCacheKey 会在 handler 初始化前重复加前缀；
        // 启动时先建立连接，把 prefix 交给 Predis 并清空 options.prefix。
        if (strtolower((string) config('cache.default')) !== 'redis') {
            return;
        }
        try {
            Cache::store()->handler();
        } catch (\Throwable) {
            // 连接失败留给实际缓存读写报错，避免阻断应用启动
        }
    }
}
