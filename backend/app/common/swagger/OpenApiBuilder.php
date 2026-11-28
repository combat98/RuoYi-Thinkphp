<?php
declare(strict_types=1);

namespace app\common\swagger;

use OpenApi\Builder;
use RuntimeException;

/**
 * OpenAPI 文档构建：基于 swagger-php 属性扫描，兼容若依 /tool/swagger iframe
 */
class OpenApiBuilder
{
    /**
     * @return list<array{key: string, name: string}>
     */
    public function groups(): array
    {
        return [
            ['key' => 'all', 'name' => '全部'],
            ['key' => 'auth', 'name' => '认证授权'],
            ['key' => 'system', 'name' => '系统管理'],
            ['key' => 'monitor', 'name' => '系统监控'],
            ['key' => 'tool', 'name' => '系统工具'],
            ['key' => 'common', 'name' => '公共接口'],
        ];
    }

    public function build(?string $group = null, bool $devProxy = false): array
    {
        $group = $this->normalizeGroup($group);
        $builder = (new Builder())
            ->addSource(__DIR__ . '/openapi');
        $modulesDir = dirname(__DIR__, 2) . '/modules';
        if (is_dir($modulesDir)) {
            $builder->addSource($modulesDir);
        }
        $result = $builder
            ->setVersion('3.0.3')
            ->build();

        if (!$result->isValid()) {
            throw new RuntimeException('OpenAPI 生成失败: ' . implode('; ', $result->errors()));
        }

        $doc = $result->toArray();
        $doc = $this->filterByGroup($doc, $group);
        $doc['servers'] = [
            $devProxy
                ? ['url' => '/dev-api', 'description' => 'Vite 开发代理']
                : ['url' => '/', 'description' => '当前环境'],
        ];

        $groupName = '全部';
        foreach ($this->groups() as $g) {
            if ($g['key'] === $group) {
                $groupName = $g['name'];
                break;
            }
        }
        $doc['info']['title'] = 'RuoYi-ThinkPHP API · ' . $groupName;

        return $doc;
    }

    private function normalizeGroup(?string $group): string
    {
        $group = strtolower(trim((string) $group));
        if ($group === '' || $group === 'default') {
            return 'all';
        }
        $keys = array_column($this->groups(), 'key');
        return in_array($group, $keys, true) ? $group : 'all';
    }

    private function groupKeyForTag(string $tag): string
    {
        return match ($tag) {
            '认证授权' => 'auth',
            '系统管理' => 'system',
            '系统监控' => 'monitor',
            '系统工具' => 'tool',
            default => 'common',
        };
    }

    /**
     * 按模块过滤 paths / tags，供 Scalar 文档切换器使用
     *
     * @param array<string, mixed> $doc
     * @return array<string, mixed>
     */
    private function filterByGroup(array $doc, string $group): array
    {
        if ($group === 'all') {
            if (empty($doc['paths'])) {
                $doc['paths'] = new \stdClass();
            }
            return $doc;
        }

        $paths = [];
        $tags = [];
        foreach (($doc['paths'] ?? []) as $path => $methods) {
            if (!is_array($methods)) {
                continue;
            }
            $kept = [];
            foreach ($methods as $method => $op) {
                if (!is_array($op)) {
                    continue;
                }
                $tag = (string) (($op['tags'][0] ?? '') ?: '');
                if ($this->groupKeyForTag($tag) !== $group) {
                    continue;
                }
                $kept[$method] = $op;
                if ($tag !== '') {
                    $tags[$tag] = true;
                }
            }
            if ($kept !== []) {
                $paths[$path] = $kept;
            }
        }

        $doc['paths'] = $paths ?: new \stdClass();
        $tagOrder = array_column($this->groups(), 'name');
        $tagList = [];
        foreach ($tagOrder as $name) {
            if (isset($tags[$name])) {
                $tagList[] = ['name' => $name];
            }
        }
        $doc['tags'] = $tagList;

        return $doc;
    }
}
