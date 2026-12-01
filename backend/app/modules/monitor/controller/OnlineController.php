<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\modules\system\security\TokenService;
use app\core\BaseController;
use think\App;

class OnlineController extends BaseController
{
    public function __construct(
        App $app,
        protected TokenService $tokenService,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $users = $this->tokenService->getOnlineUsers();
        $ipaddr = (string) $this->request->param('ipaddr', '');
        $userName = (string) $this->request->param('userName', '');
        if ($ipaddr !== '' || $userName !== '') {
            $users = array_values(array_filter($users, function ($u) use ($ipaddr, $userName) {
                $ok = true;
                if ($ipaddr !== '') {
                    $ok = $ok && str_contains((string) ($u['ipaddr'] ?? ''), $ipaddr);
                }
                if ($userName !== '') {
                    $name = (string) ($u['user_name'] ?? $u['username'] ?? '');
                    $ok = $ok && str_contains($name, $userName);
                }
                return $ok;
            }));
        }
        return $this->table($users, count($users));
    }

    public function forceLogout($tokenId)
    {
        $this->tokenService->forceLogout((string) $tokenId);
        return $this->success();
    }
}
