<?php
declare(strict_types=1);

namespace app\modules\mp\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\BaseController;
use app\modules\mp\service\MpUserService;
use app\modules\mp\validate\MpUserValidate;
use think\App;

class UserController extends BaseController
{
    public function __construct(
        App $app,
        protected MpUserService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        [$rows, $total] = $this->service->list(
            CamelCase::requestToSnake($this->request->param()), $this->pageNum(), $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    public function getInfo($mpUserId)
    {
        try {
            return $this->data($this->service->find((int) $mpUserId)->toArray());
        } catch (\RuntimeException $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('小程序用户', 2)]
    public function edit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, MpUserValidate::class . '.edit');
        try {
            $this->service->update((int) $data['mp_user_id'], $data);
            return $this->success();
        } catch (\InvalidArgumentException|\RuntimeException $e) {
            return $this->exceptionResponse($e);
        }
    }

    #[OperLog('小程序用户', 2)]
    public function changeStatus()
    {
        $this->validate(CamelCase::requestToSnake($this->request->put()), MpUserValidate::class . '.status');
        return $this->edit();
    }

    #[OperLog('小程序用户', 3)]
    public function remove($mpUserIds)
    {
        $this->service->remove(explode(',', (string) $mpUserIds));
        return $this->success();
    }
}
