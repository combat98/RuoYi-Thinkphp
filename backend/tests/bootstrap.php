<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';

/** 回归脚本共享临时目录清理，确保测试数据不会遗留或误删其他目录。 */
function cleanupRegressionDirectory(string $path): void
{
    if (!is_dir($path)) {
        return;
    }
    if (!str_starts_with(basename($path), 'ruoyi-')) {
        throw new RuntimeException('拒绝清理非测试目录');
    }
    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($files as $file) {
        if ($file->isDir() && !$file->isLink()) {
            rmdir($file->getPathname());
        } else {
            unlink($file->getPathname());
        }
    }
    rmdir($path);
}
