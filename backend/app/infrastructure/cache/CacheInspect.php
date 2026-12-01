<?php
declare(strict_types=1);

namespace app\infrastructure\cache;

use think\facade\Cache;

/**
 * 缓存键查看 / 脱敏（Redis / File 共用）
 */
trait CacheInspect
{
    private const SENSITIVE_PREFIXES = [
        'login_tokens:',
        'refresh_tokens:',
        'login_user_sessions:',
        'user_token_epoch:',
        'wechat:',
    ];

    public function assertNonSensitiveName(string $cacheName): void
    {
        $prefix = $this->normalizeCacheName($cacheName);
        foreach (self::SENSITIVE_PREFIXES as $p) {
            if (str_starts_with($prefix, $p)) {
                throw new \app\core\exception\InputException('不允许批量删除用户会话与令牌缓存，请使用在线用户强退');
            }
        }
    }

    public function normalizeCacheName(string $cacheName): string
    {
        $cacheName = urldecode($cacheName);
        return str_ends_with($cacheName, ':') ? $cacheName : ($cacheName . ':');
    }

    public function getValue(string $cacheName, string $cacheKey): array
    {
        $logicalPrefix = $this->normalizeCacheName($cacheName);
        $cacheKey = urldecode($cacheKey);
        if (str_starts_with($logicalPrefix, 'refresh_tokens:')
            || str_starts_with($logicalPrefix, 'wechat:')
            || str_starts_with($cacheKey, 'wechat:')) {
            return [
                'cacheName'  => rtrim($logicalPrefix, ':'),
                'cacheKey'   => $cacheKey,
                'cacheValue' => '[REDACTED]',
            ];
        }
        $logicalKey = $cacheKey;
        if (str_contains($cacheKey, ':')) {
            if (!str_starts_with($cacheKey, $logicalPrefix) && $cacheKey !== rtrim($logicalPrefix, ':')) {
                throw new \app\core\exception\InputException('缓存键不属于当前缓存名');
            }
        } else {
            $logicalKey = $logicalPrefix . $cacheKey;
        }
        $value = Cache::get($logicalKey);
        $text = $this->stringify($value);
        foreach (self::SENSITIVE_PREFIXES as $p) {
            if (str_starts_with($logicalKey, $p) || str_starts_with($logicalPrefix, $p)) {
                return [
                    'cacheName'  => rtrim($logicalPrefix, ':'),
                    'cacheKey'   => $logicalKey,
                    'cacheValue' => $this->redact($p, $text),
                ];
            }
        }
        return [
            'cacheName'  => rtrim($logicalPrefix, ':'),
            'cacheKey'   => $logicalKey,
            'cacheValue' => $text,
        ];
    }

    public function clearKey(string $cacheKey): void
    {
        $cacheKey = urldecode($cacheKey);
        foreach (self::SENSITIVE_PREFIXES as $p) {
            if (str_starts_with($cacheKey, $p)) {
                throw new \app\core\exception\InputException('不允许直接删除敏感会话缓存键，请使用对应用户强制下线');
            }
        }
        Cache::delete($cacheKey);
        $prefix = $this->prefix();
        if ($prefix !== '' && str_starts_with($cacheKey, $prefix)) {
            Cache::delete(substr($cacheKey, strlen($prefix)));
        }
    }

    abstract public function prefix(): string;

    private function stringify(mixed $value): string
    {
        if ($value === null) {
            return '';
        }
        if (is_string($value)) {
            return $value;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_scalar($value)) {
            return (string) $value;
        }
        return (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    private function redact(string $cacheName, string $value): string
    {
        if ($value === '') {
            return '';
        }
        $prefix = $this->normalizeCacheName($cacheName);
        $sensitive = false;
        foreach (self::SENSITIVE_PREFIXES as $p) {
            if ($prefix === $p || str_starts_with($prefix, $p)) {
                $sensitive = true;
                break;
            }
        }
        if (!$sensitive) {
            return $value;
        }
        $parsed = json_decode($value, true);
        if (is_array($parsed)) {
            return (string) json_encode([
                'userId'     => $parsed['user_id'] ?? $parsed['userId'] ?? null,
                'userName'   => $parsed['username'] ?? $parsed['user_name'] ?? $parsed['userName'] ?? null,
                'loginTime'  => $parsed['login_time'] ?? $parsed['loginTime'] ?? null,
                'expireTime' => $parsed['expire_time'] ?? $parsed['expireTime'] ?? null,
                '_redacted'  => true,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        return '[REDACTED]';
    }
}
