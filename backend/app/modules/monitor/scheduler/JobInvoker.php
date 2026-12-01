<?php
declare(strict_types=1);

namespace app\modules\monitor\scheduler;

/**
 * 解析并调用 invokeTarget，如 ryTask.ryParams('ry')
 * 仅允许白名单 Bean/方法，禁止按类名动态实例化
 */
class JobInvoker
{
    /** @var array<string, array{class:class-string, methods:list<string>}> */
    private const ALLOWED = [
        'ryTask' => [
            'class'   => RyTask::class,
            'methods' => ['ryNoParams', 'ryParams', 'ryMultipleParams'],
        ],
    ];

    /** @var array<string, object> */
    private array $beans = [];

    public function __construct()
    {
        foreach (self::ALLOWED as $name => $meta) {
            $this->beans[$name] = new $meta['class']();
        }
    }

    /** @return array{bean:string,method:string,args:list<mixed>} */
    public function parse(string $invokeTarget): array
    {
        $raw = trim($invokeTarget);
        if ($raw === '') {
            throw new \app\core\exception\InputException('调用目标字符串不能为空');
        }
        if (!preg_match('/^([a-zA-Z_][\w]*)\.([a-zA-Z_][\w]*)\s*(?:\((.*)\))?\s*$/s', $raw, $m)) {
            throw new \app\core\exception\InputException('调用目标格式不正确: ' . $raw);
        }
        $bean = $m[1];
        $method = $m[2];
        if (!isset(self::ALLOWED[$bean])) {
            throw new \app\core\exception\InputException('未授权的任务 Bean: ' . $bean);
        }
        if (!in_array($method, self::ALLOWED[$bean]['methods'], true)) {
            throw new \app\core\exception\InputException('未授权的任务方法: ' . $bean . '.' . $method);
        }
        return [
            'bean' => $bean,
            'method' => $method,
            'args' => $this->parseArgs($m[3] ?? ''),
        ];
    }

    public function invoke(string $invokeTarget): mixed
    {
        $parsed = $this->parse($invokeTarget);
        $bean = $this->beans[$parsed['bean']] ?? null;
        if (!$bean) {
            throw new \RuntimeException('未找到 Bean: ' . $parsed['bean']);
        }
        return $bean->{$parsed['method']}(...$parsed['args']);
    }

    /** @return list<mixed> */
    private function parseArgs(string $argsText): array
    {
        $text = trim($argsText);
        if ($text === '') {
            return [];
        }
        $parts = [];
        $cur = '';
        $inQuote = null;
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($inQuote !== null) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $cur .= $text[++$i];
                    continue;
                }
                if ($ch === $inQuote) {
                    $inQuote = null;
                    $cur .= $ch;
                    continue;
                }
                $cur .= $ch;
                continue;
            }
            if ($ch === "'" || $ch === '"') {
                $inQuote = $ch;
                $cur .= $ch;
                continue;
            }
            if ($ch === ',') {
                $parts[] = trim($cur);
                $cur = '';
                continue;
            }
            $cur .= $ch;
        }
        if (trim($cur) !== '') {
            $parts[] = trim($cur);
        }
        return array_map(fn ($p) => $this->parseArg($p), $parts);
    }

    private function parseArg(string $token): mixed
    {
        $t = trim($token);
        if ($t === '') {
            return '';
        }
        if ((str_starts_with($t, "'") && str_ends_with($t, "'")) || (str_starts_with($t, '"') && str_ends_with($t, '"'))) {
            return substr($t, 1, -1);
        }
        if ($t === 'true') {
            return true;
        }
        if ($t === 'false') {
            return false;
        }
        if ($t === 'null') {
            return null;
        }
        $num = preg_replace('/[lLdDfF]$/', '', $t) ?? $t;
        if (preg_match('/^-?\d+(\.\d+)?$/', $num)) {
            return str_contains($num, '.') ? (float) $num : (int) $num;
        }
        return $t;
    }
}
