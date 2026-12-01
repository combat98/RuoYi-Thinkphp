<?php
declare(strict_types=1);

namespace app\modules\generator\openapi\spec;

use OpenApi\Attributes as OA;

/**
 * OpenAPI 根信息与安全方案（swagger-php 扫描入口）
 */
#[OA\Info(
    title: 'RuoYi-ThinkPHP API',
    version: '1.0.0',
    description: '若依 ThinkPHP 8 后端接口文档。支持按模块分组与关键词搜索。'
)]
#[OA\SecurityScheme(
    securityScheme: 'Authorization',
    type: 'http',
    scheme: 'bearer',
    bearerFormat: 'JWT',
    description: 'JWT Token，格式：Bearer {token}'
)]
#[OA\Tag(name: '认证授权')]
#[OA\Tag(name: '系统管理')]
#[OA\Tag(name: '系统监控')]
#[OA\Tag(name: '系统工具')]
#[OA\Tag(name: '公共接口')]
class OpenApiRoot
{
}
