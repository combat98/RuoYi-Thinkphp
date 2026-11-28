<?php
declare (strict_types = 1);

namespace app\core;

use think\facade\Cache;
use think\Service;

/**
 * 应用服务类
 */
class AppService extends Service
{
    public function register()
    {
        // 业务 Service 不在此 bind：依赖具体类 + 构造函数注入，由 ThinkPHP 容器自动解析。
        // 仅在接口别名、不可自动构造的第三方对象时才在这里显式绑定。
    }

    public function boot()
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
