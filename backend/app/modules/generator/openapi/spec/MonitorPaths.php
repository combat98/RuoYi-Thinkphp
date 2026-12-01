<?php
declare(strict_types=1);

namespace app\modules\generator\openapi\spec;

use OpenApi\Attributes as OA;

/**
 * Monitor 模块 OpenAPI 路径定义（swagger-php）
 */
class MonitorPaths
{
    #[OA\Get(
        path: '/monitor/operlog/list',
        operationId: 'operlog_list',
        summary: '操作日志列表',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function operlog_list(): void
    {
    }

    #[OA\Delete(
        path: '/monitor/operlog/{operIds}',
        operationId: 'operlog_remove',
        summary: '删除操作日志',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'operIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function operlog_remove(): void
    {
    }

    #[OA\Delete(
        path: '/monitor/operlog/clean',
        operationId: 'operlog_clean',
        summary: '清空操作日志',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function operlog_clean(): void
    {
    }

    #[OA\Get(
        path: '/monitor/logininfor/list',
        operationId: 'logininfor_list',
        summary: '登录日志列表',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function logininfor_list(): void
    {
    }

    #[OA\Delete(
        path: '/monitor/logininfor/{infoIds}',
        operationId: 'logininfor_remove',
        summary: '删除登录日志',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'infoIds', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function logininfor_remove(): void
    {
    }

    #[OA\Delete(
        path: '/monitor/logininfor/clean',
        operationId: 'logininfor_clean',
        summary: '清空登录日志',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function logininfor_clean(): void
    {
    }

    #[OA\Get(
        path: '/monitor/online/list',
        operationId: 'online_list',
        summary: '在线用户',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\QueryParameter(name: 'pageNum', required: false, schema: new OA\Schema(type: 'integer', example: 1)), new OA\QueryParameter(name: 'pageSize', required: false, schema: new OA\Schema(type: 'integer', example: 10))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function online_list(): void
    {
    }

    #[OA\Delete(
        path: '/monitor/online/{tokenId}',
        operationId: 'online_force',
        summary: '强退用户',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'tokenId', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function online_force(): void
    {
    }

    #[OA\Get(
        path: '/monitor/cache',
        operationId: 'cache_info',
        summary: '缓存监控',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function cache_info(): void
    {
    }

    #[OA\Get(
        path: '/monitor/server',
        operationId: 'server_info',
        summary: '服务监控',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function server_info(): void
    {
    }

    #[OA\Get(
        path: '/monitor/druid',
        operationId: 'druid_info',
        summary: '数据源连接监控',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function druid_info(): void
    {
    }

    #[OA\Get(
        path: '/monitor/druid/tables',
        operationId: 'druid_tables',
        summary: '数据表监控',
        tags: ['系统监控'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function druid_tables(): void
    {
    }
}
