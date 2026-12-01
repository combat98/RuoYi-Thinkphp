<?php
declare(strict_types=1);

namespace app\infrastructure\excel;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\IReader;

/**
 * Excel 导入（xls/xlsx）
 */
class ExcelImport
{
    private const MAX_BYTES = 2 * 1024 * 1024; // 2MB
    private const MAX_ROWS = 5000;

    /**
     * 读取首个工作表，第一行作为表头，返回关联数组列表
     *
     * @return list<array<string, string>>
     */
    public static function readAssoc(string $path): array
    {
        if ($path === '' || !is_file($path)) {
            throw new \app\core\exception\InputException('上传文件不存在');
        }
        $size = (int) filesize($path);
        if ($size <= 0) {
            throw new \app\core\exception\InputException('上传文件为空');
        }
        if ($size > self::MAX_BYTES) {
            throw new \app\core\exception\InputException('导入文件不能超过 2MB');
        }

        // 多读 1 行用于探测是否超限（header + MAX_ROWS + 1）
        $probeRows = self::MAX_ROWS + 2;
        $reader = IOFactory::createReaderForFile($path);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if ($reader instanceof IReader && method_exists($reader, 'setReadFilter')) {
            $reader->setReadFilter(new class($probeRows) implements IReadFilter {
                public function __construct(private int $maxRows) {}
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= $this->maxRows;
                }
            });
        }

        $spreadsheet = $reader->load($path);
        $sheet = $spreadsheet->getActiveSheet();
        // 未过滤时也能拿到真实行数；过滤后若刚好读满探测上限则判定超限
        $highest = (int) $sheet->getHighestDataRow();
        $matrix = $sheet->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();
        unset($spreadsheet);

        if ($matrix === []) {
            return [];
        }
        if ($highest > self::MAX_ROWS + 1 || count($matrix) > self::MAX_ROWS + 1) {
            throw new \app\core\exception\InputException('导入数据不能超过 ' . self::MAX_ROWS . ' 行');
        }

        $headerRow = array_shift($matrix);
        $headers = [];
        foreach ((array) $headerRow as $i => $title) {
            $title = trim((string) $title);
            if ($title !== '') {
                $headers[$i] = $title;
            }
        }
        if ($headers === []) {
            throw new \app\core\exception\InputException('模板表头不正确，请下载最新导入模板');
        }

        $rows = [];
        foreach ($matrix as $line) {
            $line = (array) $line;
            $allEmpty = true;
            $row = [];
            foreach ($headers as $i => $title) {
                $val = isset($line[$i]) ? trim((string) $line[$i]) : '';
                if (str_starts_with($val, "'")) {
                    $val = substr($val, 1);
                }
                if ($val !== '') {
                    $allEmpty = false;
                }
                $row[$title] = $val;
            }
            if (!$allEmpty) {
                $rows[] = $row;
            }
        }
        return $rows;
    }
}
