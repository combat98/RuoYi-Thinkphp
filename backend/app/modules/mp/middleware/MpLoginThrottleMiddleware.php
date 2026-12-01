<?php
declare(strict_types=1);

namespace app\modules\mp\middleware;

use app\core\http\response\AjaxResult;
use Closure;
use think\facade\Cache;
use think\Request;
use think\Response;

class MpLoginThrottleMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = 'mp_login_rate:' . hash('sha256', $request->ip() . ':' . intdiv(time(), 60));
        if (!Cache::has($key)) {
            Cache::set($key, 0, 120);
        }
        if (Cache::inc($key) > max(1, (int) config('wechat.mp_login_limit', 30))) {
            return AjaxResult::error('登录请求过于频繁，请稍后重试', 429);
        }
        return $next($request);
    }
}
