<?php
declare(strict_types=1);

namespace app\modules\monitor\service;

use app\core\BaseService;

/**
 * 服务监控（字段名保持 jvm，兼容前端结构）。
 * 优先通过 /proc、PHP 内置函数和 FFI sysctl 采集，不依赖 exec()/shell_exec()。
 */
class ServerService extends BaseService
{
    private static ?float $bootAt = null;

    /** 同一次请求内复用 top 快照，避免 CPU/内存各打一次（仅 shell 可用时） */
    private ?string $topSnapshot = null;

    /** FFI libc 句柄缓存，避免重复 cdef */
    private mixed $libc = null;

    /** 收集服务监控快照；单项采集不可用时沿用兼容前端的默认值。 */
    public function snapshot(): array
    {
        return [
            'cpu' => $this->safe(fn () => $this->readCpu(), ['cpuNum' => 1, 'used' => 0, 'sys' => 0, 'free' => 100]),
            'mem' => $this->safe(fn () => $this->readMem(), ['total' => 0, 'used' => 0, 'free' => 0, 'usage' => 0]),
            'jvm' => $this->safe(fn () => $this->readPhpRuntime(), [
                'name' => 'PHP',
                'version' => PHP_VERSION,
                'startTime' => date('Y-m-d H:i:s'),
                'runTime' => '0秒',
                'home' => PHP_BINARY ?: PHP_BINDIR,
                'inputArgs' => 'sapi=' . PHP_SAPI,
                'total' => 0,
                'max' => 0,
                'used' => 0,
                'free' => 0,
                'usage' => 0,
            ]),
            'sys' => $this->safe(fn () => $this->readSys(), [
                'computerName' => gethostname() ?: 'localhost',
                'computerIp' => '127.0.0.1',
                'userDir' => getcwd() ?: '',
                'osName' => PHP_OS,
                'osArch' => php_uname('m'),
            ]),
            'sysFiles' => $this->safe(fn () => $this->readDisks(), []),
        ];
    }

    /** @template T */
    private function safe(callable $fn, mixed $fallback): mixed
    {
        try {
            return $fn();
        } catch (\Throwable) {
            return $fallback;
        }
    }

    private function readCpu(): array
    {
        $cpuNum = $this->cpuCount();

        if (is_readable('/proc/stat')) {
            $a = $this->sampleProcStat();
            usleep(100000);
            $b = $this->sampleProcStat();
            if ($a && $b) {
                $idle = max(0, $b['idle'] - $a['idle']);
                $user = max(0, $b['user'] - $a['user']);
                $sys = max(0, $b['sys'] - $a['sys']);
                $total = max(1, $b['total'] - $a['total']);
                return [
                    'cpuNum' => $cpuNum,
                    'used' => round(($user / $total) * 100, 2),
                    'sys' => round(($sys / $total) * 100, 2),
                    'free' => round(($idle / $total) * 100, 2),
                ];
            }
        }

        $pct = $this->sampleMacCpuPct();
        if ($pct) {
            return [
                'cpuNum' => $cpuNum,
                'used' => $pct['user'],
                'sys' => $pct['sys'],
                'free' => $pct['idle'],
            ];
        }

        return ['cpuNum' => $cpuNum, 'used' => 0, 'sys' => 0, 'free' => 100];
    }

    private function cpuCount(): int
    {
        if (function_exists('swoole_cpu_num')) {
            return max(1, (int) swoole_cpu_num());
        }

        // Linux：直接读 /proc，避免 nproc/getconf
        if (is_readable('/proc/cpuinfo')) {
            $info = (string) @file_get_contents('/proc/cpuinfo');
            $n = preg_match_all('/^processor\s*:/m', $info);
            if ($n > 0) {
                return $n;
            }
        }
        if (is_readable('/sys/devices/system/cpu/online')) {
            $online = trim((string) @file_get_contents('/sys/devices/system/cpu/online'));
            if (preg_match('/^(\d+)(?:-(\d+))?$/', $online, $m)) {
                $from = (int) $m[1];
                $to = isset($m[2]) ? (int) $m[2] : $from;
                return max(1, $to - $from + 1);
            }
        }

        // macOS：FFI sysctl，不依赖 shell
        $n = (int) ($this->sysctlInt('hw.logicalcpu') ?? $this->sysctlInt('hw.ncpu') ?? 0);
        if ($n > 0) {
            return $n;
        }

        // 最后才尝试 shell（可能被 disable_functions 禁用）
        foreach ([
            '/usr/sbin/sysctl -n hw.ncpu 2>/dev/null',
            '/usr/bin/nproc 2>/dev/null',
            'getconf _NPROCESSORS_ONLN 2>/dev/null',
        ] as $cmd) {
            $n = (int) $this->shell($cmd);
            if ($n > 0) {
                return $n;
            }
        }

        return 1;
    }

    /** @return array{idle:float,user:float,sys:float,total:float}|null */
    private function sampleProcStat(): ?array
    {
        $fh = @fopen('/proc/stat', 'r');
        if (!$fh) {
            return null;
        }
        $line = fgets($fh);
        fclose($fh);
        if (!$line || !str_starts_with($line, 'cpu ')) {
            return null;
        }
        $parts = preg_split('/\s+/', trim($line)) ?: [];
        $user = (float) ($parts[1] ?? 0) + (float) ($parts[2] ?? 0);
        $sys = (float) ($parts[3] ?? 0) + (float) ($parts[6] ?? 0) + (float) ($parts[7] ?? 0);
        $idle = (float) ($parts[4] ?? 0) + (float) ($parts[5] ?? 0);
        return [
            'idle' => $idle,
            'user' => $user,
            'sys' => $sys,
            'total' => $user + $sys + $idle,
        ];
    }

    /** @return array{user:float,sys:float,idle:float}|null */
    private function sampleMacCpuPct(): ?array
    {
        // 可选：shell 可用时解析 top；否则用 loadavg 估算
        $out = $this->macTopSnapshot();
        if ($out !== '' && preg_match('/CPU usage:\s*([\d.]+)%\s*user,\s*([\d.]+)%\s*sys,\s*([\d.]+)%\s*idle/i', $out, $m)) {
            return [
                'user' => round((float) $m[1], 2),
                'sys' => round((float) $m[2], 2),
                'idle' => round((float) $m[3], 2),
            ];
        }

        $loads = @sys_getloadavg();
        if (is_array($loads) && isset($loads[0])) {
            $used = min(100, round(((float) $loads[0] / $this->cpuCount()) * 100, 2));
            return [
                'user' => $used,
                'sys' => 0.0,
                'idle' => round(max(0, 100 - $used), 2),
            ];
        }
        return null;
    }

    private function readMem(): array
    {
        $total = 0.0;
        $free = 0.0;
        $used = 0.0;

        // Linux：/proc/meminfo，不依赖 shell
        if (is_readable('/proc/meminfo')) {
            $info = @file_get_contents('/proc/meminfo') ?: '';
            if (preg_match('/MemTotal:\s+(\d+)/i', $info, $m)) {
                $total = ((float) $m[1]) * 1024;
            }
            if (preg_match('/MemAvailable:\s+(\d+)/i', $info, $m)) {
                $free = ((float) $m[1]) * 1024;
            } elseif (preg_match('/MemFree:\s+(\d+)/i', $info, $m)) {
                $free = ((float) $m[1]) * 1024;
            }
            if ($total > 0) {
                $used = max(0, $total - $free);
            }
        } else {
            // macOS / BSD：优先 FFI sysctl，避免 shell_exec
            $mac = $this->readMacMemViaSysctl();
            if ($mac !== null) {
                [$total, $used, $free] = $mac;
            } else {
                // shell 可用时再回退到原有 top / vm_stat 方案
                $total = (float) $this->shell('/usr/sbin/sysctl -n hw.memsize 2>/dev/null');
                if ($total > 0) {
                    $out = $this->macTopSnapshot();
                    if ($out !== '' && preg_match('/PhysMem:\s*([\d.]+)\s*([KMGT])\s*used.*?,\s*([\d.]+)\s*([KMGT])\s*unused/i', $out, $m)) {
                        $used = $this->parseBinarySize((float) $m[1], $m[2]);
                        $free = $this->parseBinarySize((float) $m[3], $m[4]);
                        if ($used + $free > $total * 1.05) {
                            $used = 0;
                            $free = 0;
                        }
                    }
                    if ($used <= 0 && $free <= 0) {
                        [$used, $free] = $this->readMacMemFromVmStat($total);
                    }
                }
            }
        }

        if ($total <= 0) {
            return ['total' => 0, 'used' => 0, 'free' => 0, 'usage' => 0];
        }
        if ($free <= 0 && $used > 0) {
            $free = max(0, $total - $used);
        } elseif ($used <= 0) {
            $used = max(0, $total - $free);
        }

        return [
            'total' => round($total / 1024 / 1024 / 1024, 2),
            'used' => round($used / 1024 / 1024 / 1024, 2),
            'free' => round($free / 1024 / 1024 / 1024, 2),
            'usage' => round(($used / $total) * 100, 2),
        ];
    }

    /**
     * 通过 FFI 调用 sysctlbyname 读取 macOS 物理内存。
     * @return array{0:float,1:float,2:float}|null [total, used, free] bytes
     */
    private function readMacMemViaSysctl(): ?array
    {
        $total = $this->sysctlInt('hw.memsize');
        if ($total === null || $total <= 0) {
            return null;
        }

        $pageSize = $this->sysctlInt('hw.pagesize') ?? 16384;
        if ($pageSize <= 0) {
            $pageSize = 16384;
        }

        $freePages = ($this->sysctlInt('vm.page_free_count') ?? 0)
            + ($this->sysctlInt('vm.page_speculative_count') ?? 0);
        $free = (float) $freePages * (float) $pageSize;
        // free 仅含空闲页；已用按总量减去空闲估算（与活动监视器 unused 口径接近）
        $used = max(0.0, (float) $total - $free);

        return [(float) $total, $used, $free];
    }

    /** @return array{0:float,1:float} [used, free] bytes */
    private function readMacMemFromVmStat(float $total): array
    {
        $pageSize = (float) $this->shell('/usr/sbin/sysctl -n hw.pagesize 2>/dev/null');
        if ($pageSize <= 0) {
            $pageSize = (float) ($this->sysctlInt('hw.pagesize') ?? 4096);
        }
        $vm = $this->shell('/usr/bin/vm_stat 2>/dev/null');
        $pages = static function (string $label) use ($vm): float {
            if (preg_match('/Pages ' . preg_quote($label, '/') . ':\s+(\d+)/i', $vm, $m)) {
                return (float) $m[1];
            }
            if ($label === 'wired' && preg_match('/Pages wired down:\s+(\d+)/i', $vm, $m)) {
                return (float) $m[1];
            }
            if ($label === 'occupied by compressor' && preg_match('/Pages occupied by compressor:\s+(\d+)/i', $vm, $m)) {
                return (float) $m[1];
            }
            return 0.0;
        };

        $freePages = $pages('free') + $pages('speculative');
        $free = $freePages * $pageSize;
        $usedPages = $pages('active') + $pages('inactive') + $pages('wired') + $pages('occupied by compressor');
        $used = $usedPages * $pageSize;
        if ($used <= 0) {
            $used = max(0, $total - $free);
        }
        if ($free <= 0) {
            $free = max(0, $total - $used);
        }
        return [$used, $free];
    }

    private function macTopSnapshot(): string
    {
        if ($this->topSnapshot !== null) {
            return $this->topSnapshot;
        }
        // shell 不可用时直接返回空，交给 loadavg / FFI 路径
        $this->topSnapshot = $this->shell('/usr/bin/top -l 1 -n 0 -s 0 2>/dev/null');
        return $this->topSnapshot;
    }

    private function readPhpRuntime(): array
    {
        if (self::$bootAt === null) {
            self::$bootAt = $_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true);
        }
        $used = (float) memory_get_usage(true);
        $peak = (float) memory_get_peak_usage(true);
        $max = $this->parseMemoryLimit(trim((string) ini_get('memory_limit')));
        if ($max <= 0) {
            $max = max($peak, $used, 1);
        }
        $free = max(0, $max - $used);

        return [
            'name' => 'PHP',
            'version' => PHP_VERSION,
            'startTime' => date('Y-m-d H:i:s', (int) self::$bootAt),
            'runTime' => $this->formatUptime(max(0, microtime(true) - self::$bootAt)),
            'home' => PHP_BINARY ?: PHP_BINDIR,
            'inputArgs' => implode(' ', $_SERVER['argv'] ?? []) ?: ('sapi=' . PHP_SAPI),
            'total' => round($peak / 1024 / 1024, 2),
            'max' => round($max / 1024 / 1024, 2),
            'used' => round($used / 1024 / 1024, 2),
            'free' => round($free / 1024 / 1024, 2),
            'usage' => round(($used / $max) * 100, 2),
        ];
    }

    private function readSys(): array
    {
        $ip = $this->detectLocalIp();
        if ($ip === '') {
            $ip = (string) ($_SERVER['SERVER_ADDR'] ?? '127.0.0.1');
            if (in_array($ip, ['', '::1', '0.0.0.0'], true)) {
                $ip = '127.0.0.1';
            }
        }

        return [
            'computerName' => gethostname() ?: 'localhost',
            'computerIp' => $ip,
            'userDir' => getcwd() ?: '',
            'osName' => php_uname('s') . ' ' . php_uname('r'),
            'osArch' => php_uname('m'),
        ];
    }

    private function readDisks(): array
    {
        if (stripos(PHP_OS, 'WIN') === 0) {
            return [];
        }

        // 优先解析挂载表 + disk_* 函数，不依赖 df/shell
        $rows = $this->readDisksFromMounts();
        if ($rows !== []) {
            return $rows;
        }

        // 退化：至少返回根分区
        $root = $this->diskRowForPath('/', '/');
        return $root ? [$root] : [];
    }

    /** @return list<array<string, mixed>> */
    private function readDisksFromMounts(): array
    {
        $mountFile = is_readable('/proc/mounts') ? '/proc/mounts' : (is_readable('/etc/mtab') ? '/etc/mtab' : '');
        if ($mountFile === '') {
            // macOS 无 /proc/mounts：用常见本地挂载点
            $candidates = ['/', '/System/Volumes/Data'];
            $rows = [];
            $seen = [];
            foreach ($candidates as $path) {
                if (!is_dir($path)) {
                    continue;
                }
                $row = $this->diskRowForPath($path, $path);
                if ($row === null || isset($seen[$row['dirName']])) {
                    continue;
                }
                $seen[$row['dirName']] = true;
                $rows[] = $row;
            }
            return $rows;
        }

        $skipFs = ['proc', 'sysfs', 'devtmpfs', 'devpts', 'tmpfs', 'cgroup', 'cgroup2', 'pstore', 'bpf', 'debugfs', 'tracefs', 'securityfs', 'fusectl', 'mqueue', 'hugetlbfs', 'rpc_pipefs', 'binfmt_misc', 'configfs', 'overlay', 'squashfs', 'nsfs', 'autofs'];
        $skipMount = ['/dev', '/sys', '/proc', '/run', '/boot/efi'];
        $lines = file($mountFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        $rows = [];
        $seen = [];
        foreach ($lines as $line) {
            $parts = preg_split('/\s+/', trim($line)) ?: [];
            if (count($parts) < 3) {
                continue;
            }
            [$filesystem, $mounted, $fsType] = $parts;
            if (in_array($fsType, $skipFs, true)) {
                continue;
            }
            foreach ($skipMount as $p) {
                if ($mounted === $p || str_starts_with($mounted, $p . '/')) {
                    continue 2;
                }
            }
            if (!str_starts_with($filesystem, '/') && !str_contains($filesystem, ':')) {
                continue;
            }
            $row = $this->diskRowForPath($mounted, $filesystem);
            if ($row === null || isset($seen[$row['dirName']])) {
                continue;
            }
            $seen[$row['dirName']] = true;
            $rows[] = $row;
        }
        return $rows;
    }

    /** @return array<string, mixed>|null */
    private function diskRowForPath(string $path, string $filesystem): ?array
    {
        $totalBytes = @disk_total_space($path);
        $freeBytes = @disk_free_space($path);
        if ($totalBytes === false || $freeBytes === false || $totalBytes <= 0) {
            return null;
        }
        $usedBytes = max(0.0, (float) $totalBytes - (float) $freeBytes);
        return [
            'dirName' => $path,
            'sysTypeName' => $filesystem,
            'typeName' => str_starts_with($filesystem, '/dev/') ? 'local' : (str_contains($filesystem, ':') ? 'network' : 'local'),
            'total' => $this->humanSize((float) $totalBytes),
            'free' => $this->humanSize((float) $freeBytes),
            'used' => $this->humanSize($usedBytes),
            'usage' => round(($usedBytes / (float) $totalBytes) * 100, 2),
        ];
    }

    private function detectLocalIp(): string
    {
        // 不依赖 ifconfig：UDP connect 探测本机出口 IP
        try {
            $socket = @stream_socket_client('udp://8.8.8.8:53', $errno, $errstr, 0.2);
            if (is_resource($socket) || $socket instanceof \Socket) {
                $name = @stream_socket_get_name($socket, false);
                fclose($socket);
                if (is_string($name) && preg_match('/^(\d{1,3}(?:\.\d{1,3}){3})/', $name, $m)) {
                    return $m[1];
                }
            }
        } catch (\Throwable) {
            // ignore
        }

        if (!$this->shellAvailable()) {
            return '';
        }
        $out = $this->shell("/sbin/ifconfig 2>/dev/null | /usr/bin/awk '/inet / && \$2 != \"127.0.0.1\" {print \$2; exit}'");
        if ($out === '') {
            $out = $this->shell("ifconfig 2>/dev/null | awk '/inet / && \$2 != \"127.0.0.1\" {print \$2; exit}'");
        }
        return $out;
    }

    /** shell_exec 是否可用（未被禁用且函数存在） */
    private function shellAvailable(): bool
    {
        if (!function_exists('shell_exec')) {
            return false;
        }
        $disabled = array_map('trim', explode(',', (string) ini_get('disable_functions')));
        return !in_array('shell_exec', $disabled, true);
    }

    private function shell(string $cmd): string
    {
        if (!$this->shellAvailable()) {
            return '';
        }
        return trim((string) @shell_exec($cmd));
    }

    /**
     * 通过 FFI 读取整型 sysctl；失败或环境不支持时返回 null。
     */
    private function sysctlInt(string $name): ?int
    {
        $libc = $this->libc();
        if ($libc === null) {
            return null;
        }
        try {
            // 先按 8 字节试，再按 4 字节（hw.ncpu 等）
            foreach ([8, 4] as $size) {
                $buf = $size === 8 ? $libc->new('uint64_t') : $libc->new('uint32_t');
                $len = $libc->new('size_t');
                $len->cdata = \FFI::sizeof($buf);
                $ret = $libc->sysctlbyname($name, \FFI::addr($buf), \FFI::addr($len), null, 0);
                if ($ret === 0) {
                    return (int) $buf->cdata;
                }
            }
        } catch (\Throwable) {
            return null;
        }
        return null;
    }

    private function libc(): mixed
    {
        // false 表示已探测但不可用，避免重复初始化
        if ($this->libc === false) {
            return null;
        }
        if ($this->libc !== null) {
            return $this->libc;
        }
        if (!extension_loaded('ffi') || !in_array(PHP_OS_FAMILY, ['Darwin', 'BSD'], true)) {
            $this->libc = false;
            return null;
        }
        // FFI 可能被 ffi.enable=preload 限制；失败则标记不可用
        try {
            $lib = PHP_OS_FAMILY === 'Darwin' ? 'libc.dylib' : 'libc.so.7';
            $this->libc = \FFI::cdef(
                'int sysctlbyname(const char *name, void *oldp, size_t *oldlenp, void *newp, size_t newlen);',
                $lib
            );
        } catch (\Throwable) {
            $this->libc = false;
            return null;
        }
        return $this->libc;
    }

    private function parseBinarySize(float $n, string $unit): float
    {
        return match (strtoupper($unit)) {
            'T' => $n * 1024 * 1024 * 1024 * 1024,
            'G' => $n * 1024 * 1024 * 1024,
            'M' => $n * 1024 * 1024,
            'K' => $n * 1024,
            default => $n,
        };
    }

    private function parseMemoryLimit(string $raw): float
    {
        if ($raw === '' || $raw === '-1') {
            return 0;
        }
        if (preg_match('/^(\d+)\s*([KMG]?)$/i', $raw, $m)) {
            $n = (float) $m[1];
            return match (strtoupper($m[2] ?: '')) {
                'G' => $n * 1024 * 1024 * 1024,
                'M' => $n * 1024 * 1024,
                'K' => $n * 1024,
                default => $n,
            };
        }
        return 0;
    }

    private function humanSize(float $bytes): string
    {
        if ($bytes < 0) {
            $bytes = 0;
        }
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return ($i === 0 ? (string) (int) $bytes : number_format($bytes, 2, '.', '')) . ' ' . $units[$i];
    }

    private function formatUptime(float $seconds): string
    {
        $s = (int) floor($seconds);
        $days = intdiv($s, 86400);
        $hours = intdiv($s % 86400, 3600);
        $minutes = intdiv($s % 3600, 60);
        $secs = $s % 60;
        $parts = [];
        if ($days) {
            $parts[] = $days . '天';
        }
        if ($hours) {
            $parts[] = $hours . '小时';
        }
        if ($minutes) {
            $parts[] = $minutes . '分钟';
        }
        if (!$parts || $secs) {
            $parts[] = $secs . '秒';
        }
        return implode(' ', $parts);
    }
}
