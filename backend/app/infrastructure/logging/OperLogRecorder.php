<?php
declare(strict_types=1);

namespace app\infrastructure\logging;

use app\infrastructure\logging\model\SysOperLog;

class OperLogRecorder
{
    private const SENSITIVE = '/^(password|oldpassword|newpassword|confirmpassword|token|refreshtoken|accesstoken|secret|authorization)$/i';

    public static function record(array $input): void
    {
        try {
            $clip = static fn (?string $v, int $max): string => mb_substr((string) ($v ?? ''), 0, $max);

            $log = new SysOperLog();
            $log->title = $clip($input['title'] ?? '', 50);
            $log->business_type = (int) ($input['business_type'] ?? 0);
            $log->method = $clip($input['method'] ?? '', 200);
            $log->request_method = $clip($input['request_method'] ?? '', 10);
            $log->operator_type = (int) ($input['operator_type'] ?? 1);
            $log->oper_name = $clip($input['oper_name'] ?? '', 50);
            $log->dept_name = $clip($input['dept_name'] ?? '', 50);
            $log->oper_url = $clip($input['oper_url'] ?? '', 255);
            $log->oper_ip = $clip($input['oper_ip'] ?? '', 128);
            $log->oper_location = $clip($input['oper_location'] ?? '', 255);
            $log->oper_param = $clip($input['oper_param'] ?? '', 2000);
            $log->json_result = $clip($input['json_result'] ?? '', 2000);
            $log->status = (int) ($input['status'] ?? 0);
            $log->error_msg = $clip($input['error_msg'] ?? '', 2000);
            $log->oper_time = $input['oper_time'] ?? date('Y-m-d H:i:s');
            $log->cost_time = max(0, (int) ($input['cost_time'] ?? 0));
            $log->save();
        } catch (\Throwable $e) {
            // 日志失败不影响业务
            trace('[OperLog] record failed: ' . $e->getMessage(), 'error');
        }
    }

    public static function sanitize(mixed $value, int $depth = 0): mixed
    {
        if ($value === null || $depth > 4) {
            return $value;
        }
        if (is_array($value)) {
            $out = [];
            $i = 0;
            foreach ($value as $k => $v) {
                if ($i++ >= 50) {
                    break;
                }
                if (is_string($k) && self::isSensitiveKey($k)) {
                    $out[$k] = '******';
                } else {
                    $out[$k] = self::sanitize($v, $depth + 1);
                }
            }
            return $out;
        }
        return $value;
    }

    private static function isSensitiveKey(string $key): bool
    {
        // 兼容 camelCase / snake_case / kebab-case：old_password、refreshToken 等
        $normalized = preg_replace('/[\s_-]+/', '', strtolower($key));
        return is_string($normalized) && preg_match(self::SENSITIVE, $normalized) === 1;
    }

    public static function safeJson(mixed $value): string
    {
        try {
            $json = json_encode(self::sanitize($value) ?? '', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return $json === false ? '' : $json;
        } catch (\Throwable) {
            return '';
        }
    }

    public static function clientIp(\think\Request $request): string
    {
        $xff = (string) $request->header('x-forwarded-for', '');
        if ($xff !== '') {
            $ip = trim(explode(',', $xff)[0]);
            if ($ip !== '') {
                return self::normalizeIp($ip);
            }
        }
        return self::normalizeIp((string) $request->ip());
    }

    public static function normalizeIp(string $ip): string
    {
        $ip = trim($ip);
        if (str_starts_with($ip, '::ffff:')) {
            $ip = substr($ip, 7);
        }
        if ($ip === '::1') {
            return '127.0.0.1';
        }
        return $ip;
    }
}
