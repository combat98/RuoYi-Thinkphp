<?php
declare(strict_types=1);

namespace app\core\http\response;

use app\common\utils\CamelCase;
use think\Response;

class AjaxResult
{
    public static function success(string $msg = '操作成功', array $extra = []): Response
    {
        return json(array_merge([
            'code' => HttpStatus::SUCCESS,
            'msg'  => $msg,
        ], CamelCase::convert($extra)));
    }

    public static function error(string $msg = '操作失败', int $code = HttpStatus::ERROR, array $extra = []): Response
    {
        return json(array_merge([
            'code' => $code,
            'msg'  => $msg,
        ], CamelCase::convert($extra)));
    }

    public static function data(mixed $data, string $msg = '操作成功'): Response
    {
        return json([
            'code' => HttpStatus::SUCCESS,
            'msg'  => $msg,
            'data' => CamelCase::convert(self::toArray($data)),
        ]);
    }

    public static function table(array $rows, int $total): Response
    {
        return json([
            'code'  => HttpStatus::SUCCESS,
            'msg'   => '查询成功',
            'rows'  => CamelCase::convert($rows),
            'total' => $total,
        ]);
    }

    public static function raw(array $payload): Response
    {
        return json(CamelCase::convert($payload));
    }

    public static function rawExact(array $payload): Response
    {
        return json($payload);
    }

    private static function toArray(mixed $data): mixed
    {
        if (is_object($data) && method_exists($data, 'toArray')) {
            return $data->toArray();
        }
        if (is_array($data)) {
            return array_map(fn($item) => self::toArray($item), $data);
        }
        return $data;
    }
}
