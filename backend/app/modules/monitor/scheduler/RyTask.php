<?php
declare(strict_types=1);

namespace app\modules\monitor\scheduler;

/**
 * 定时任务演示 Bean（invokeTarget: ryTask.xxx）
 */
class RyTask
{
    public function ryNoParams(): string
    {
        return 'ryNoParams ok';
    }

    public function ryParams(string $param): string
    {
        return 'ryParams:' . $param;
    }

    public function ryMultipleParams(string $s, bool $b, int|float $l, int|float $d, int|float $i): array
    {
        return compact('s', 'b', 'l', 'd', 'i');
    }
}
