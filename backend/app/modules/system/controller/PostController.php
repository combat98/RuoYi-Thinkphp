<?php
declare(strict_types=1);

namespace app\modules\system\controller;

use app\infrastructure\logging\OperLog;
use app\common\utils\CamelCase;
use app\core\exception\BusinessException;
use app\core\BaseController;
use think\App;
use app\modules\system\service\PostService;
use app\modules\system\validate\PostValidate;

class PostController extends BaseController
{
    public function __construct(
        App $app,
        protected PostService $service,
    ) {
        parent::__construct($app);
    }

    public function list()
    {
        [$rows, $total] = $this->service->list(
            $this->request->param(),
            $this->pageNum(),
            $this->pageSize()
        );
        return $this->table($rows, $total);
    }

    public function optionselect()
    {
        return $this->data($this->service->optionselect());
    }

    public function getInfo($postId)
    {
        $post = $this->service->detail((int) $postId);
        return $post ? $this->data($post) : $this->error('岗位不存在');
    }

    #[OperLog('岗位管理', 1)]
    public function add()
    {
        $data = CamelCase::requestToSnake($this->request->post());
        $data = array_intersect_key($data, array_flip(PostService::WRITE_FIELDS));
        $this->validate($data, PostValidate::class . '.add');
        $this->service->create($data, $this->getUsername());
        return $this->success();
    }

    #[OperLog('岗位管理', 2)]
    public function edit()
    {
        $data = CamelCase::requestToSnake($this->request->put());
        $this->validate($data, PostValidate::class . '.edit');
        try {
            $this->service->update($data, $this->getUsername());
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('岗位管理', 3)]
    public function remove($postIds)
    {
        $ids = array_filter(array_map('intval', explode(',', (string) $postIds)));
        try {
            $this->service->remove($ids);
            return $this->success();
        } catch (BusinessException $e) {
            return $this->error($e->getMessage(), $e->getBusinessCode());
        }
    }

    #[OperLog('岗位管理', 5)]
    public function export()
    {
        return $this->service->export($this->request->param());
    }
}
