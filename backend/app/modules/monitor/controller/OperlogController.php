<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\infrastructure\logging\OperLog as OperLogAttr;
use app\core\exception\BusinessException;
use app\core\BaseController;
use think\App;
use app\modules\monitor\service\MonitorLogService;

class OperlogController extends BaseController
{
    public function __construct(
        App $app,
        protected MonitorLogService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        [$rows, $total] = $this->service->operlogList(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    #[OperLogAttr('操作日志', OperLogAttr::EXPORT)]
    public function export()
    {
        return $this->service->operlogExport($this->request->param());
    }

    #[OperLogAttr('操作日志', OperLogAttr::DELETE)]
    public function remove($operIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $operIds)));
        try {
            $this->service->operlogRemove($ids);
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLogAttr('操作日志', OperLogAttr::CLEAN)]
    public function clean()
    {
        $this->service->operlogClean();
        return $this->success();
    }
}
