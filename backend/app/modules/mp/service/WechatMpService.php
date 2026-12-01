<?php
declare(strict_types=1);

namespace app\modules\mp\service;

use app\core\exception\BusinessException;
use app\core\BaseService;
use think\facade\Cache;

class WechatMpService extends BaseService
{
    public function code2Session(string $code): array
    {
        if (trim($code) === '') {
            throw new BusinessException('登录凭证 code 不能为空');
        }
        if ($this->isMock()) {
            return ['openid' => 'mock_' . substr(hash('sha256', $code), 0, 28), 'unionid' => ''];
        }
        [$appId, $secret] = $this->credentials();
        $data = $this->httpGet('https://api.weixin.qq.com/sns/jscode2session?' . http_build_query([
            'appid' => $appId, 'secret' => $secret, 'js_code' => $code,
            'grant_type' => 'authorization_code',
        ]));
        if (!is_array($data) || !empty($data['errcode']) || empty($data['openid'])) {
            throw new BusinessException('微信登录凭证无效，请重新登录');
        }
        // session_key 仅用于微信服务端协议，不返回客户端，也不写日志。
        return ['openid' => (string) $data['openid'], 'unionid' => (string) ($data['unionid'] ?? '')];
    }

    /**
     * 用 getPhoneNumber 返回的 code 换取手机号。
     */
    public function getPhoneNumber(string $code): string
    {
        if (trim($code) === '') {
            throw new BusinessException('手机号凭证 code 不能为空');
        }
        if ($this->isMock()) {
            return '138' . substr(preg_replace('/\D/', '', hash('crc32b', $code)) ?: '00000000', 0, 8);
        }
        $token = $this->accessToken();
        $data = $this->httpPostJson(
            'https://api.weixin.qq.com/wxa/business/getuserphonenumber?access_token=' . urlencode($token),
            ['code' => $code]
        );
        if (!is_array($data) || (int) ($data['errcode'] ?? -1) !== 0) {
            throw new BusinessException('获取微信手机号失败，请重试');
        }
        $phone = (string) ($data['phone_info']['purePhoneNumber']
            ?? $data['phone_info']['phoneNumber']
            ?? '');
        if ($phone === '' || !preg_match('/^\+?[0-9\- ]{5,20}$/', $phone)) {
            throw new BusinessException('微信未返回有效手机号');
        }
        return $phone;
    }

    private function accessToken(): string
    {
        $cacheKey = 'wechat:mp:access_token';
        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }
        [$appId, $secret] = $this->credentials();
        $data = $this->httpGet('https://api.weixin.qq.com/cgi-bin/token?' . http_build_query([
            'grant_type' => 'client_credential', 'appid' => $appId, 'secret' => $secret,
        ]));
        $token = is_array($data) ? (string) ($data['access_token'] ?? '') : '';
        $expires = is_array($data) ? (int) ($data['expires_in'] ?? 0) : 0;
        if ($token === '' || $expires <= 0) {
            throw new BusinessException('获取微信 access_token 失败');
        }
        Cache::set($cacheKey, $token, max(60, $expires - 200));
        return $token;
    }

    private function isMock(): bool
    {
        if (!(bool) config('wechat.mp_mock', false)) {
            return false;
        }
        if (!in_array(config('ruoyi.app_env'), ['local', 'testing'], true)) {
            throw new BusinessException('生产环境禁止使用微信模拟登录');
        }
        return true;
    }

    /** @return array{0: string, 1: string} */
    private function credentials(): array
    {
        $appId = (string) config('wechat.mp_appid', '');
        $secret = (string) config('wechat.mp_secret', '');
        if ($appId === '' || $secret === '') {
            throw new BusinessException('请配置 WECHAT_MP_APPID / WECHAT_MP_SECRET');
        }
        if (!function_exists('curl_init')) {
            throw new BusinessException('请启用 PHP cURL 扩展');
        }
        return [$appId, $secret];
    }

    private function httpGet(string $url): ?array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 8]);
        try {
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($curl);
        }
        if ($body === false || $status !== 200) {
            throw new BusinessException('微信服务暂时不可用');
        }
        $data = json_decode($body, true);
        return is_array($data) ? $data : null;
    }

    private function httpPostJson(string $url, array $payload): ?array
    {
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 8,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        try {
            $body = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        } finally {
            curl_close($curl);
        }
        if ($body === false || $status !== 200) {
            throw new BusinessException('微信服务暂时不可用');
        }
        $data = json_decode($body, true);
        return is_array($data) ? $data : null;
    }
}
