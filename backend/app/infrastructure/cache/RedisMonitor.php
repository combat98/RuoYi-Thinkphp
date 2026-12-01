<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

use Predis\Client as PredisClient;
use think\facade\Cache;

/**
 * Redis 缓存监控（兼容若依缓存列表页）
 */
class RedisMonitor
{
    use CacheInspect;

    private ?PredisClient $client = null;

    public function client(): PredisClient
    {
        if ($this->client) {
            return $this->client;
        }
        $cfg = config('cache.stores.redis');
        $params = [
            'host'     => $cfg['host'] ?? '127.0.0.1',
            'port'     => (int) ($cfg['port'] ?? 6379),
            'database' => (int) ($cfg['select'] ?? 0),
            'timeout'  => (float) ($cfg['timeout'] ?? 0),
        ];
        $password = (string) ($cfg['password'] ?? '');
        if ($password !== '') {
            $params['password'] = $password;
        }
        $this->client = new PredisClient($params);
        $db = (int) ($cfg['select'] ?? 0);
        if ($db > 0) {
            $this->client->select($db);
        }
        return $this->client;
    }

    public function prefix(): string
    {
        return (string) (config('cache.stores.redis.prefix') ?? '');
    }

    public function info(): array
    {
        $raw = $this->client()->info();
        if (is_array($raw)) {
            $first = reset($raw);
            if (is_array($first)) {
                return $this->flattenInfo($raw);
            }
            $out = [];
            foreach ($raw as $k => $v) {
                $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            }
            return $out;
        }
        return $this->parseInfoString((string) $raw);
    }

    /** @param array<string,mixed> $sections */
    private function flattenInfo(array $sections): array
    {
        $out = [];
        foreach ($sections as $section) {
            if (!is_array($section)) {
                continue;
            }
            foreach ($section as $k => $v) {
                $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            }
        }
        return $out;
    }

    private function parseInfoString(string $raw): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\n|\r/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, ':')) {
                continue;
            }
            [$k, $v] = explode(':', $line, 2);
            $out[$k] = $v;
        }
        return $out;
    }

    public function dbSize(): int
    {
        return (int) $this->client()->dbsize();
    }

    /** @return list<array{name:string,value:string}> */
    public function commandStats(): array
    {
        try {
            $section = $this->client()->info('commandstats');
            $map = is_array($section)
                ? $this->flattenInfo(is_array(reset($section)) ? $section : ['commandstats' => $section])
                : $this->parseInfoString((string) $section);
            $rows = [];
            foreach ($map as $key => $value) {
                if (!str_starts_with((string) $key, 'cmdstat_')) {
                    continue;
                }
                $name = substr((string) $key, 8);
                $calls = '0';
                if (preg_match('/calls=(\d+)/', (string) $value, $m)) {
                    $calls = $m[1];
                }
                $rows[] = ['name' => 'Command: ' . strtoupper($name), 'value' => $calls];
            }
            usort($rows, fn ($a, $b) => (int) $b['value'] <=> (int) $a['value']);
            return $rows;
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return list<string> */
    public function keysByCacheName(string $cacheName): array
    {
        $logicalPrefix = $this->normalizeCacheName($cacheName);
        if (str_starts_with($logicalPrefix, 'refresh_tokens:')) {
            return [];
        }
        $redisPrefix = $this->prefix();
        $pattern = $redisPrefix . $logicalPrefix . '*';
        $keys = $this->scanKeys($pattern);
        $out = [];
        foreach ($keys as $full) {
            $logical = $redisPrefix !== '' && str_starts_with($full, $redisPrefix)
                ? substr($full, strlen($redisPrefix))
                : $full;
            $out[] = $logical;
        }
        sort($out);
        return $out;
    }

    public function clearByName(string $cacheName): void
    {
        $this->assertNonSensitiveName($cacheName);
        foreach ($this->keysByCacheName($cacheName) as $key) {
            Cache::delete($key);
        }
    }

    public function clearAll(): void
    {
        $prefix = $this->prefix();
        $pattern = $prefix === '' ? '*' : ($prefix . '*');
        foreach ($this->scanKeys($pattern) as $full) {
            $logical = $prefix !== '' && str_starts_with($full, $prefix)
                ? substr($full, strlen($prefix))
                : $full;
            if ($logical !== '') {
                Cache::delete($logical);
            }
        }
    }

    /** @return list<string> */
    private function scanKeys(string $pattern): array
    {
        $client = $this->client();
        $keys = [];
        $cursor = '0';
        do {
            /** @var array{0:string,1:list<string>} $res */
            $res = $client->scan($cursor, ['MATCH' => $pattern, 'COUNT' => 200]);
            $cursor = (string) ($res[0] ?? '0');
            foreach (($res[1] ?? []) as $k) {
                $keys[] = (string) $k;
            }
        } while ($cursor !== '0');
        return array_values(array_unique($keys));
    }
}
