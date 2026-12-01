<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\infrastructure\logging\OperLog as OperLogAttr;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\monitor\service\JobService;

class JobLogController extends BaseController
{
    public function __construct(
        App $app,
        protected JobService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        $params = CamelCase::requestToSnake($this->request->param());
        $raw = $this->request->param();
        if (isset($raw['params']) && is_array($raw['params'])) {
            $params['params'] = $raw['params'];
        }
        [$rows, $total] = $this->service->logList($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    public function getInfo($jobLogId)
    {
        try {
            return $this->data($this->service->logDetail((int) $jobLogId));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLogAttr('定时任务', 9)]
    public function clean()
    {
        $this->service->logClean();
        return $this->success();
    }

    #[OperLogAttr('定时任务', 3)]
    public function remove($jobLogIds)
    {
        try {
            $ids = array_filter(array_map('intval', explode(',', (string) $jobLogIds)));
            $this->service->logRemove($ids);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLogAttr('定时任务', 5)]
    public function export()
    {
        $params = CamelCase::requestToSnake(array_merge($this->request->param(), $this->request->post()));
        $raw = $this->request->param();
        if (isset($raw['params']) && is_array($raw['params'])) {
            $params['params'] = $raw['params'];
        }
        return $this->service->logExport($params);
    }
}
