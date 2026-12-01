<?php
declare(strict_types=1);

namespace app\modules\generator\controller;

use app\modules\system\security\TokenService;
use app\modules\generator\openapi\OpenApiBuilder;
use app\core\BaseController;
use think\App;
use think\Response;

/**
 * OpenAPI 文档（swagger-php 生成 + Scalar 展示）
 */
class SwaggerController extends BaseController
{
    public function __construct(
        App $app,
        protected OpenApiBuilder $builder,
        protected TokenService $tokenService,
    ) {
        parent::__construct($app);
    }

    /**
     * OpenAPI JSON：/v3/api-docs 或 /v3/api-docs/{group}
     */
    public function docs($group = null)
    {
        $group = $group ?: $this->request->param('group');
        if (!$group) {
            $path = ltrim((string) $this->request->pathinfo(), '/');
            if (preg_match('#^v3/api-docs/([^/]+)/?$#', $path, $m)) {
                $group = $m[1];
            }
        }
        // 开发态前端经 Vite 代理访问时，文档 servers 需指向 /dev-api
        $referer = (string) $this->request->header('referer', '');
        $devProxy = str_contains($referer, '/dev-api/')
            || preg_match('/:(5173|5175|5176)(?:\/|$)/', $referer) === 1
            || $this->request->param('proxy') === 'dev-api';
        $doc = $this->builder->build(is_string($group) ? $group : null, $devProxy);

        return json($doc)->header([
            'Cache-Control' => 'no-store',
        ]);
    }

    /**
     * Scalar API Reference：分组切换 + Bearer 预填
     */
    public function ui()
    {
        $groupsJson = json_encode(
            $this->builder->groups(),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
        // iframe 无法自定义导航请求头：把当前已鉴权 Token 写入页面，供拉取 OpenAPI / Try it out 使用
        $tokenJson = json_encode(
            (string) ($this->tokenService->getTokenFromRequest() ?? ''),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS
        );

        $html = <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>RuoYi-ThinkPHP API Docs</title>
  <style>
    html, body { margin: 0; padding: 0; height: 100%; background: #fafafa; }
    #app { min-height: 100vh; }
  </style>
</head>
<body>
  <div id="app"></div>
  <script type="module">
    import { createApiReference } from 'https://cdn.jsdelivr.net/npm/@scalar/api-reference/esm.js'

    const path = window.location.pathname || ''
    const port = window.location.port || ''
    const onDevApi = path === '/dev-api' || path.indexOf('/dev-api/') === 0
    const vitePorts = { '5173': 1, '5175': 1, '5176': 1 }
    const base = (onDevApi || vitePorts[port]) ? '/dev-api' : ''

    let token = {$tokenJson} || ''
    if (!token) {
      for (const part of (document.cookie || '').split(';')) {
        const p = part.trim()
        if (p.indexOf('Admin-Token=') === 0) {
          token = decodeURIComponent(p.substring('Admin-Token='.length))
        }
      }
    }

    const groups = {$groupsJson}
    const sources = groups.map((g) => {
      const suffix = g.key === 'all' ? '' : ('/' + g.key)
      return {
        title: g.name,
        slug: g.key,
        url: base + '/v3/api-docs' + suffix,
        default: g.key === 'all',
      }
    })

    createApiReference('#app', {
      sources,
      darkMode: false,
      hideClientButton: true,
      // 关闭本地开发态的 Developer Tools 与 Ask AI
      showDeveloperTools: 'never',
      agent: { disabled: true },
      // Scalar 界面中文（OpenAPI 正文本身已是中文）
      localization: { locale: 'zh-CN' },
      authentication: {
        preferredSecurityScheme: 'Authorization',
        securitySchemes: {
          Authorization: {
            token: token,
          },
        },
      },
    })
  </script>
</body>
</html>
HTML;

        return Response::create($html, 'html', 200)->header([
            'Content-Type'  => 'text/html; charset=UTF-8',
            'Cache-Control' => 'no-store',
            // Scalar CDN + 同源 OpenAPI；iframe 仅允许本站嵌入
            'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; img-src 'self' data: https:; font-src 'self' data: https://cdn.jsdelivr.net; connect-src 'self' https://cdn.jsdelivr.net; worker-src 'self' blob:; frame-ancestors 'self'",
        ]);
    }
}
