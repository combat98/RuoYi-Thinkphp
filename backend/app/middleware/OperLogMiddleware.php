<?php
declare(strict_types=1);

namespace app\middleware;

use app\common\attribute\OperLog;
use app\common\log\OperLogRecorder;
use Closure;
use think\Request;
use think\Response;

/**
 * 根据控制器方法上的 #[OperLog] 注解写入操作日志
 */
class OperLogMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = microtime(true);
        $response = null;
        $failure = null;
        try {
            $response = $next($request);
            return $response;
        } catch (\Throwable $exception) {
            $failure = $exception;
            // 保留原异常交给全局处理器上报，不能因写操作日志改变接口行为。
            throw $exception;
        } finally {
            try {
                if ($failure !== null) {
                    // 复用脱敏响应生成失败摘要，不把底层 SQL、路径或堆栈写进操作日志。
                    $response = app()->make(\think\exception\Handle::class)->render($request, $failure);
                }
                if ($response !== null) {
                    $this->persist($request, $response, $started);
                }
            } catch (\Throwable $exception) {
                trace('[OperLog] middleware failed: ' . $exception->getMessage(), 'error');
            }
        }
    }

    private function persist(Request $request, Response $response, float $started): void
    {
        $resolved = $this->resolveMeta($request);
        if (!$resolved) {
            return;
        }
        [$meta, $class] = $resolved;

        $action = (string) $request->action();
        $methodName = $class . '\\' . $action;

        // 下载响应读取 getContent() 会加载整个文件并清空输出缓冲，日志只读取 JSON。
        $content = $response instanceof \think\response\Json ? $response->getContent() : '';
        $payload = null;
        $status = 0;
        $errorMsg = '';
        if (is_string($content) && $content !== '') {
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                $payload = $decoded;
                $code = (int) ($decoded['code'] ?? 200);
                if ($code !== 200) {
                    $status = 1;
                    $errorMsg = (string) ($decoded['msg'] ?? '');
                }
            }
        }

        $user = $request->authUser ?? null;
        $operName = '';
        $deptName = '';
        if (is_object($user)) {
            $operName = (string) ($user->user_name ?? '');
            $deptName = (string) ($user->dept->dept_name ?? '');
        }

        $ip = OperLogRecorder::clientIp($request);
        $params = array_merge(
            (array) $request->param(),
            (array) $request->post(),
            (array) $request->put(),
        );
        unset($params['password'], $params['oldPassword'], $params['newPassword'], $params['confirmPassword']);

        OperLogRecorder::record([
            'title' => $meta->title,
            'business_type' => $meta->businessType,
            'method' => $methodName,
            'request_method' => strtoupper($request->method()),
            'operator_type' => 1,
            'oper_name' => $operName,
            'dept_name' => $deptName,
            'oper_url' => mb_substr($request->url(), 0, 255),
            'oper_ip' => $ip,
            'oper_location' => ($ip === '127.0.0.1' || $ip === 'localhost') ? '内网IP' : '',
            'oper_param' => OperLogRecorder::safeJson($params),
            'json_result' => $status === 0 ? OperLogRecorder::safeJson($payload) : '',
            'status' => $status,
            'error_msg' => $errorMsg,
            'cost_time' => (int) round((microtime(true) - $started) * 1000),
        ]);
    }

    /**
     * @return array{0: OperLog, 1: string}|null
     */
    private function resolveMeta(Request $request): ?array
    {
        $controller = (string) $request->controller();
        $action = (string) $request->action();
        if ($controller === '' || $action === '') {
            return null;
        }

        $class = $this->resolveControllerClass($request, $controller);
        if (!$class || !method_exists($class, $action)) {
            return null;
        }

        try {
            $ref = new \ReflectionMethod($class, $action);
            $attrs = $ref->getAttributes(OperLog::class);
            if (!$attrs) {
                return null;
            }
            return [$attrs[0]->newInstance(), $class];
        } catch (\Throwable) {
            return null;
        }
    }

    private function resolveControllerClass(Request $request, string $controller): ?string
    {
        if (class_exists($controller)) {
            return $controller;
        }

        $layer = trim((string) $request->layer(), '/\\.');
        $candidates = [];
        if ($layer !== '') {
            $layerNs = 'app\\' . str_replace(['/', '.'], '\\', $layer) . '\\controller\\';
            $candidates[] = $layerNs . $controller;
            if (!str_ends_with($controller, 'Controller')) {
                $candidates[] = $layerNs . $controller . 'Controller';
            }
        }

        if (str_contains($controller, '.')) {
            [$mod, $name] = explode('.', $controller, 2);
            $modMap = ['tool' => 'generator'];
            $mappedMod = $modMap[$mod] ?? $mod;
            $short = str_ends_with($name, 'Controller') ? $name : ($name . 'Controller');
            $candidates[] = "app\\modules\\{$mappedMod}\\controller\\{$short}";
            $candidates[] = "app\\modules\\{$mod}\\controller\\{$short}";
        } else {
            $short = str_ends_with($controller, 'Controller') ? $controller : ($controller . 'Controller');
            foreach (['system', 'auth', 'monitor', 'generator', 'mp'] as $mod) {
                $candidates[] = "app\\modules\\{$mod}\\controller\\{$short}";
            }
        }

        foreach ($candidates as $candidate) {
            if (class_exists($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
