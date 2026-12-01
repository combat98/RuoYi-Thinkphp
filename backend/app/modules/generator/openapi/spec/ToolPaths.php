<?php
declare(strict_types=1);

namespace app\modules\generator\openapi\spec;

use OpenApi\Attributes as OA;

/**
 * Tool 模块 OpenAPI 路径定义（swagger-php）
 */
class ToolPaths
{
    #[OA\Get(
        path: '/v3/api-docs',
        operationId: 'swagger_docs',
        summary: 'OpenAPI 文档(全部)',
        tags: ['系统工具'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function swagger_docs(): void
    {
    }

    #[OA\Get(
        path: '/v3/api-docs/{group}',
        operationId: 'swagger_docs_group',
        summary: 'OpenAPI 文档(分组)',
        tags: ['系统工具'],
        security: [['Authorization' => []]],
        parameters: [new OA\PathParameter(name: 'group', required: true, schema: new OA\Schema(type: 'string'))],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function swagger_docs_group(): void
    {
    }

    #[OA\Get(
        path: '/swagger-ui',
        operationId: 'swagger_ui',
        summary: 'API 文档 (Scalar)',
        tags: ['系统工具'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function swagger_ui(): void
    {
    }
}
