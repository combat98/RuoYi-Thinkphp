<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

use think\facade\Cache;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * 文件缓存监控（CACHE_DRIVER=file 时使用；键名哈希后无法全量 SCAN，会话类依赖业务索引）
 */
class FileMonitor
{
    use CacheInspect;

    public function prefix(): string
    {
        return (string) (config('cache.stores.file.prefix') ?? '');
    }

    public function info(): array
    {
        $path = $this->cachePath();
        $bytes = $this->dirBytes($path);
        return [
            'redis_version'              => 'file',
            'redis_mode'                 => 'standalone',
            'tcp_port'                   => '-',
            'connected_clients'          => '1',
            'uptime_in_days'             => '0',
            'used_memory_human'          => $this->humanBytes($bytes),
            'used_cpu_user_children'     => '0',
            'maxmemory_human'            => '-',
            'aof_enabled'                => '0',
            'rdb_last_bgsave_status'     => 'ok',
            'instantaneous_input_kbps'   => '0',
            'instantaneous_output_kbps'  => '0',
            'cache_driver'               => 'file',
            'cache_path'                 => $path,
        ];
    }

    public function dbSize(): int
    {
        return $this->fileCount($this->cachePath());
    }

    /** @return list<array{name:string,value:string}> */
    public function commandStats(): array
    {
        return [
            ['name' => 'Command: FILE', 'value' => (string) $this->dbSize()],
        ];
    }

    /** @return list<string> */
    public function keysByCacheName(string $cacheName): array
    {
        $logicalPrefix = $this->normalizeCacheName($cacheName);
        if (str_starts_with($logicalPrefix, 'refresh_tokens:')) {
            return [];
        }
        if (str_starts_with($logicalPrefix, 'login_tokens:')) {
            return $this->loginTokenKeys();
        }
        if (str_starts_with($logicalPrefix, 'login_user_sessions:')) {
            return $this->sessionKeys();
        }
        if (str_starts_with($logicalPrefix, 'user_token_epoch:')) {
            return $this->epochKeys();
        }
        // 文件驱动键名为哈希，无法按前缀 SCAN
        return [];
    }

    public function clearByName(string $cacheName): void
    {
        $this->assertNonSensitiveName($cacheName);
        $logicalPrefix = $this->normalizeCacheName($cacheName);
        if (str_starts_with($logicalPrefix, 'sys_config:')) {
            Cache::tag('config')->clear();
            return;
        }
        if (str_starts_with($logicalPrefix, 'sys_dict:')) {
            Cache::tag('dict')->clear();
            return;
        }
        foreach ($this->keysByCacheName($cacheName) as $key) {
            Cache::delete($key);
        }
    }

    public function clearAll(): void
    {
        Cache::clear();
    }

    /** @return list<string> */
    private function loginTokenKeys(): array
    {
        $prefix = (string) config('ruoyi.token_prefix', 'login_tokens:');
        $out = [];
        foreach ((array) (Cache::get('login_tokens_index', []) ?: []) as $uuid) {
            $key = $prefix . $uuid;
            if (Cache::has($key)) {
                $out[] = $key;
            }
        }
        sort($out);
        return $out;
    }

    /** @return list<string> */
    private function sessionKeys(): array
    {
        $out = [];
        foreach ($this->indexedUserIds() as $userId) {
            $key = 'login_user_sessions:' . $userId;
            if (Cache::has($key)) {
                $out[] = $key;
            }
        }
        sort($out);
        return $out;
    }

    /** @return list<string> */
    private function epochKeys(): array
    {
        $out = [];
        foreach ($this->indexedUserIds() as $userId) {
            $key = 'user_token_epoch:' . $userId;
            if (Cache::has($key)) {
                $out[] = $key;
            }
        }
        sort($out);
        return $out;
    }

    /** @return list<int> */
    private function indexedUserIds(): array
    {
        $prefix = (string) config('ruoyi.token_prefix', 'login_tokens:');
        $ids = [];
        foreach ((array) (Cache::get('login_tokens_index', []) ?: []) as $uuid) {
            $user = Cache::get($prefix . $uuid);
            if (is_array($user) && isset($user['user_id'])) {
                $ids[] = (int) $user['user_id'];
            }
        }
        return array_values(array_unique($ids));
    }

    private function cachePath(): string
    {
        $path = (string) (config('cache.stores.file.path') ?: '');
        if ($path === '') {
            $path = runtime_path() . 'cache';
        }
        return rtrim($path, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }

    private function fileCount(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }
        $n = 0;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if ($file->isFile()) {
                $n++;
            }
        }
        return $n;
    }

    private function dirBytes(string $path): int
    {
        if (!is_dir($path)) {
            return 0;
        }
        $bytes = 0;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)
        );
        foreach ($it as $file) {
            if ($file->isFile()) {
                $bytes += (int) $file->getSize();
            }
        }
        return $bytes;
    }

    private function humanBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . 'B';
        }
        if ($bytes < 1048576) {
            return round($bytes / 1024, 2) . 'K';
        }
        return round($bytes / 1048576, 2) . 'M';
    }
}
