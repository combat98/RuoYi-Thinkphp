<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\infrastructure\logging\OperLog;
use app\core\exception\BusinessException;
use app\core\BaseController;
use think\App;
use app\modules\monitor\service\MonitorLogService;

class LogininforController extends BaseController
{
    public function __construct(
        App $app,
        protected MonitorLogService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        [$rows, $total] = $this->service->logininforList(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    #[OperLog('登录日志', 5)]
    public function export()
    {
        return $this->service->logininforExport($this->request->param());
    }

    public function unlock($userName)
    {
        try {
            $this->service->unlockUser((string) $userName);
            return $this->success('用户' . trim((string) $userName) . '解锁成功');
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    public function remove($infoIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $infoIds)));
        $this->service->logininforRemove($ids);
        return $this->success();
    }

    #[OperLog('登录日志', 9)]
    public function clean()
    {
        $this->service->logininforClean();
        return $this->success();
    }
}
