<?php
declare(strict_types=1);

namespace app\infrastructure\excel;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use think\Response;

class ExcelExport
{
    /**
     * @param list<string> $headers
     * @param list<list<mixed>> $rows
     */
    public static function download(string $filename, array $headers, array $rows): Response
    {
        self::cleanupStale(runtime_path(), 'export_*.xlsx', 86400);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::escapeRow($headers), null, 'A1');
        if ($rows) {
            $safeRows = [];
            foreach ($rows as $row) {
                $safeRows[] = self::escapeRow(is_array($row) ? $row : [$row]);
            }
            $sheet->fromArray($safeRows, null, 'A2');
        }

        $base = preg_replace('/\.(xlsx|csv)$/i', '', $filename) ?: 'export';
        $tmp = runtime_path() . 'export_' . uniqid('', true) . '.xlsx';
        (new Xlsx($spreadsheet))->save($tmp);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        register_shutdown_function(static function () use ($tmp): void {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        });

        return download($tmp, $base . '.xlsx')->expire(0);
    }

    /** 清理超时临时文件 */
    public static function cleanupStale(string $dir, string $pattern, int $maxAgeSeconds): int
    {
        $count = 0;
        $threshold = time() - $maxAgeSeconds;
        foreach (glob(rtrim($dir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $pattern) ?: [] as $file) {
            if (!is_file($file)) {
                continue;
            }
            $mtime = @filemtime($file) ?: 0;
            if ($mtime > 0 && $mtime < $threshold) {
                if (@unlink($file)) {
                    $count++;
                }
            }
        }
        return $count;
    }

    /** @param list<mixed> $row @return list<mixed> */
    private static function escapeRow(array $row): array
    {
        $out = [];
        foreach ($row as $cell) {
            $out[] = self::escapeCell($cell);
        }
        return $out;
    }

    private static function escapeCell(mixed $value): mixed
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        // 防止 Excel 公式注入（= + - @ 及制表符/回车）
        if (preg_match('/^[=+\-@\t\r]/', $value)) {
            return "'" . $value;
        }
        return $value;
    }
}
