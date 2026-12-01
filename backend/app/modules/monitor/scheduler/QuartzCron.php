<?php
declare(strict_types=1);

namespace app\modules\monitor\scheduler;

/**
 * 简易 Quartz cron（秒 分 时 日 月 周 [年]）
 * 周字段与前端一致：1=星期日 … 7=星期六（兼容 0=星期日）
 * 支持星号、问号、数字、步进 N/M 与星号/M、区间 A-B、列表 A,B；可选第 7 段年份
 */
class QuartzCron
{
    /** @var list<array{type:string,values?:list<int>,start?:int,step?:int,min?:int,max?:int}> */
    private array $fields;

    /** @var list<list<int>> 各字段允许值（已展开） */
    private array $allowed;

    /** @var array{type:string,values?:list<int>,start?:int,step?:int,min?:int,max?:int} */
    private array $yearField;

    /** @var list<int> */
    private array $yearAllowed;

    public function __construct(string $expression)
    {
        $expr = trim(str_replace('?', '*', $expression));
        if ($expr === '') {
            throw new \app\core\exception\InputException('cron 表达式不能为空');
        }
        // 0/10 → */10 的等价规范化（起始 0）
        $expr = preg_replace('/(?<=^|\s)0\/(\d+)/', '*/$1', $expr) ?? $expr;
        $parts = preg_split('/\s+/', $expr) ?: [];
        if (count($parts) === 5) {
            array_unshift($parts, '0');
        }
        $yearPart = '*';
        if (count($parts) === 7) {
            $yearPart = (string) $parts[6];
            $parts = array_slice($parts, 0, 6);
        }
        if (count($parts) !== 6) {
            throw new \app\core\exception\InputException('cron表达式不正确：' . $expression);
        }
        $ranges = [
            [0, 59], // sec
            [0, 59], // min
            [0, 23], // hour
            [1, 31], // day
            [1, 12], // month
            [0, 7],  // week（Quartz：1=Sun…7=Sat，兼容 0=Sun）
        ];
        $this->fields = [];
        $this->allowed = [];
        foreach ($parts as $i => $part) {
            $field = $this->parseField($part, $ranges[$i][0], $ranges[$i][1]);
            $this->fields[] = $field;
            $this->allowed[] = $this->expand($field, $ranges[$i][0], $ranges[$i][1]);
        }
        $this->yearField = $this->parseField($yearPart, 1970, 2099);
        $this->yearAllowed = $this->expand($this->yearField, 1970, 2099);
    }

    public static function assertValid(string $expression): string
    {
        new self($expression);
        return $expression;
    }

    public function isDue(\DateTimeInterface $time): bool
    {
        $sec = (int) $time->format('s');
        $min = (int) $time->format('i');
        $hour = (int) $time->format('G');
        $day = (int) $time->format('j');
        $month = (int) $time->format('n');
        $week = (int) $time->format('w'); // PHP：0=Sun … 6=Sat
        $year = (int) $time->format('Y');

        return $this->match($this->fields[0], $sec)
            && $this->match($this->fields[1], $min)
            && $this->match($this->fields[2], $hour)
            && $this->match($this->fields[3], $day)
            && $this->match($this->fields[4], $month)
            && $this->matchWeek($this->fields[5], $week)
            && $this->matchYear($year);
    }

    /**
     * 计算 after 之后最近一次触发时间（日历跳转，最多向后 2 年；有年份约束时不超过末年）
     * 避免逐秒暴力扫描导致年度任务 / 永不触发表达式拖垮列表接口
     */
    public function next(\DateTimeInterface $after): ?\DateTimeImmutable
    {
        // 截断到整秒再 +1s，兼容 PHP 8.2/8.3（无 8.4 专有微秒 API）
        $t = new \DateTimeImmutable($after->format('Y-m-d H:i:s'))->modify('+1 second');
        $end = $t->modify('+2 years');
        if ($this->yearField['type'] !== 'any' && $this->yearAllowed !== []) {
            $lastYear = (int) max($this->yearAllowed);
            $yearEnd = $this->safeSetDate($lastYear, 12, 31)->setTime(23, 59, 59);
            if ($yearEnd < $end) {
                $end = $yearEnd;
            }
        }
        $guard = 0;
        // 日历级跳转：年→月→日→时→分→秒，迭代上界远小于两年秒数
        while ($t <= $end && $guard++ < 100000) {
            $y = (int) $t->format('Y');
            $m = (int) $t->format('n');
            $d = (int) $t->format('j');
            $h = (int) $t->format('G');
            $i = (int) $t->format('i');
            $s = (int) $t->format('s');

            if ($this->yearField['type'] !== 'any') {
                $ny = $this->nextAllowed($this->yearAllowed, $y);
                if ($ny === null) {
                    return null;
                }
                if ($ny !== $y) {
                    $t = $this->safeSetDate($ny, $this->allowed[4][0] ?? 1, 1)->setTime(0, 0, 0);
                    continue;
                }
            }

            $nm = $this->nextAllowed($this->allowed[4], $m);
            if ($nm === null) {
                $t = $this->safeSetDate($y + 1, $this->allowed[4][0] ?? 1, 1)->setTime(0, 0, 0);
                continue;
            }
            if ($nm !== $m) {
                $t = $this->safeSetDate($y, $nm, 1)->setTime(0, 0, 0);
                continue;
            }

            $daysInMonth = (int) $t->format('t');
            $dayCandidates = array_values(array_filter(
                $this->allowed[3],
                static fn (int $day) => $day <= $daysInMonth
            ));
            if ($dayCandidates === []) {
                $t = $this->safeSetDate($y, $m, $daysInMonth)->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }

            $nd = $this->nextAllowed($dayCandidates, $d);
            if ($nd === null) {
                $t = $this->safeSetDate($y, $m, $daysInMonth)->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }
            if ($nd !== $d) {
                $t = $this->safeSetDate($y, $m, $nd)->setTime(0, 0, 0);
                continue;
            }

            // 日与周同时约束：两边都需匹配（? 已归一为 *）
            $week = (int) $t->format('w');
            if (!$this->matchWeek($this->fields[5], $week)) {
                $t = $t->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }

            $nh = $this->nextAllowed($this->allowed[2], $h);
            if ($nh === null) {
                $t = $t->modify('+1 day')->setTime(0, 0, 0);
                continue;
            }
            if ($nh !== $h) {
                $t = $t->setTime($nh, 0, 0);
                continue;
            }

            $ni = $this->nextAllowed($this->allowed[1], $i);
            if ($ni === null) {
                $t = $t->setTime($h, 59, 59)->modify('+1 second');
                continue;
            }
            if ($ni !== $i) {
                $t = $t->setTime($h, $ni, 0);
                continue;
            }

            $ns = $this->nextAllowed($this->allowed[0], $s);
            if ($ns === null) {
                $t = $t->setTime($h, $i, 59)->modify('+1 second');
                continue;
            }
            if ($ns !== $s) {
                $t = $t->setTime($h, $i, $ns);
                continue;
            }

            if ($this->isDue($t)) {
                return $t;
            }
            $t = $t->modify('+1 second');
        }
        return null;
    }

    /** @param list<int> $values */
    private function nextAllowed(array $values, int $current): ?int
    {
        foreach ($values as $v) {
            if ($v >= $current) {
                return $v;
            }
        }
        return null;
    }

    private function safeSetDate(int $year, int $month, int $day): \DateTimeImmutable
    {
        $days = (int) (new \DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month)))->format('t');
        $day = min($day, $days);
        return new \DateTimeImmutable(sprintf('%04d-%02d-%02d 00:00:00', $year, $month, $day));
    }

    /** @return list<int> */
    private function expand(array $field, int $min, int $max): array
    {
        $values = match ($field['type']) {
            'any' => range($min, $max),
            'list' => $field['values'] ?? [],
            'step' => (function () use ($field, $min, $max) {
                $out = [];
                $start = (int) ($field['start'] ?? $min);
                $step = (int) ($field['step'] ?? 1);
                if ($step <= 0) {
                    throw new \app\core\exception\InputException('cron 步长必须为正整数');
                }
                for ($i = $start; $i <= $max; $i += $step) {
                    if ($i >= $min) {
                        $out[] = $i;
                    }
                }
                return $out;
            })(),
            'range' => range((int) ($field['min'] ?? $min), (int) ($field['max'] ?? $max)),
            default => [],
        };
        $values = array_values(array_unique(array_map('intval', $values)));
        sort($values);
        return $values;
    }

    /**
     * 将 PHP w（0=Sun…6=Sat）与 Quartz 周字段（1=Sun…7=Sat，兼容 0=Sun）对齐。
     */
    private function matchWeek(array $field, int $phpWeek): bool
    {
        $quartz = $phpWeek === 0 ? 1 : $phpWeek + 1; // 0→1, 1→2, …, 6→7
        if ($this->match($field, $quartz)) {
            return true;
        }
        // 兼容把星期日写成 0
        if ($phpWeek === 0 && $this->match($field, 0)) {
            return true;
        }
        return false;
    }

    private function matchYear(int $year): bool
    {
        if ($this->yearField['type'] === 'any') {
            return true;
        }
        return $this->match($this->yearField, $year);
    }

    private function match(array $field, int $value): bool
    {
        return match ($field['type']) {
            'any' => true,
            'list' => in_array($value, $field['values'] ?? [], true),
            'step' => (($value - (int) ($field['start'] ?? 0)) % max(1, (int) ($field['step'] ?? 1))) === 0
                && $value >= (int) ($field['start'] ?? 0)
                && (int) ($field['step'] ?? 1) > 0,
            'range' => $value >= (int) ($field['min'] ?? 0) && $value <= (int) ($field['max'] ?? 0),
            default => false,
        };
    }

    private function parseField(string $part, int $min, int $max): array
    {
        $part = trim($part);
        if ($part === '*') {
            return ['type' => 'any'];
        }
        if (str_contains($part, ',')) {
            $values = [];
            foreach (explode(',', $part) as $piece) {
                $sub = $this->parseField(trim($piece), $min, $max);
                if ($sub['type'] === 'list') {
                    $values = array_merge($values, $sub['values'] ?? []);
                } elseif ($sub['type'] === 'range') {
                    for ($i = (int) $sub['min']; $i <= (int) $sub['max']; $i++) {
                        $values[] = $i;
                    }
                } elseif ($sub['type'] === 'step') {
                    $subStep = (int) ($sub['step'] ?? 0);
                    if ($subStep <= 0) {
                        throw new \app\core\exception\InputException('cron 步长必须为正整数：' . $part);
                    }
                    for ($i = (int) $sub['start']; $i <= $max; $i += $subStep) {
                        $values[] = $i;
                    }
                } else {
                    throw new \app\core\exception\InputException('不支持的 cron 字段：' . $part);
                }
            }
            return ['type' => 'list', 'values' => array_values(array_unique($values))];
        }
        if (str_contains($part, '/')) {
            [$base, $step] = explode('/', $part, 2);
            if (!preg_match('/^\d+$/', trim($step)) || (int) $step <= 0) {
                throw new \app\core\exception\InputException('cron 步长必须为正整数：' . $part);
            }
            $stepN = (int) $step;
            if ($base === '*' || $base === '') {
                return ['type' => 'step', 'start' => $min, 'step' => $stepN];
            }
            if (str_contains($base, '-')) {
                [$a, $b] = array_map('intval', explode('-', $base, 2));
                $values = [];
                for ($i = $a; $i <= $b; $i += $stepN) {
                    $values[] = $i;
                }
                return ['type' => 'list', 'values' => $values];
            }
            return ['type' => 'step', 'start' => (int) $base, 'step' => $stepN];
        }
        if (str_contains($part, '-')) {
            [$a, $b] = array_map('intval', explode('-', $part, 2));
            return ['type' => 'range', 'min' => $a, 'max' => $b];
        }
        if (!preg_match('/^\d+$/', $part)) {
            throw new \app\core\exception\InputException('不支持的 cron 字段：' . $part);
        }
        $n = (int) $part;
        if ($n < $min || $n > $max) {
            if (!($min === 0 && $max === 7 && ($n === 0 || $n === 7))) {
                throw new \app\core\exception\InputException('cron 字段越界：' . $part);
            }
        }
        return ['type' => 'list', 'values' => [$n]];
    }
}
