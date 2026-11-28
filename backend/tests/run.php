<?php
declare(strict_types=1);

/**
 * 独立进程执行回归脚本，隔离各脚本的全局函数、类和 ThinkPHP 容器。
 * --lint 只检查项目 PHP 文件语法，不启动应用或连接数据库。
 */
$root = dirname(__DIR__);
$lint = in_array('--lint', $argv, true);
$files = [];
if ($lint) {
    foreach (['app', 'config', 'route', 'tests', 'public'] as $directory) {
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(
            $root . '/' . $directory,
            FilesystemIterator::SKIP_DOTS
        ));
        foreach ($iterator as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }
    $files[] = $root . '/think';
} else {
    $files = glob(__DIR__ . '/*_regression.php') ?: [];
}
sort($files);
if ($files === []) {
    fwrite(STDERR, "未找到待验证文件。\n");
    exit(1);
}

$failed = [];
foreach ($files as $file) {
    $command = $lint ? [PHP_BINARY, '-l', $file] : [PHP_BINARY, $file];
    $process = proc_open($command, [0 => STDIN, 1 => STDOUT, 2 => STDERR], $pipes, $root);
    if (!is_resource($process) || proc_close($process) !== 0) {
        $failed[] = basename($file);
    }
}
echo ($lint ? '语法检查' : '回归测试') . '：' . count($files) . ' 个文件，失败 ' . count($failed) . " 个。\n";
if ($failed !== []) {
    fwrite(STDERR, implode("\n", $failed) . "\n");
}
exit($failed === [] ? 0 : 1);
