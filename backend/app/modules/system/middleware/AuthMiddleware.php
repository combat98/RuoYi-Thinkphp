<?php
declare(strict_types=1);

namespace app\modules\system\middleware;

use app\modules\system\security\TokenService;
use app\core\http\response\AjaxResult;
use app\core\http\response\HttpStatus;
use app\modules\system\model\SysUser;
use Closure;
use think\Request;
use think\Response;

class AuthMiddleware
{
    public function __construct(
        private TokenService $tokenService = new TokenService(),
    ) {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $token = $this->tokenService->getTokenFromRequest();
        $loginUser = $this->tokenService->getLoginUser($token);
        if (!$loginUser) {
            return AjaxResult::error('认证失败，无法访问系统资源', HttpStatus::UNAUTHORIZED);
        }

        $userId = (int) ($loginUser['user_id'] ?? 0);
        $user = SysUser::with([
            'roles' => function ($q) {
                $q->field('sys_role.role_id,role_key,role_name,status,del_flag,data_scope');
            },
            'dept' => function ($q) {
                $q->field('dept_id,dept_name,parent_id,status,del_flag');
            },
            'posts',
        ])->field('user_id,dept_id,user_name,nick_name,user_type,email,phonenumber,sex,avatar,password,status,del_flag,login_ip,login_date,pwd_update_date,create_by,create_time,remark')
            ->where('del_flag', '0')
            ->find($userId);

        if (!$user || $user->status !== '0' || !$this->tokenService->credentialsMatch($loginUser, $user)) {
            return AjaxResult::error('认证失败，无法访问系统资源', HttpStatus::UNAUTHORIZED);
        }

        $request->loginUser = $loginUser;
        $request->authUser = $user;
        return $next($request);
    }
}
