<?php
declare(strict_types=1);

namespace app\modules\generator\openapi\spec;

use OpenApi\Attributes as OA;

/**
 * Auth 模块 OpenAPI 路径定义（swagger-php）
 */
class AuthPaths
{
    #[OA\Get(
        path: '/captchaImage',
        operationId: 'auth_captcha',
        summary: '获取验证码',
        tags: ['认证授权'],
        security: [],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function auth_captcha(): void
    {
    }

    #[OA\Post(
        path: '/login',
        operationId: 'auth_login',
        summary: '用户登录',
        tags: ['认证授权'],
        security: [],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
                properties: [
                    new OA\Property(property: 'username', type: 'string'),
                    new OA\Property(property: 'password', type: 'string'),
                    new OA\Property(property: 'code', type: 'string'),
                    new OA\Property(property: 'uuid', type: 'string'),
                ],
            )
        )
    )]
    public function auth_login(): void
    {
    }

    #[OA\Post(
        path: '/register',
        operationId: 'auth_register',
        summary: '用户注册',
        tags: ['认证授权'],
        security: [],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function auth_register(): void
    {
    }

    #[OA\Post(
        path: '/refresh',
        operationId: 'auth_refresh',
        summary: '刷新令牌',
        tags: ['认证授权'],
        security: [],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function auth_refresh(): void
    {
    }

    #[OA\Post(
        path: '/logout',
        operationId: 'auth_logout',
        summary: '退出登录',
        tags: ['认证授权'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function auth_logout(): void
    {
    }

    #[OA\Get(
        path: '/getInfo',
        operationId: 'auth_getInfo',
        summary: '获取用户信息',
        tags: ['认证授权'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function auth_getInfo(): void
    {
    }

    #[OA\Get(
        path: '/getRouters',
        operationId: 'auth_getRouters',
        summary: '获取路由菜单（可按业务模块过滤）',
        tags: ['认证授权'],
        security: [['Authorization' => []]],
        parameters: [
            new OA\QueryParameter(name: 'moduleCode', required: false, schema: new OA\Schema(type: 'string', example: 'system')),
        ],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function auth_getRouters(): void
    {
    }

    #[OA\Get(
        path: '/getModules',
        operationId: 'auth_getModules',
        summary: '当前用户可访问业务模块',
        tags: ['认证授权'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ]
    )]
    public function auth_getModules(): void
    {
    }

    #[OA\Post(
        path: '/unlockscreen',
        operationId: 'auth_unlock',
        summary: '解锁屏幕',
        tags: ['认证授权'],
        security: [['Authorization' => []]],
        parameters: [],
        responses: [
            new OA\Response(response: 200, description: '成功'),
            new OA\Response(response: 401, description: '未认证'),
        ],
        requestBody: new OA\RequestBody(
            required: false,
            content:             new OA\JsonContent(
                type: 'object',
            )
        )
    )]
    public function auth_unlock(): void
    {
    }
}
