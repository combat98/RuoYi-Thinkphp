<?php
declare(strict_types=1);

namespace app\modules\mp\middleware;

use app\core\http\response\AjaxResult;
use app\modules\mp\model\MpUser;
use app\modules\mp\service\MpTokenService;
use Closure;
use think\Request;
use think\Response;

class MpAuthMiddleware
{
    public function __construct(
        private MpTokenService $tokenService = new MpTokenService(),
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $session = $this->tokenService->getLoginUser($this->tokenService->getTokenFromRequest());
        $user = $session ? MpUser::find((int) $session['mp_user_id']) : null;
        if (!$user || !$user->isNormal() || (int) $user->token_version !== (int) $session['token_version']) {
            return AjaxResult::error('登录已失效，请重新登录', 401);
        }
        $request->mpAuthUser = $user;
        return $next($request);
    }
}
