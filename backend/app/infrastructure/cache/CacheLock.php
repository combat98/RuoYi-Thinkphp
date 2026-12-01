<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

use Predis\ClientInterface;
use think\cache\driver\File;
use think\facade\Cache;

/** Redis 原子租约；文件缓存通过 flock 串行化租约的检查和写入。 */
class CacheLock
{
    public static function acquire(string $key, int $ttlSeconds = 3600): ?string
    {
        $ttlSeconds = max(1, $ttlSeconds);
        $token = bin2hex(random_bytes(16));
        $store = Cache::store();
        if ($store instanceof File) {
            return self::withFileLock($store, $key, static function ($file) use ($token, $ttlSeconds) {
                $lease = json_decode(stream_get_contents($file), true);
                if (is_array($lease) && ($lease['expires'] ?? 0) > microtime(true)) {
                    return null;
                }
                self::writeLease($file, ['token' => $token, 'expires' => microtime(true) + $ttlSeconds]);
                return $token;
            });
        }

        $handler = $store->handler();
        $cacheKey = $store->getCacheKey($key);
        if ($handler instanceof \Redis) {
            return $handler->set($cacheKey, $token, ['nx', 'ex' => $ttlSeconds]) ? $token : null;
        }
        if ($handler instanceof ClientInterface) {
            // Predis 通过 __call 实现命令，不能使用 method_exists 判断。
            $result = $handler->set($cacheKey, $token, 'EX', $ttlSeconds, 'NX');
            return (string) $result === 'OK' ? $token : null;
        }
        throw new \RuntimeException('缓存驱动不支持原子锁');
    }

    public static function release(string $key, ?string $token): bool
    {
        if ($token === null || $token === '') {
            return false;
        }
        $store = Cache::store();
        if ($store instanceof File) {
            return self::withFileLock($store, $key, static function ($file) use ($token) {
                $lease = json_decode(stream_get_contents($file), true);
                if (!is_array($lease) || ($lease['token'] ?? '') !== $token) {
                    return false;
                }
                self::writeLease($file, []);
                return true;
            });
        }

        $handler = $store->handler();
        $cacheKey = $store->getCacheKey($key);
        $script = <<<'LUA'
if redis.call('get', KEYS[1]) == ARGV[1] then
    return redis.call('del', KEYS[1])
else
    return 0
end
LUA;
        if ($handler instanceof \Redis) {
            return (int) $handler->eval($script, [$cacheKey, $token], 1) > 0;
        }
        if ($handler instanceof ClientInterface) {
            return (int) $handler->eval($script, 1, $cacheKey, $token) > 0;
        }
        throw new \RuntimeException('缓存驱动不支持原子锁');
    }

    private static function withFileLock(File $store, string $key, callable $fn): mixed
    {
        $path = $store->getCacheKey($key) . '.lock';
        $directory = dirname($path);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException('无法创建锁目录');
        }
        $file = fopen($path, 'c+');
        if ($file === false) {
            throw new \RuntimeException('无法打开锁文件');
        }
        try {
            if (!flock($file, LOCK_EX)) {
                throw new \RuntimeException('无法获取文件锁');
            }
            return $fn($file);
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
            // 保留文件 inode，避免删除后等待者和新请求锁住不同文件。
        }
    }

    private static function writeLease($file, array $lease): void
    {
        $data = json_encode($lease, JSON_THROW_ON_ERROR);
        rewind($file);
        if (!ftruncate($file, 0) || fwrite($file, $data) !== strlen($data) || !fflush($file)) {
            throw new \RuntimeException('无法写入锁租约');
        }
    }
}
