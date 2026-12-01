<?php
declare(strict_types=1);

namespace app\modules\monitor\controller;

use app\core\BaseController;
use app\modules\monitor\service\DatabaseMonitorService;
use think\App;
use think\Response;

/** 兼容现有 Druid 监控路由，统一包装数据库监控数据。 */
class DruidController extends BaseController
{
    public function __construct(
        App $app,
        private DatabaseMonitorService $service,
    ) {
        parent::__construct($app);
    }

    /** 返回当前数据库的连接状态。 */
    public function getInfo(): Response
    {
        return $this->data($this->service->getInfo());
    }

    /** 接收原有表名筛选参数并返回表统计。 */
    public function tables(): Response
    {
        $tableName = trim((string) $this->request->param('tableName', ''));
        return $this->data($this->service->tables($tableName));
    }
}
