<?php
declare(strict_types=1);

namespace app\core\http;

/**
 * 应用请求对象：在受信任反向代理后解析真实客户端 IP。
 * README 的 Nginx 示例会转发 X-Real-IP / X-Forwarded-For，但 REMOTE_ADDR 为本机；
 * 未配置 proxyServerIp 时所有用户共用 127.0.0.1，登录失败限流会互相牵连。
 */
class Request extends \think\Request
{
    /**
     * 前端代理服务器真实 IP 头（与 README Nginx 配置一致，优先 X-Real-IP）
     * @var list<string>
     */
    protected $proxyServerIpHeader = [
        'HTTP_X_REAL_IP',
        'HTTP_X_FORWARDED_FOR',
    ];

    public function __construct()
    {
        parent::__construct();
        $this->proxyServerIp = self::trustedProxies();
    }

    /** @return list<string> */
    public static function trustedProxies(): array
    {
        $raw = trim((string) env('TRUSTED_PROXIES', '127.0.0.1,::1'));
        if ($raw === '' || $raw === '0' || strcasecmp($raw, 'false') === 0) {
            return [];
        }
        $proxies = [];
        foreach (preg_split('/\s*,\s*/', $raw) ?: [] as $item) {
            $item = trim($item);
            if ($item !== '') {
                $proxies[] = $item;
            }
        }
        return $proxies;
    }
}
