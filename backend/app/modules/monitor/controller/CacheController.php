<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\infrastructure\logging\OperLog;
use app\infrastructure\cache\CacheDriver;
use app\infrastructure\cache\FileMonitor;
use app\infrastructure\cache\RedisMonitor;
use app\core\BaseController;

class CacheController extends BaseController
{
    protected RedisMonitor|FileMonitor $monitor;

    protected function initialize()
    {
        parent::initialize();
        $this->monitor = CacheDriver::monitor();
    }

    public function getInfo()
    {
        try {
            $info = $this->monitor->info();
            $info += [
                'redis_version' => $info['redis_version'] ?? 'unknown',
                'redis_mode' => $info['redis_mode'] ?? 'standalone',
                'tcp_port' => $info['tcp_port'] ?? (string) config('cache.stores.redis.port', 6379),
                'connected_clients' => $info['connected_clients'] ?? '0',
                'uptime_in_days' => $info['uptime_in_days'] ?? '0',
                'used_memory_human' => $info['used_memory_human'] ?? '0',
                'used_cpu_user_children' => $info['used_cpu_user_children'] ?? '0',
                'maxmemory_human' => ($info['maxmemory_human'] ?? '') !== '' && ($info['maxmemory_human'] ?? '0B') !== '0B'
                    ? $info['maxmemory_human']
                    : ($info['maxmemory'] ?? '0'),
                'aof_enabled' => $info['aof_enabled'] ?? '0',
                'rdb_last_bgsave_status' => $info['rdb_last_bgsave_status'] ?? 'ok',
                'instantaneous_input_kbps' => $info['instantaneous_input_kbps'] ?? '0',
                'instantaneous_output_kbps' => $info['instantaneous_output_kbps'] ?? '0',
                'cache_driver' => CacheDriver::name(),
            ];
            return $this->rawExact([
                'code' => 200,
                'msg' => '操作成功',
                'data' => [
                    'info' => $info,
                    'dbSize' => $this->monitor->dbSize(),
                    'commandStats' => $this->monitor->commandStats(),
                ],
            ]);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function getNames()
    {
        return $this->data([
            ['cacheName' => 'login_tokens:', 'remark' => '用户信息（敏感值已脱敏）'],
            ['cacheName' => 'captcha_codes:', 'remark' => '验证码'],
            ['cacheName' => 'sys_config:', 'remark' => '配置信息'],
            ['cacheName' => 'sys_dict:', 'remark' => '数据字典'],
            ['cacheName' => 'login_user_sessions:', 'remark' => '用户会话索引'],
            ['cacheName' => 'user_token_epoch:', 'remark' => '令牌世代'],
        ]);
    }

    public function getKeys($cacheName)
    {
        try {
            return $this->data($this->monitor->keysByCacheName((string) $cacheName));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    public function getValue($cacheName, $cacheKey)
    {
        try {
            $cacheKey = $this->resolveTrailingParam('getValue/' . $cacheName . '/', (string) $cacheKey);
            return $this->data($this->monitor->getValue((string) $cacheName, $cacheKey));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('缓存监控', 9)]
    public function clearCacheName($cacheName)
    {
        try {
            $this->monitor->clearByName((string) $cacheName);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('缓存监控', 9)]
    public function clearCacheKey($cacheKey)
    {
        try {
            $cacheKey = $this->resolveTrailingParam('clearCacheKey/', (string) $cacheKey);
            $this->monitor->clearKey($cacheKey);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('缓存监控', 9)]
    public function clearCacheAll()
    {
        try {
            $this->monitor->clearAll();
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** 从 pathinfo 取前缀后的原始后缀，避免 : 等字符被路由截断 */
    private function resolveTrailingParam(string $marker, string $fallback): string
    {
        $path = urldecode((string) $this->request->pathinfo());
        $pos = strpos($path, $marker);
        if ($pos === false) {
            return urldecode($fallback);
        }
        $tail = substr($path, $pos + strlen($marker));
        return $tail !== '' ? $tail : urldecode($fallback);
    }
}
