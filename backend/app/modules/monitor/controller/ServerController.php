<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\core\BaseController;
use app\modules\monitor\service\ServerService;
use think\App;

/** 服务监控接口，系统探测由服务层完成。 */
class ServerController extends BaseController
{
    public function __construct(
        App $app,
        protected ServerService $serverService,
    ) {
        parent::__construct($app);
    }

    public function getInfo()
    {
        return $this->data($this->serverService->snapshot());
    }
}
