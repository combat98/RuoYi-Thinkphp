<?php
declare(strict_types=1);

namespace app\modules\system\service;

use app\exception\BusinessException;
use app\core\BaseService;
use think\facade\Db;

/**
 * 有序执行项目数据库升级并记录版本，兼容已手工执行补丁的数据库。
 * MySQL DDL 不支持整体回滚，因此每一步先检查结构，失败后可安全重试。
 */
class SchemaUpgradeService extends BaseService
{
    private const INTEGRITY = '20261004_integrity';
    private const MP = '20261113_mp_install';
    private const MODULE = '20261128_sys_module';

    /**
     * @return list<string> 本次完成的版本；空列表表示已是最新
     * @throws BusinessException 数据库类型不支持、基础表缺失或有其他升级进程
     */
    public function upgrade(bool $mpOnly = false): array
    {
        $connection = Db::connect();
        if ($connection->getConfig('type') !== 'mysql' || $connection->getConfig('prefix') !== '') {
            throw new BusinessException('数据库升级需要 MySQL 和空 DB_PREFIX，与项目默认 SQL 一致。');
        }

        // 数据库级命名锁串行化安装与升级，防止两个进程同时执行 DDL 或插入菜单。
        $lock = 'ruoyi_upgrade_' . substr(hash('sha256', (string) $connection->getConfig('database')), 0, 32);
        $rows = $connection->query('SELECT GET_LOCK(?, 0) AS acquired', [$lock]);
        if ((int) ($rows[0]['acquired'] ?? 0) !== 1) {
            throw new BusinessException('其他进程正在升级数据库，请稍后重试。');
        }

        try {
            $connection->execute('CREATE TABLE IF NOT EXISTS ruoyi_migration (
                version VARCHAR(64) NOT NULL PRIMARY KEY,
                applied_at DATETIME NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT="项目数据库升级记录"');
            $completed = [];
            $steps = $mpOnly ? [self::MP => 'installMp'] : [
                self::INTEGRITY => 'upgradeIntegrity',
                self::MP => 'installMp',
                self::MODULE => 'installModule',
            ];
            foreach ($steps as $version => $method) {
                if ($connection->table('ruoyi_migration')->where('version', $version)->find()) {
                    continue;
                }
                $this->{$method}();
                // 只有整步成功才记录版本，途中失败不会将半完成状态标记为成功。
                $connection->table('ruoyi_migration')->insert([
                    'version' => $version,
                    'applied_at' => date('Y-m-d H:i:s'),
                ]);
                $completed[] = $version;
            }
            return $completed;
        } finally {
            $connection->query('SELECT RELEASE_LOCK(?)', [$lock]);
        }
    }

    /** 按字段、索引分别判断，允许旧补丁部分执行后继续升级。 */
    private function upgradeIntegrity(): void
    {
        $connection = Db::connect();
        $userFields = $connection->getFields('sys_user');
        $jobFields = $connection->getFields('sys_job_log');
        if ($userFields === [] || $jobFields === []) {
            throw new BusinessException('基础表不存在，请先在新库导入全量 SQL。');
        }
        if (!isset($userFields['user_name_active'])) {
            $connection->execute("ALTER TABLE sys_user ADD COLUMN user_name_active VARCHAR(30)
                GENERATED ALWAYS AS (CASE WHEN del_flag = '0' THEN user_name ELSE NULL END) VIRTUAL");
        }
        if ($connection->query("SHOW INDEX FROM sys_user WHERE Key_name = 'uk_user_name_active'") === []) {
            if ($connection->table('sys_user')->where('del_flag', '0')->field('user_name')->group('user_name')->having('COUNT(*) > 1')->find()) {
                throw new BusinessException('存在重复的有效用户名，请先处理重复账号后重新升级。');
            }
            $connection->execute('ALTER TABLE sys_user ADD UNIQUE KEY uk_user_name_active (user_name_active)');
        }
        if (!isset($jobFields['job_id'])) {
            $connection->execute("ALTER TABLE sys_job_log ADD COLUMN job_id BIGINT DEFAULT NULL COMMENT '任务ID' AFTER job_log_id");
        }
        if ($connection->query("SHOW INDEX FROM sys_job_log WHERE Key_name = 'idx_sys_job_log_job_id'") === []) {
            $connection->execute('ALTER TABLE sys_job_log ADD KEY idx_sys_job_log_job_id (job_id)');
        }
    }

    /** 与历史 mp:install 共用安装脚本，保持菜单和令牌版本字段一致。 */
    private function installMp(): void
    {
        $this->executeFile('patch_mp_user.sql');
        $fields = Db::connect()->getFields('mp_user');
        if (!isset($fields['token_version'])) {
            Db::execute('ALTER TABLE mp_user ADD COLUMN token_version BIGINT NOT NULL DEFAULT 0');
        }
        Db::transaction(fn () => $this->executeFile('patch_mp_user_menu.sql'));
    }

    /** 业务模块表、菜单 module_id 字段、默认系统模块与管理菜单。 */
    private function installModule(): void
    {
        $this->executeFile('patch_sys_module.sql');
        $connection = Db::connect();
        $menuFields = $connection->getFields('sys_menu');
        if ($menuFields === []) {
            throw new BusinessException('基础表不存在，请先在新库导入全量 SQL。');
        }
        if (!isset($menuFields['module_id'])) {
            $connection->execute("ALTER TABLE sys_menu ADD COLUMN module_id BIGINT NOT NULL DEFAULT 0 COMMENT '所属模块ID（0公共）' AFTER menu_id");
            // DDL 后强制刷新字段缓存，否则后续 ORM 更新会静默丢弃 module_id
            $connection->getSchemaInfo('sys_menu', true);
        }
        if ($connection->query("SHOW INDEX FROM sys_menu WHERE Key_name = 'idx_sys_menu_module_id'") === []) {
            $connection->execute('ALTER TABLE sys_menu ADD KEY idx_sys_menu_module_id (module_id)');
        }
        $systemId = (int) ($connection->table('sys_module')->where('module_code', 'system')->value('module_id') ?: 0);
        if ($systemId > 0) {
            // 刚 ALTER 后 ORM 字段缓存可能未刷新，使用原生 SQL 挂接存量菜单
            $connection->execute(
                'UPDATE sys_menu SET module_id = ? WHERE module_id = 0 OR module_id IS NULL',
                [$systemId]
            );
        }
        Db::transaction(fn () => $this->executeFile('patch_sys_module_menu.sql'));
    }

    /** 仅执行仓库内固定脚本；这些脚本不含存储过程或字符串内的分号。 */
    private function executeFile(string $name): void
    {
        $path = app()->getRootPath() . 'sql/' . $name;
        $content = file_get_contents($path);
        if ($content === false) {
            throw new \RuntimeException('无法读取数据库升级脚本');
        }
        $sql = preg_replace('/^--.*$/m', '', $content);
        foreach (explode(';', $sql) as $statement) {
            if (trim($statement) !== '') {
                Db::execute(trim($statement));
            }
        }
    }
}
