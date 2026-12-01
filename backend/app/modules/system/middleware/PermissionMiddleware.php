<?php
declare(strict_types=1);

namespace app\modules\system\middleware;

use app\core\http\response\AjaxResult;
use app\core\http\response\HttpStatus;
use app\modules\system\security\PermissionService;
use app\modules\system\model\SysUser;
use Closure;
use think\Request;
use think\Response;

class PermissionMiddleware
{
    public function __construct(
        private PermissionService $permissionService = new PermissionService(),
    ) {
    }

    public function handle(Request $request, Closure $next, string $permission = ''): Response
    {
        if ($permission === '') {
            return AjaxResult::error('权限标识不能为空', HttpStatus::FORBIDDEN);
        }
        /** @var SysUser|null $user */
        $user = $request->authUser ?? null;
        if (!$user || !$this->permissionService->hasPerms($user, $permission)) {
            return AjaxResult::error('没有权限，请联系管理员授权', HttpStatus::FORBIDDEN);
        }
        return $next($request);
    }
}
