<?php
declare(strict_types=1);

namespace app\modules\mp\service;

use app\core\exception\BusinessException;
use app\core\BaseService;
use app\modules\mp\model\MpUser;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\facade\Cache;

class MpTokenService extends BaseService
{
    public function createToken(MpUser $user): string
    {
        $id = bin2hex(random_bytes(16));
        $ttl = max(1, (int) config('wechat.mp_expire', 1440)) * 60;
        $session = ['client' => 'mp', 'mp_user_id' => (int) $user->mp_user_id,
            'token_version' => (int) $user->token_version];
        $token = JWT::encode([
            'client' => 'mp', 'type' => 'mp_access', 'login_user_key' => $id,
            'userid' => $session['mp_user_id'], 'iat' => time(), 'exp' => time() + $ttl,
        ], $this->secret(), 'HS256');
        if (!Cache::set('mp_login_tokens:' . $id, $session, $ttl)) {
            throw new BusinessException('小程序会话创建失败');
        }
        return $token;
    }

    public function getLoginUser(?string $token): ?array
    {
        try {
            $claims = $this->decode($token);
            if (!$claims) {
                return null;
            }
            $session = Cache::get('mp_login_tokens:' . $claims->login_user_key);
            if (!is_array($session) || ($session['client'] ?? '') !== 'mp'
                || (int) ($session['mp_user_id'] ?? 0) !== (int) $claims->userid) {
                return null;
            }
            return $session;
        } catch (\Throwable) {
            return null;
        }
    }

    public function delLoginUser(?string $token): void
    {
        $claims = $this->decode($token);
        if ($claims) {
            Cache::delete('mp_login_tokens:' . $claims->login_user_key);
        }
    }

    public function getTokenFromRequest(): ?string
    {
        $header = (string) request()->header('Authorization', '');
        return str_starts_with($header, 'Bearer ') ? substr($header, 7) : null;
    }

    private function decode(?string $token): ?object
    {
        if (!$token) {
            return null;
        }
        $claims = JWT::decode($token, new Key($this->secret(), 'HS256'));
        return ($claims->client ?? '') === 'mp' && ($claims->type ?? '') === 'mp_access'
            && !empty($claims->login_user_key) && !empty($claims->userid) ? $claims : null;
    }

    private function secret(): string
    {
        $secret = (string) config('ruoyi.jwt_secret');
        if ($secret === '') {
            throw new BusinessException('JWT secret is not configured');
        }
        return $secret;
    }
}
