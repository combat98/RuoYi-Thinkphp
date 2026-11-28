<?php
declare(strict_types=1);

namespace app\core;

/**
 * 业务服务基础类
 *
 * 依赖通过构造函数注入；禁止在业务方法中随意 new 其他 Service。
 * Service 本身保持无状态，不缓存当前用户或 Request。
 */
abstract class BaseService
{
}
