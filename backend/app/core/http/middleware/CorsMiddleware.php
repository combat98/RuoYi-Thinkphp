<?php
declare(strict_types=1);

namespace app\core\http\middleware;

use Closure;
use think\Request;
use think\Response;

class CorsMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->method(true) === 'OPTIONS') {
            $response = Response::create('', 'html', 204);
        } else {
            $response = $next($request);
        }

        $headers = [
            'Access-Control-Allow-Methods' => 'GET,POST,PUT,DELETE,OPTIONS,PATCH',
            'Access-Control-Allow-Headers' => 'Authorization,Content-Type,X-Requested-With,Accept,Origin',
            'Access-Control-Max-Age'       => '86400',
        ];

        $origin = trim((string) $request->header('Origin', ''));
        $allowed = $this->allowedOrigins();
        if ($origin !== '' && in_array($origin, $allowed, true)) {
            $headers['Access-Control-Allow-Origin'] = $origin;
            $headers['Access-Control-Allow-Credentials'] = 'true';
            $headers['Vary'] = 'Origin';
        } elseif ($origin === '' && $allowed === []) {
            // 非浏览器同源请求（无 Origin）且未配置白名单时不反射任意域
            $headers['Access-Control-Allow-Origin'] = '*';
        }

        $response->header($headers);
        return $response;
    }

    /** @return list<string> */
    private function allowedOrigins(): array
    {
        $configured = config('ruoyi.cors_origins');
        if (is_array($configured) && $configured !== []) {
            return array_values(array_unique(array_map('strval', $configured)));
        }

        // 未配置时：仅 local/testing 放行常见前端开发源，生产默认拒绝凭据跨域
        $env = (string) config('ruoyi.app_env', 'local');
        if (!in_array($env, ['local', 'testing'], true)) {
            return [];
        }
        return [
            'http://localhost:5173',
            'http://127.0.0.1:5173',
            'http://localhost:80',
            'http://127.0.0.1:80',
        ];
    }
}
