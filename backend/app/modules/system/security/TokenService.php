<?php
declare(strict_types=1);

namespace app\modules\system\security;

use app\infrastructure\cache\CacheLock;
use app\infrastructure\http\AddressUtils;
use app\modules\system\model\SysConfig;
use app\modules\system\model\SysUser;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use think\facade\Cache;
use think\facade\Request;

/**
 * JWT Access Token + Refresh Token 与登录会话
 */
class TokenService
{
    private const INDEX_KEY = 'login_tokens_index';

    public function __construct(
        private PermissionService $permissionService = new PermissionService(),
    ) {
    }

    public function createToken(SysUser $user, ?bool $isDefaultModifyPwd = null): array
    {
        $userId = (int) $user->user_id;
        return $this->withUserSessionLock($userId, function () use ($user, $isDefaultModifyPwd) {
            return $this->createTokenUnlocked($user, $isDefaultModifyPwd);
        });
    }

    public function refresh(string $refreshToken): ?array
    {
        try {
            $decoded = JWT::decode($refreshToken, new Key($this->secret(), 'HS256'));
            if (($decoded->type ?? '') !== 'refresh') {
                return null;
            }
            $uuid = (string) ($decoded->login_user_key ?? '');
            $userId = (int) ($decoded->userid ?? 0);
            if ($uuid === '' || $userId <= 0) {
                return null;
            }

            return $this->withUserSessionLock($userId, function () use ($uuid, $userId) {
                // 锁内二次校验：管理员停用/改密/踢下线后不得继续轮换
                if (!Cache::get($this->refreshKey($uuid))) {
                    return null;
                }
                $loginUser = Cache::get($this->cacheKey($uuid));
                if (!is_array($loginUser) || (int) ($loginUser['user_id'] ?? 0) !== $userId) {
                    return null;
                }
                if ((int) ($loginUser['token_epoch'] ?? 0) !== $this->currentEpoch($userId)) {
                    return null;
                }

                $user = SysUser::with(['roles', 'posts', 'dept'])
                    ->where('user_id', $userId)
                    ->where('del_flag', '0')
                    ->find();
                if (!$user || (string) $user->status !== '0') {
                    $this->forceLogout($uuid);
                    return null;
                }

                if (!$this->credentialsMatch($loginUser, $user)) {
                    $this->forceLogout($uuid);
                    return null;
                }

                // 轮换：删除旧会话后签发（已持锁，走无锁内部方法）
                $this->forceLogout($uuid);
                return $this->createTokenUnlocked($user, (bool) ($loginUser['is_default_modify_pwd'] ?? false));
            });
        } catch (\Throwable) {
            return null;
        }
    }

    public function getLoginUser(?string $token): ?array
    {
        if (!$token) {
            return null;
        }
        try {
            $decoded = JWT::decode($token, new Key($this->secret(), 'HS256'));
            if (($decoded->type ?? 'access') !== 'access' || isset($decoded->client)) {
                return null;
            }
            $uuid = $decoded->login_user_key ?? null;
            if (!$uuid) {
                return null;
            }
            $loginUser = Cache::get($this->cacheKey($uuid));
            if (!$loginUser) {
                return null;
            }
            $userId = (int) ($loginUser['user_id'] ?? 0);
            if ((int) ($loginUser['token_epoch'] ?? 0) !== $this->currentEpoch($userId)) {
                $this->forceLogout($uuid);
                return null;
            }
            // 单点：当前有效会话不是本 token 则视为失效
            $current = Cache::get($this->userSessionsKey($userId));
            if (is_string($current) && $current !== '' && $current !== $uuid) {
                $this->forceLogout($uuid);
                return null;
            }
            return $loginUser;
        } catch (\Throwable) {
            return null;
        }
    }

    public function delLoginUser(?string $token): void
    {
        if (!$token) {
            return;
        }
        try {
            $decoded = JWT::decode($token, new Key($this->secret(), 'HS256'));
            $uuid = $decoded->login_user_key ?? null;
            if ($uuid) {
                $this->forceLogout($uuid);
            }
        } catch (\Throwable) {
        }
    }

    public function forceLogout(string $uuid): void
    {
        $session = Cache::get($this->cacheKey($uuid));
        Cache::delete($this->cacheKey($uuid));
        Cache::delete($this->refreshKey($uuid));
        $userId = (int) ($session['user_id'] ?? 0);
        if ($userId > 0) {
            $this->untrackUserSession($userId, $uuid);
        }
        $this->forgetTokenIndex($uuid);
    }

    public function invalidateUserSessions(int $userId): void
    {
        $this->withUserSessionLock($userId, function () use ($userId) {
            $this->invalidateUserSessionsUnlocked($userId);
        });
    }

    /**
     * 签发新会话（调用方须已持有用户会话锁）
     */
    private function createTokenUnlocked(SysUser $user, ?bool $isDefaultModifyPwd = null): array
    {
        $userId = (int) $user->user_id;
        // 停用/删除用户不得签发（登录后并发停用、刷新路径复用）
        $fresh = SysUser::with(['roles', 'posts', 'dept'])->where('user_id', $userId)->where('del_flag', '0')->find();
        if (!$fresh || (string) $fresh->status !== '0') {
            throw new \RuntimeException('用户已停用或删除，无法签发令牌');
        }

        if (!hash_equals((string) $fresh->getData('password'), (string) $user->getData('password'))) {
            throw new \RuntimeException('登录期间密码已变更，请重新登录');
        }
        $user = $fresh;
        // 校验成功后才作废旧会话，失败的旧密码登录不得踢掉当前会话。
        $this->invalidateUserSessionsUnlocked($userId);

        $uuid = $this->uuid();
        $accessExpire = (int) config('ruoyi.jwt_expire', 30);
        $refreshExpire = (int) config('ruoyi.jwt_refresh_expire', 10080);
        $now = time();
        $epoch = $this->currentEpoch($userId);

        $accessPayload = [
            'login_user_key' => $uuid,
            'userid'         => $userId,
            'type'           => 'access',
            'iat'            => $now,
            'exp'            => $now + ($accessExpire * 60),
        ];
        $refreshPayload = [
            'login_user_key' => $uuid,
            'userid'         => $userId,
            'type'           => 'refresh',
            'iat'            => $now,
            'exp'            => $now + ($refreshExpire * 60),
        ];

        $accessToken = JWT::encode($accessPayload, $this->secret(), 'HS256');
        $refreshToken = JWT::encode($refreshPayload, $this->secret(), 'HS256');

        $ip = (string) Request::ip();
        $ua = AddressUtils::parseUserAgent(Request::header('user-agent'));

        if ($isDefaultModifyPwd === null) {
            $initPassword = (string) (SysConfig::where('config_key', 'sys.user.initPassword')->value('config_value') ?: '123456');
            $initHintOn = (string) (SysConfig::where('config_key', 'sys.account.initPasswordModify')->value('config_value') ?: '1') === '1';
            $isDefaultModifyPwd = $initHintOn
                && $initPassword !== ''
                && password_verify($initPassword, (string) $user->password);
        }

        // 权限以库内最新用户为准
        $permissions = $this->permissionService->getMenuPermission($user);
        $roles = $user->roles ? $user->roles->column('role_key') : [];

        $loginUser = [
            'token_id'              => $uuid,
            'user_id'               => $userId,
            'user_name'             => $user->user_name,
            'dept_name'             => (string) ($user->dept->dept_name ?? ''),
            'login_time'            => $now * 1000,
            'expire_time'           => ($now + $accessExpire * 60) * 1000,
            'ipaddr'                => AddressUtils::normalizeIp($ip),
            'login_location'        => AddressUtils::getRealAddressByIP($ip),
            'browser'               => $ua['browser'],
            'os'                    => $ua['os'],
            'token_epoch'           => $epoch,
            'password_fingerprint'  => hash('sha256', (string) $user->getData('password')),
            'is_default_modify_pwd' => (bool) $isDefaultModifyPwd,
            'permissions'           => $permissions,
            'roles'                 => array_values(array_filter($roles)),
            'user'                  => $user->hidden(['password'])->toArray(),
        ];

        Cache::set($this->cacheKey($uuid), $loginUser, $refreshExpire * 60);
        Cache::set($this->refreshKey($uuid), true, $refreshExpire * 60);
        $this->trackUserSession($userId, $uuid, $refreshExpire);
        $this->rememberTokenIndex($uuid);

        return [
            'token'        => $accessToken,
            'refreshToken' => $refreshToken,
            'expiresIn'    => $accessExpire * 60,
        ];
    }

    private function invalidateUserSessionsUnlocked(int $userId): void
    {
        $this->bumpEpoch($userId);
        $uuids = $this->sessionUuidsForUser($userId);
        foreach ((array) (Cache::get(self::INDEX_KEY, []) ?: []) as $uuid) {
            $cached = Cache::get($this->cacheKey((string) $uuid));
            if (is_array($cached) && (int) ($cached['user_id'] ?? 0) === $userId) {
                $uuids[] = (string) $uuid;
            }
        }
        foreach (array_unique($uuids) as $uuid) {
            Cache::delete($this->cacheKey($uuid));
            Cache::delete($this->refreshKey($uuid));
            $this->forgetTokenIndex($uuid);
        }
        Cache::delete($this->userSessionsKey($userId));
    }

    /**
     * 同一用户的签发 / 刷新 / 撤销串行化，避免刷新与停用竞态
     * @template T
     * @param callable():T $fn
     * @return T
     */
    private function withUserSessionLock(int $userId, callable $fn): mixed
    {
        return $this->withCacheLock('lock:user_session:' . $userId, $fn);
    }

    private function withCacheLock(string $key, callable $fn): mixed
    {
        $token = null;
        for ($i = 0; $i < 40; $i++) {
            $token = CacheLock::acquire($key, 15);
            if ($token !== null) {
                break;
            }
            usleep(50000);
        }
        if ($token === null) {
            throw new \RuntimeException('用户会话繁忙，请稍后重试');
        }
        try {
            return $fn();
        } finally {
            CacheLock::release($key, $token);
        }
    }

    public function getTokenFromRequest(): ?string
    {
        $header = (string) Request::header('Authorization', '');
        if (str_starts_with($header, 'Bearer ')) {
            return substr($header, 7);
        }

        // Swagger iframe 无法自定义请求头：仅文档路径接受同源 Admin-Token Cookie
        $path = ltrim((string) Request::pathinfo(), '/');
        if (str_starts_with($path, 'swagger-ui') || str_starts_with($path, 'v3/api-docs')) {
            $cookieToken = Request::cookie('Admin-Token');
            if (is_string($cookieToken) && $cookieToken !== '') {
                return $cookieToken;
            }
        }

        return null;
    }

    public function getOnlineUsers(): array
    {
        $index = Cache::get(self::INDEX_KEY, []) ?: [];
        $byUser = [];
        $nowMs = (int) (microtime(true) * 1000);

        foreach ((array) $index as $uuid) {
            $uuid = (string) $uuid;
            $user = Cache::get($this->cacheKey($uuid));
            if (!is_array($user)) {
                continue;
            }
            $userId = (int) ($user['user_id'] ?? 0);
            $tokenId = (string) ($user['token_id'] ?? $user['token'] ?? $uuid);
            if ($userId <= 0) {
                continue;
            }
            if ((int) ($user['token_epoch'] ?? 0) !== $this->currentEpoch($userId)) {
                continue;
            }
            $expireTime = (int) ($user['expire_time'] ?? 0);
            // expire_time 对齐 access；会话本身与 refresh 同寿，这里只作兜底
            if ($expireTime > 0 && $expireTime < $nowMs - 7 * 86400 * 1000) {
                continue;
            }

            $current = Cache::get($this->userSessionsKey($userId));
            if (is_string($current) && $current !== '' && $current !== $tokenId) {
                continue;
            }

            $row = [
                'token_id'       => $tokenId,
                'user_name'      => (string) ($user['user_name'] ?? $user['username'] ?? ''),
                'dept_name'      => (string) ($user['dept_name'] ?? ''),
                'ipaddr'         => (string) ($user['ipaddr'] ?? ''),
                'login_location' => (string) ($user['login_location'] ?? ''),
                'browser'        => (string) ($user['browser'] ?? ''),
                'os'             => (string) ($user['os'] ?? ''),
                'login_time'     => (int) ($user['login_time'] ?? 0),
                'user_id'        => $userId,
            ];

            $prev = $byUser[$userId] ?? null;
            if (!$prev || $row['login_time'] >= (int) ($prev['login_time'] ?? 0)) {
                $byUser[$userId] = $row;
            }
        }

        // 监控列表只读取快照，不能修复或覆盖正在轮换的会话及索引。
        $list = array_values($byUser);
        usort($list, fn($a, $b) => ((int) ($b['login_time'] ?? 0)) <=> ((int) ($a['login_time'] ?? 0)));
        // 列表不暴露内部 user_id
        return array_map(static function (array $row) {
            unset($row['user_id']);
            return $row;
        }, $list);
    }

    private function trackUserSession(int $userId, string $uuid, int $expireMinutes): void
    {
        Cache::set(
            $this->userSessionsKey($userId),
            $uuid,
            max($expireMinutes, 60 * 24 * 7) * 60
        );
    }

    private function untrackUserSession(int $userId, string $uuid): void
    {
        $key = $this->userSessionsKey($userId);
        $current = Cache::get($key);
        if (is_array($current)) {
            $list = array_values(array_filter($current, fn($id) => $id !== $uuid));
            if ($list === []) {
                Cache::delete($key);
            } else {
                Cache::set($key, $list, 7 * 86400);
            }
        } elseif ($current === $uuid) {
            Cache::delete($key);
        }
        $this->forgetTokenIndex($uuid);
    }

    /** @return list<string> */
    private function sessionUuidsForUser(int $userId): array
    {
        $current = Cache::get($this->userSessionsKey($userId));
        if (is_string($current) && $current !== '') {
            return [$current];
        }
        if (is_array($current)) {
            return array_values(array_map('strval', $current));
        }
        return [];
    }

    private function rememberTokenIndex(string $uuid): void
    {
        $this->withCacheLock('lock:login_tokens_index', function () use ($uuid) {
            // 在写入锁内清理过期项，避免只读监控列表导致索引持续增长。
            $index = array_values(array_filter(Cache::get(self::INDEX_KEY, []) ?: [],
                fn ($id) => is_array(Cache::get($this->cacheKey((string) $id)))));
            if (!in_array($uuid, $index, true)) {
                $index[] = $uuid;
                Cache::set(self::INDEX_KEY, array_values($index), 7 * 86400);
            }
        });
    }

    private function forgetTokenIndex(string $uuid): void
    {
        $this->withCacheLock('lock:login_tokens_index', function () use ($uuid) {
            $index = array_values(array_filter(Cache::get(self::INDEX_KEY, []) ?: [], fn($id) => $id !== $uuid));
            Cache::set(self::INDEX_KEY, $index, 7 * 86400);
        });
    }

    public function credentialsMatch(array $session, SysUser $user): bool
    {
        // 旧会话无指纹时保持兼容；新会话绑定签发时的密码版本。
        return !isset($session['password_fingerprint']) || hash_equals(
            (string) $session['password_fingerprint'],
            hash('sha256', (string) $user->getData('password'))
        );
    }

    private function currentEpoch(int $userId): int
    {
        return (int) Cache::get($this->epochKey($userId), 0);
    }

    private function bumpEpoch(int $userId): void
    {
        Cache::set($this->epochKey($userId), $this->currentEpoch($userId) + 1, 0);
    }

    private function epochKey(int $userId): string
    {
        return 'user_token_epoch:' . $userId;
    }

    private function userSessionsKey(int $userId): string
    {
        return 'login_user_sessions:' . $userId;
    }

    private function cacheKey(string $uuid): string
    {
        return config('ruoyi.token_prefix', 'login_tokens:') . $uuid;
    }

    private function refreshKey(string $uuid): string
    {
        return 'refresh_tokens:' . $uuid;
    }

    private function secret(): string
    {
        $secret = (string) config('ruoyi.jwt_secret');
        if ($secret === '') {
            throw new \RuntimeException('JWT secret is not configured');
        }
        return $secret;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
}
