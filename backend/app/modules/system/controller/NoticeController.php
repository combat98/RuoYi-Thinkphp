<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\core\http\response\AjaxResult;
use app\common\utils\CamelCase;
use app\modules\system\security\PermissionService;
use app\core\BaseController;
use think\App;
use app\modules\system\service\NoticeService;

class NoticeController extends BaseController
{
    public function __construct(
        App $app,
        protected NoticeService $service,
        protected PermissionService $permissionService,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        [$rows, $total] = $this->service->list($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    public function getInfo($noticeId)
    {
        try {
            $info = $this->service->info((int) $noticeId);
            // 无公告查询权限时，仅允许查看正常状态公告（顶部铃铛）
            $user = $this->getAuthUser();
            $canManage = $user && $this->permissionService->hasPerms($user, 'system:notice:query');
            if (!$canManage && (string) ($info['status'] ?? '') !== '0') {
                return $this->error('公告不存在或已关闭');
            }
            return $this->data($info);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('通知公告', 1)]
    public function add()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->post());
            $this->service->create($data, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('通知公告', 2)]
    public function edit()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $this->service->update($data, $this->getUsername());
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('通知公告', 3)]
    public function remove($noticeIds)
    {
        try {
            $ids = explode(',', (string) $noticeIds);
            $this->service->remove($ids);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** 顶部铃铛列表（登录即可） */
    public function listTop()
    {
        [$items, $unread] = $this->service->listTop($this->getUserId());
        return AjaxResult::raw([
            'code' => 200,
            'msg' => '操作成功',
            'data' => $items,
            'unread_count' => $unread,
        ]);
    }

    /** 标记单条已读 */
    public function markRead()
    {
        try {
            $noticeId = (int) $this->request->param('noticeId', 0);
            $this->service->markRead($this->getUserId(), [$noticeId]);
            return $this->success('标记成功');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** 全部已读：忽略前端传入的局部 ids，标记当前用户全部未读公告 */
    public function markReadAll()
    {
        try {
            $this->service->markAllRead($this->getUserId());
            return $this->success('标记成功');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    /** 已读用户列表 */
    public function readUsers()
    {
        try {
            $noticeId = (int) $this->request->param('noticeId', 0);
            $search = $this->request->param('searchValue');
            [$rows, $total] = $this->service->readUsers(
                $noticeId,
                is_string($search) ? $search : null,
                $this->pageNum(),
                $this->pageSize(),
                $this->getAuthUser()
            );
            return $this->table($rows, $total);
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }
}
