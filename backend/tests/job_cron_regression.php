<?php
declare(strict_types=1);

// SQLite 内存库与临时文件缓存；不访问业务数据、不启动业务调度进程。
require __DIR__ . '/bootstrap.php';

use app\modules\monitor\scheduler\QuartzCron;
use app\modules\monitor\model\SysJob;
use app\modules\monitor\service\JobService;
use think\facade\Db;

function check(bool $ok, string $message): void
{
    if (!$ok) { throw new RuntimeException($message); }
    echo "PASS: {$message}\n";
}

$app = new think\App(dirname(__DIR__));
$app->initialize();
$path = sys_get_temp_dir() . '/ruoyi-job-cron-tests-' . bin2hex(random_bytes(8));
mkdir($path);
$app->config->set(['default' => 'review', 'connections' => ['review' => [
    'type' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'fields_cache' => false,
]]], 'database');
$app->config->set(['default' => 'review', 'stores' => ['review' => [
    'type' => 'File', 'path' => $path . '/cache',
]]], 'cache');
$exit = 0;
try {
    // 1) PHP 8.2/8.3：带微秒的 after 仍能算出下次时间（不依赖 setMicrosecond）
    $after = new DateTimeImmutable('2026-01-01 10:00:00.123456');
    $next = (new QuartzCron('0 0 12 * * ?'))->next($after);
    check($next instanceof DateTimeImmutable && $next->format('Y-m-d H:i:s') === '2026-01-01 12:00:00',
        '带微秒的 after 仍能计算下次执行时间');
    $cronSrc = file_get_contents((new ReflectionClass(QuartzCron::class))->getFileName());
    check($cronSrc !== false && !str_contains($cronSrc, '->setMicrosecond'), 'QuartzCron 不调用 PHP 8.4 专有 setMicrosecond');

    // 2) 步长 0 必须拒绝，不能静默变成每秒
    foreach (['0/0 * * * * ?', '*/0 * * * * ?', '0 0/0 * * * ?', '0 0 0/0 * * ?'] as $bad) {
        try {
            QuartzCron::assertValid($bad);
            throw new LogicException('must reject: ' . $bad);
        } catch (InvalidArgumentException $e) {
            check(str_contains($e->getMessage(), '步长'), '拒绝非法步长表达式：' . $bad);
        }
    }
    QuartzCron::assertValid('0/5 * * * * ?');
    check(true, '合法步进表达式 0/5 可保存');

    // 3) 多实例同一触发秒只派发一次
    Db::execute('CREATE TABLE sys_job (
        job_id INTEGER PRIMARY KEY, job_name TEXT, job_group TEXT, invoke_target TEXT,
        cron_expression TEXT, misfire_policy TEXT, concurrent TEXT, status TEXT,
        create_by TEXT, create_time TEXT, update_by TEXT, update_time TEXT, remark TEXT
    )');
    Db::execute('CREATE TABLE sys_job_log (
        job_log_id INTEGER PRIMARY KEY AUTOINCREMENT, job_id INTEGER, job_name TEXT, job_group TEXT,
        invoke_target TEXT, job_message TEXT, status TEXT, exception_info TEXT,
        start_time TEXT, end_time TEXT, create_time TEXT
    )');
    Db::name('sys_job')->insert([
        'job_id' => 1, 'job_name' => 'fixture', 'job_group' => 'DEFAULT',
        'invoke_target' => 'ryTask.ryNoParams()', 'cron_expression' => '0 0 12 * * ?',
        'misfire_policy' => '3', 'concurrent' => '1', 'status' => '0',
    ]);
    $service = new JobService();
    $now = new DateTimeImmutable('2026-03-01 12:00:00');
    $first = $service->tickDueJobs($now);
    $second = $service->tickDueJobs($now);
    check($first === 1, '第一个调度实例在触发点派发一次');
    check($second === 0, '第二个调度实例对同一触发秒不再派发');

    $claim = new ReflectionMethod(JobService::class, 'claimFire');
    $claim->setAccessible(true);
    $later = new DateTimeImmutable('2026-03-01 12:00:01');
    check($claim->invoke($service, 1, $later) === true, '下一秒触发点可重新抢占');
    check($claim->invoke($service, 1, $later) === false, '同一任务同一秒第二次抢占失败');
} catch (Throwable $e) {
    fwrite(STDERR, "FAIL: {$e->getMessage()}\n{$e->getTraceAsString()}\n");
    $exit = 1;
} finally {
    cleanupRegressionDirectory($path);
}
exit($exit);
