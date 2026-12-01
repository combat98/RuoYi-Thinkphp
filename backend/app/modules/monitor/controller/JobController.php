<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use think\App;
use app\modules\monitor\service\JobService;

class JobController extends BaseController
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
        [$rows, $total] = $this->service->list($params, $this->pageNum(), $this->pageSize());
        return $this->table($rows, $total);
    }

    public function getInfo($jobId)
    {
        try {
            return $this->data($this->service->detail((int) $jobId));
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 1)]
    public function add()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->post());
            $this->service->create($data, $this->getUsername() ?: 'admin');
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 2)]
    public function edit()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $this->service->update($data, $this->getUsername() ?: 'admin');
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 2)]
    public function changeStatus()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $this->service->changeStatus(
                (int) ($data['job_id'] ?? 0),
                (string) ($data['status'] ?? '1'),
                $this->getUsername() ?: 'admin'
            );
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 2)]
    public function run()
    {
        try {
            $data = CamelCase::requestToSnake($this->request->put());
            $this->service->run((int) ($data['job_id'] ?? 0));
            return $this->success('执行成功');
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 3)]
    public function remove($jobIds)
    {
        try {
            $ids = array_filter(array_map('intval', explode(',', (string) $jobIds)));
            $this->service->remove($ids);
            return $this->success();
        } catch (\Throwable $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('定时任务', 5)]
    public function export()
    {
        $params = CamelCase::requestToSnake(array_merge($this->request->param(), $this->request->post()));
        return $this->service->export($params);
    }
}
