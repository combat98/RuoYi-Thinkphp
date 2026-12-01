<?php
declare(strict_types=1);

namespace app\infrastructure\logging;

/**
 * 操作日志注解
 *
 * businessType 取值见下方常量；展示文案见 BUSINESS_TYPE_LABEL。
 */
#[\Attribute(\Attribute::TARGET_METHOD)]
class OperLog
{
    /** 其它 */
    public const OTHER = 0;
    /** 新增 */
    public const INSERT = 1;
    /** 修改 */
    public const UPDATE = 2;
    /** 删除 */
    public const DELETE = 3;
    /** 授权 */
    public const GRANT = 4;
    /** 导出 */
    public const EXPORT = 5;
    /** 导入 */
    public const IMPORT = 6;
    /** 强退 */
    public const FORCE = 7;
    /** 生成代码 */
    public const GENCODE = 8;
    /** 清空 */
    public const CLEAN = 9;

    /** 业务类型文案（导出/展示共用） */
    public const BUSINESS_TYPE_LABEL = [
        self::OTHER => '其它',
        self::INSERT => '新增',
        self::UPDATE => '修改',
        self::DELETE => '删除',
        self::GRANT => '授权',
        self::EXPORT => '导出',
        self::IMPORT => '导入',
        self::FORCE => '强退',
        self::GENCODE => '生成代码',
        self::CLEAN => '清空数据',
    ];

    public function __construct(
        public string $title,
        public int $businessType = self::OTHER,
    ) {
    }

    /** 将业务类型转为中文标签，未知类型回退为数字字符串 */
    public static function label(int $businessType): string
    {
        return self::BUSINESS_TYPE_LABEL[$businessType] ?? (string) $businessType;
    }
}
