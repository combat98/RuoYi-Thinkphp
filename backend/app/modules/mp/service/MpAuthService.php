<?php
declare(strict_types=1);

namespace app\modules\mp\service;

use app\infrastructure\http\AddressUtils;
use app\core\exception\BusinessException;
use app\core\BaseService;
use app\infrastructure\logging\model\SysLogininfor;
use app\modules\mp\model\MpUser;
use think\facade\Db;

class MpAuthService extends BaseService
{
    public function __construct(
        private WechatMpService $wechat = new WechatMpService(),
        private MpTokenService $tokens = new MpTokenService(),
        private MpUserService $users = new MpUserService(),
    ) {
    }

    public function loginByCode(string $code, array $profile = []): array
    {
        $session = $this->wechat->code2Session($code);
        $openid = $session['openid'];
        $fields = $this->users->profileFields($profile);
        $user = MpUser::where('openid', $openid)->find();
        if (!$user) {
            try {
                $user = new MpUser();
                $user->save(array_merge([
                    'openid' => $openid, 'unionid' => $session['unionid'] ?: null,
                    'nick_name' => '微信用户' . substr($openid, -8), 'avatar' => '',
                    'phonenumber' => '', 'sex' => '2', 'status' => '0',
                    'token_version' => 0, 'remark' => '微信小程序注册',
                ], $fields));
            } catch (\Throwable $e) {
                // 同一 openid 并发注册：只复用已经成功创建的用户，不吞掉其他数据库错误。
                $user = MpUser::where('openid', $openid)->find();
                if (!$user) {
                    throw $e;
                }
            }
        }
        $user = Db::transaction(function () use ($user, $fields, $session) {
            $fresh = MpUser::where('mp_user_id', (int) $user->mp_user_id)->lock(true)->find();
            if (!$fresh || !$fresh->isNormal()) {
                throw new BusinessException('对不起，您的账号已停用');
            }
            $fresh->save(array_merge($fields, [
                'unionid' => $session['unionid'] ?: $fresh->unionid,
                'login_ip' => request()->ip(), 'login_date' => date('Y-m-d H:i:s'),
            ]));
            return $fresh;
        });
        $token = $this->tokens->createToken($user);
        // 日志故障不影响已经成功签发的会话，不记录 session_key/code/token。
        try {
            $ua = AddressUtils::parseUserAgent(request()->header('user-agent'));
            SysLogininfor::create([
                'user_name' => 'mp:' . mb_substr($openid, 0, 40),
                'ipaddr' => AddressUtils::normalizeIp(request()->ip()),
                'login_location' => '', 'browser' => $ua['browser'], 'os' => 'WeChat MiniProgram',
                'status' => '0', 'msg' => '小程序登录成功', 'login_time' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            trace('小程序登录日志写入失败', 'error');
        }
        return ['token' => $token, 'user' => $user->toArray()];
    }
}
