<?php

/**
 * 安装器核心
 *
 * 职责：环境自检、数据库连通性检测、结构创建与初始化、admin(id=1) 冲突处理、
 *      config/config.php 与 install/install.lock 生成、强制重装前的数据备份。
 *
 * 约束：
 *  - 不依赖后台 Config 已存在，所有数据库操作使用显式传入的连接参数；
 *  - 建表/初始化失败自动回滚，本次新建的表会被回收，避免留下半成品；
 *  - 表结构完全对齐 Go 端 main.go 的 GORM 模型，字段不增不减。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Install;

use App\Core\Database;
use App\Core\Schema;
use PDO;
use PDOException;
use Throwable;

final class Installer
{
    public const COMPANY = '长春幻隐网络科技有限公司';
    public const SITE = 'https://www.ayjrw.cn';
    public const DOWNLOAD = 'https://im.ayjrw.cn/app.php';
    public const PRODUCT = '幻隐即时通讯';
    public const APP_NAME = '幻隐 IM 管理后台';

    public const SEED_ACCOUNT = 'admin';
    public const SEED_PASSWORD = '123456';
    public const SUPER_ADMIN_ID = 1;
    public const MIN_PHP = '8.0.0';

    /** 冲突处理策略 */
    public const MODE_FRESH = 'fresh';      // 全新建库建表
    public const MODE_SKIP = 'skip';        // 保留既有 users 与数据，仅补建缺失表
    public const MODE_FORCE = 'force';      // 备份既有数据后强制重装

    private string $rootDir;

    /** @var array<int, array{status: string, text: string, time: string}> */
    private array $logs = [];

    /** @var string[] 本次新建的表（失败时回收） */
    private array $createdTables = [];

    public function __construct(?string $rootDir = null)
    {
        $this->rootDir = rtrim($rootDir ?? (defined('ROOT_DIR') ? ROOT_DIR : dirname(__DIR__, 2)), '/');
    }

    /**
     * 品牌信息（视图统一取用）
     *
     * @return array{company: string, site: string, app_name: string, product: string}
     */
    public static function brand(): array
    {
        return [
            'company'  => self::COMPANY,
            'site'     => self::SITE,
            'download' => self::DOWNLOAD,
            'app_name' => self::APP_NAME,
            'product'  => self::PRODUCT,
        ];
    }

    /**
     * 表单默认值
     *
     * @return array{host: string, port: string, name: string, user: string, pass: string, prefix: string}
     */
    public static function defaults(): array
    {
        return [
            'host'   => '127.0.0.1',
            'port'   => '3306',
            'name'   => '',
            'user'   => '',
            'pass'   => '',
            'prefix' => '',
        ];
    }

    public function rootDir(): string
    {
        return $this->rootDir;
    }

    public function configPath(): string
    {
        return $this->rootDir . '/config/config.php';
    }

    public function lockPath(): string
    {
        return $this->rootDir . '/install/install.lock';
    }

    public function installed(): bool
    {
        return is_file($this->lockPath()) && is_file($this->configPath());
    }

    /**
     * 环境自检
     *
     * @return array<int, array{label: string, ok: bool, required: bool, detail: string}>
     */
    public function requirements(): array
    {
        $items = [];

        $items[] = $this->requirement(
            'PHP 版本 ≥ ' . self::MIN_PHP,
            version_compare(PHP_VERSION, self::MIN_PHP, '>='),
            true,
            '当前版本 ' . PHP_VERSION
        );

        $items[] = $this->requirement(
            'PDO 扩展',
            extension_loaded('pdo'),
            true,
            extension_loaded('pdo') ? '已启用' : '未启用 pdo 扩展'
        );

        $items[] = $this->requirement(
            'PDO MySQL 驱动',
            extension_loaded('pdo_mysql'),
            true,
            extension_loaded('pdo_mysql') ? '已启用 pdo_mysql' : '未启用 pdo_mysql 扩展'
        );

        $items[] = $this->requirement(
            'JSON 扩展',
            function_exists('json_encode'),
            true,
            function_exists('json_encode') ? '可用' : '不可用'
        );

        $items[] = $this->requirement(
            'mbstring 扩展',
            extension_loaded('mbstring'),
            false,
            extension_loaded('mbstring') ? '已启用' : '未启用，长文本截断将按字节处理'
        );

        $items[] = $this->requirement(
            'password_hash 可用',
            function_exists('password_hash'),
            true,
            function_exists('password_hash') ? '支持 bcrypt 哈希' : '不可用'
        );

        $items[] = $this->requirement(
            'Session 可用',
            function_exists('session_start'),
            true,
            function_exists('session_start') ? '可用' : '不可用'
        );

        $items[] = $this->requirement(
            'config/ 目录可写',
            $this->dirWritable($this->rootDir . '/config'),
            true,
            $this->writableDetail($this->rootDir . '/config')
        );

        $items[] = $this->requirement(
            'install/ 目录可写',
            $this->dirWritable($this->rootDir . '/install'),
            true,
            $this->writableDetail($this->rootDir . '/install')
        );

        $items[] = $this->requirement(
            'storage/logs/ 目录可写',
            $this->dirWritable($this->rootDir . '/storage/logs'),
            false,
            $this->writableDetail($this->rootDir . '/storage/logs')
        );

        return $items;
    }

    /**
     * 是否存在必须项未通过
     *
     * @param array<int, array{ok: bool, required: bool}>|null $items
     */
    public function requirementFailed(?array $items = null): bool
    {
        foreach ($items ?? $this->requirements() as $item) {
            if ($item['required'] && !$item['ok']) {
                return true;
            }
        }

        return false;
    }

    /**
     * 校验并规范化提交的数据库配置
     *
     * @param array<string, mixed> $input
     * @return array{values: array<string, string>, errors: array<string, string>}
     */
    public static function normalize(array $input): array
    {
        $values = [
            'host'   => trim((string) ($input['host'] ?? '')),
            'port'   => trim((string) ($input['port'] ?? '3306')),
            'name'   => trim((string) ($input['name'] ?? '')),
            'user'   => trim((string) ($input['user'] ?? '')),
            'pass'   => (string) ($input['pass'] ?? ''),
            'prefix' => trim((string) ($input['prefix'] ?? '')),
        ];

        if ($values['host'] === '') {
            $values['host'] = '127.0.0.1';
        }

        if ($values['port'] === '') {
            $values['port'] = '3306';
        }

        $errors = [];

        if (!preg_match('/^[A-Za-z0-9\.\-\_:\[\]]+$/', $values['host'])) {
            $errors['host'] = '数据库地址格式不正确，请填写 127.0.0.1 或域名。';
        }

        if (!preg_match('/^\d{1,5}$/', $values['port']) || (int) $values['port'] < 1 || (int) $values['port'] > 65535) {
            $errors['port'] = '端口需为 1 - 65535 之间的整数，MySQL 默认 3306。';
        }

        if ($values['name'] === '') {
            $errors['name'] = '请填写数据库名称。';
        } elseif (!preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $values['name'])) {
            $errors['name'] = '数据库名称仅支持字母、数字、下划线与短横线，长度 1-64。';
        }

        if ($values['user'] === '') {
            $errors['user'] = '请填写数据库账号。';
        } elseif (!preg_match('/^[A-Za-z0-9_\.\-@]{1,64}$/', $values['user'])) {
            $errors['user'] = '数据库账号格式不正确（仅支持字母、数字、下划线、点、短横线与 @）。';
        }

        if ($values['prefix'] !== '' && !preg_match('/^[A-Za-z0-9_]{1,24}$/', $values['prefix'])) {
            $errors['prefix'] = '表前缀仅支持字母、数字与下划线，最长 24 位。';
        }

        if (strlen($values['pass']) > 255) {
            $errors['pass'] = '数据库密码过长。';
        }

        return ['values' => $values, 'errors' => $errors];
    }

    /**
     * 连通性检测 + 现状盘点（不落盘、不改结构，可重复执行）
     *
     * @param array<string, string> $cfg
     * @return array<string, mixed>
     */
    public function testConnection(array $cfg): array
    {
        $result = [
            'ok'            => false,
            'message'       => '',
            'detail'        => '',
            'server_info'   => '',
            'database'      => (string) ($cfg['name'] ?? ''),
            'charset'       => '',
            'tables'        => [],
            'users_exist'   => false,
            'admin_exists'  => false,
            'admin_account' => '',
            'admin_nick'    => '',
            'counts'        => [],
            'exists_tables' => [],
            'missing'       => [],
        ];

        try {
            // 先用服务器级连接确认地址/端口/账号可用，再确认库是否存在
            $server = Database::connectServer($cfg);
            $version = (string) $server->query('SELECT VERSION()')->fetchColumn();
            $result['server_info'] = $version !== '' ? 'MySQL ' . $version : 'MySQL';
            $result['detail'] = '服务器连接成功（' . $result['server_info'] . '）';

            $dbName = (string) $cfg['name'];
            $stmt = $server->prepare('SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = :n LIMIT 1');
            $stmt->execute([':n' => $dbName]);

            if ($stmt->fetchColumn() === false) {
                $result['message'] = '数据库「' . $dbName . '」尚不存在，请先在 MySQL 中创建或更换数据库名称。';
                return $result;
            }

            $pdo = Database::connect($cfg);
            $result['charset'] = (string) $pdo->query('SELECT @@character_set_database')->fetchColumn();

            $tables = $this->tableList($pdo, $dbName);
            $result['tables'] = $tables;
            $result['exists_tables'] = array_values(array_intersect(Schema::tables(), $tables));
            $result['missing'] = array_values(array_diff(Schema::tables(), $tables));
            $result['users_exist'] = in_array('users', $tables, true);

            if ($result['users_exist']) {
                $admin = $pdo->query(
                    'SELECT id, account, nickname, cancelled, banned FROM `users` WHERE id = '
                    . self::SUPER_ADMIN_ID . ' LIMIT 1'
                )->fetch(PDO::FETCH_ASSOC) ?: null;

                if ($admin !== null) {
                    $result['admin_exists'] = true;
                    $result['admin_account'] = (string) ($admin['account'] ?? '');
                    $result['admin_nick'] = (string) ($admin['nickname'] ?? '');
                    $result['detail'] .= '；检测到 id=1 的既有账号「' . $result['admin_account'] . '」';
                }

                foreach (['users', 'chat_messages', 'group_messages', 'moments', 'reports'] as $table) {
                    if (in_array($table, $tables, true)) {
                        $result['counts'][$table] = (int) $pdo->query('SELECT COUNT(*) FROM `' . $table . '`')->fetchColumn();
                    }
                }
            }

            $result['ok'] = true;
            $result['message'] = '数据库连接成功，共检测到 ' . count($tables) . ' 张表，'
                . ($result['missing'] === [] ? '业务结构已完整。' : '缺失 ' . count($result['missing']) . ' 张待创建表。');
        } catch (PDOException $e) {
            $result['message'] = Database::friendlyError($e);
            $result['detail'] = '错误信息：' . $e->getMessage();
        } catch (Throwable $e) {
            $result['message'] = Database::friendlyError($e);
            $result['detail'] = '错误信息：' . $e->getMessage();
        }

        return $result;
    }

    /**
     * 执行安装
     *
     * @param array<string, string> $cfg
     * @param string $mode Installer::MODE_FRESH | MODE_SKIP | MODE_FORCE
     * @return array<string, mixed>
     */
    public function run(array $cfg, string $mode = self::MODE_FRESH): array
    {
        $this->logs = [];
        $this->createdTables = [];

        $mode = in_array($mode, [self::MODE_FRESH, self::MODE_SKIP, self::MODE_FORCE], true)
            ? $mode
            : self::MODE_FRESH;

        $result = [
            'ok'          => false,
            'mode'        => $mode,
            'message'     => '',
            'backup'      => '',
            'created'     => [],
            'seeded'      => false,
            'tables'      => [],
            'admin'       => [],
            'config_path' => $this->configPath(),
            'lock_path'   => $this->lockPath(),
            'logs'        => [],
        ];

        try {
            $this->log('run', '开始处理：数据库 ' . $cfg['name'] . ' @ ' . $cfg['host'] . ':' . $cfg['port']);
            $pdo = Database::connect($cfg);
            $existing = $this->tableList($pdo, (string) $cfg['name']);
            $this->log('info', '当前数据库已有 ' . count($existing) . ' 张表');

            // 强制重装：先备份全部既有数据
            if ($mode === self::MODE_FORCE && $existing !== []) {
                $result['backup'] = $this->backup($pdo, $existing);
                $this->log('ok', '已导出既有数据备份：' . $result['backup']);
            }

            // 强制重装：回收既有表（仅限本项目定义的表，绝不动其他业务表）
            if ($mode === self::MODE_FORCE) {
                foreach (Schema::dropStatements() as $sql) {
                    if (!preg_match('/`([a-z_]+)`/i', $sql, $m)) {
                        continue;
                    }
                    if (!in_array($m[1], $existing, true)) {
                        continue;
                    }
                    $pdo->exec($sql);
                    $this->log('warn', '已清除旧表 ' . $m[1]);
                }
                $existing = $this->tableList($pdo, (string) $cfg['name']);
            }

            // 建表：MySQL 的 DDL 会隐式提交，不能用事务包裹；
            // 因此逐条执行并在失败时回收本次新建的表，保证不留半成品结构。
            try {
                foreach (Schema::statements() as $sql) {
                    $pdo->exec($sql);
                    if (preg_match('/CREATE TABLE IF NOT EXISTS `([a-z_]+)`/i', $sql, $m)) {
                        if (!in_array($m[1], $existing, true)) {
                            $this->createdTables[] = $m[1];
                        }
                    }
                }
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $this->recycleCreatedTables($pdo);
                throw $e;
            }

            $result['created'] = $this->createdTables;
            $this->log(
                $this->createdTables === [] ? 'info' : 'ok',
                $this->createdTables === [] ? '数据表已齐备，无需新建' : '已创建数据表：' . implode('、', $this->createdTables)
            );

            // 初始化 id=1 超级管理员：写入操作放在事务中，异常时整体回滚
            $pdo->beginTransaction();
            try {
                if ($mode === self::MODE_SKIP) {
                    $admin = $this->adminRow($pdo);
                    if ($admin === null) {
                        $this->seedAdmin($pdo);
                        $result['seeded'] = true;
                        $this->log('ok', '未检测到 id=1 账号，已补充创建超级管理员 ' . self::SEED_ACCOUNT);
                    } else {
                        $this->log('info', '已按“跳过”策略保留既有 id=1 账号「' . (string) $admin['account'] . '」，未覆盖任何数据');
                    }
                } else {
                    $this->seedAdmin($pdo);
                    $result['seeded'] = true;
                    $this->log('ok', '已写入超级管理员：账号 ' . self::SEED_ACCOUNT . '，初始密码 ' . self::SEED_PASSWORD . '（password_hash 存储）');
                }
                $pdo->commit();
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            }

            $result['admin'] = $this->adminRow($pdo) ?? [];
            if ($result['admin'] === []) {
                throw new \RuntimeException('超级管理员初始化失败：未找到 id=1 的账号记录。');
            }
            $this->log('ok', '超级管理员校验通过：id=1 / ' . (string) ($result['admin']['account'] ?? ''));

            // 生成配置文件与锁文件
            $this->writeConfig($cfg);
            $this->log('ok', '已生成配置文件 config/config.php');
            $this->writeLock($cfg, $mode);
            $this->log('ok', '已写入安装锁 install/install.lock');

            $result['tables'] = $this->tableList($pdo, (string) $cfg['name']);
            $missing = array_values(array_diff(Schema::tables(), $result['tables']));
            if ($missing !== []) {
                throw new \RuntimeException('建表校验未通过，缺少：' . implode('、', $missing));
            }
            $this->log('ok', '结构校验通过：共 ' . count($result['tables']) . ' 张表');

            $result['ok'] = true;
            $result['message'] = '安装完成，数据表与超级管理员均已就绪。';
        } catch (Throwable $e) {
            $result['message'] = $e instanceof PDOException
                ? Database::friendlyError($e)
                : $e->getMessage();
            $this->log('fail', '安装中断：' . $result['message']);
        }

        $result['logs'] = $this->logs;

        return $result;
    }

    /**
     * 回收本次新建的表（事务失败后的兜底清理）
     */
    private function recycleCreatedTables(PDO $pdo): void
    {
        foreach (array_reverse($this->createdTables) as $table) {
            try {
                $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
                $this->log('warn', '回滚清理未完成的表 ' . $table);
            } catch (Throwable $e) {
                $this->log('fail', '清理表 ' . $table . ' 失败：' . $e->getMessage());
            }
        }

        $this->createdTables = [];
    }

    /**
     * 写入（或覆盖）id=1 超级管理员
     */
    private function seedAdmin(PDO $pdo): void
    {
        $hash = password_hash(self::SEED_PASSWORD, PASSWORD_DEFAULT);
        if (!is_string($hash) || $hash === '') {
            throw new \RuntimeException('密码哈希生成失败，请确认 PHP 环境正常。');
        }

        $sql = 'INSERT INTO `users` (`id`, `account`, `avatar`, `nickname`, `email`, `password_hash`, '
            . '`banned`, `cancelled`, `notify_push`, `notify_email`, `created_at`) '
            . 'VALUES (:id, :account, :avatar, :nickname, :email, :hash, 0, 0, 1, 0, :created_at) '
            . 'ON DUPLICATE KEY UPDATE `account` = VALUES(`account`), `nickname` = VALUES(`nickname`), '
            . '`email` = VALUES(`email`), `password_hash` = VALUES(`password_hash`), '
            . '`banned` = 0, `cancelled` = 0';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':id'         => self::SUPER_ADMIN_ID,
            ':account'    => self::SEED_ACCOUNT,
            ':avatar'     => '',
            ':nickname'   => '超级管理员',
            ':email'      => 'admin@ayjrw.cn',
            ':hash'       => $hash,
            ':created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * 读取 id=1 账号
     *
     * @return array<string, mixed>|null
     */
    private function adminRow(PDO $pdo): ?array
    {
        try {
            $stmt = $pdo->query(
                'SELECT id, account, nickname, email, cancelled, banned, created_at FROM `users` '
                . 'WHERE id = ' . self::SUPER_ADMIN_ID . ' LIMIT 1'
            );
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            return $row === false ? null : $row;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * 导出既有数据为 SQL 备份文件
     *
     * @param string[] $tables
     */
    public function backup(PDO $pdo, array $tables): string
    {
        $dir = $this->rootDir . '/storage/backups';
        $this->ensureDir($dir);

        $file = $dir . '/backup-' . date('Ymd-His') . '.sql';
        $handle = fopen($file, 'wb');
        if ($handle === false) {
            throw new \RuntimeException('备份文件创建失败，请检查 storage/backups 目录权限。');
        }

        fwrite($handle, "-- 幻隐即时通讯 · 强制重装前的数据备份\n");
        fwrite($handle, '-- 生成时间：' . date('Y-m-d H:i:s') . "\n");
        fwrite($handle, '-- 品牌：' . self::COMPANY . ' · ' . self::SITE . "\n\n");
        fwrite($handle, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n");

        foreach ($tables as $table) {
            if (!in_array($table, Schema::tables(), true)) {
                continue;
            }

            try {
                $create = $pdo->query('SHOW CREATE TABLE `' . $table . '`')->fetch(PDO::FETCH_ASSOC);
                $createSql = is_array($create) ? (string) ($create['Create Table'] ?? '') : '';
                if ($createSql === '') {
                    continue;
                }

                fwrite($handle, 'DROP TABLE IF EXISTS `' . $table . "`;\n");
                fwrite($handle, $createSql . ";\n\n");

                $rows = $pdo->query('SELECT * FROM `' . $table . '`');
                while ($row = $rows->fetch(PDO::FETCH_ASSOC)) {
                    $cols = [];
                    $vals = [];
                    foreach ($row as $col => $val) {
                        $cols[] = '`' . $col . '`';
                        $vals[] = $val === null ? 'NULL' : $pdo->quote((string) $val);
                    }
                    fwrite(
                        $handle,
                        'INSERT INTO `' . $table . '` (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $vals) . ");\n"
                    );
                }
                fwrite($handle, "\n");
            } catch (Throwable $e) {
                fwrite($handle, '-- 表 ' . $table . ' 导出失败：' . $e->getMessage() . "\n\n");
            }
        }

        fwrite($handle, "SET FOREIGN_KEY_CHECKS = 1;\n");
        fclose($handle);

        return $file;
    }

    /**
     * 生成 config/config.php
     *
     * @param array<string, string> $cfg
     */
    public function writeConfig(array $cfg): void
    {
        $data = [
            'app' => [
                'name'             => self::APP_NAME,
                'brand'            => self::COMPANY,
                'site'             => self::SITE,
                'download'         => self::DOWNLOAD,
                'product'          => self::PRODUCT,
                'timezone'         => 'Asia/Shanghai',
                'debug'            => false,
                'super_admin_id'   => self::SUPER_ADMIN_ID,
                'session_name'     => 'HYIM_ADMIN_SID',
                'session_lifetime' => 43200,
                'idle_timeout'     => 1800,
            ],
            'db' => [
                'host'    => (string) $cfg['host'],
                'port'    => (int) $cfg['port'],
                'name'    => (string) $cfg['name'],
                'user'    => (string) $cfg['user'],
                'pass'    => (string) $cfg['pass'],
                'charset' => 'utf8mb4',
                'prefix'  => (string) ($cfg['prefix'] ?? ''),
            ],
        ];

        $php = "<?php\n\n"
            . "/**\n"
            . " * 幻隐 IM 管理后台 · 运行配置\n"
            . " *\n"
            . " * 本文件由安装向导于 " . date('Y-m-d H:i:s') . " 自动生成，请勿手工修改。\n"
            . " * 品牌：" . self::COMPANY . ' · ' . self::SITE . "\n"
            . " */\n\n"
            . "declare(strict_types=1);\n\n"
            . "// 防止通过浏览器直接访问配置文件（部分环境不读取 .htaccess，此处做运行时兜底）。\n"
            . "defined('HYIM_BOOTSTRAPPED') || exit('Access denied.');\n\n"
            . 'return ' . var_export($data, true) . ";\n";

        $this->atomicWrite($this->configPath(), $php);

        if (!is_file($this->configPath())) {
            throw new \RuntimeException('配置文件写入失败，请检查 config/ 目录权限。');
        }
    }

    /**
     * 写入 install/install.lock
     *
     * @param array<string, string> $cfg
     */
    public function writeLock(array $cfg, string $mode): void
    {
        $payload = [
            'installed_at'    => date('c'),
            'mode'            => $mode,
            'version'         => '1.0.0',
            'company'         => self::COMPANY,
            'site'            => self::SITE,
            'php'             => PHP_VERSION,
            'super_admin_id'  => self::SUPER_ADMIN_ID,
            'super_admin'     => self::SEED_ACCOUNT,
            'database'        => (string) $cfg['name'],
            'db_host'         => (string) $cfg['host'],
            'db_port'         => (int) $cfg['port'],
            'tables'          => count(Schema::tables()),
        ];

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        if (!is_string($json)) {
            throw new \RuntimeException('安装锁内容序列化失败。');
        }

        $this->atomicWrite($this->lockPath(), "/* 幻隐即时通讯安装锁，删除本文件可重新进入安装向导 */\n" . $json . "\n");

        if (!is_file($this->lockPath())) {
            throw new \RuntimeException('安装锁写入失败，请检查 install/ 目录权限。');
        }
    }

    /**
     * 删除安装锁（危险操作，仅在用户明确要求重新安装时使用）
     */
    public function removeLock(): bool
    {
        return is_file($this->lockPath()) && @unlink($this->lockPath());
    }

    /**
     * @return array<int, array{status: string, text: string, time: string}>
     */
    public function logs(): array
    {
        return $this->logs;
    }

    private function log(string $status, string $text): void
    {
        $this->logs[] = [
            'status' => $status,
            'text'   => $text,
            'time'   => date('H:i:s'),
        ];
    }

    /**
     * @return string[]
     */
    private function tableList(PDO $pdo, string $dbName): array
    {
        $stmt = $pdo->prepare('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :n ORDER BY TABLE_NAME');
        $stmt->execute([':n' => $dbName]);
        $list = [];

        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $list[] = (string) $name;
        }

        return $list;
    }

    /**
     * @return array{label: string, ok: bool, required: bool, detail: string}
     */
    private function requirement(string $label, bool $ok, bool $required, string $detail): array
    {
        return ['label' => $label, 'ok' => $ok, 'required' => $required, 'detail' => $detail];
    }

    private function dirWritable(string $dir): bool
    {
        if (!is_dir($dir)) {
            return @mkdir($dir, 0755, true) || is_dir($dir);
        }

        return is_writable($dir);
    }

    private function writableDetail(string $dir): string
    {
        if (!is_dir($dir)) {
            return '目录不存在且创建失败：' . $dir;
        }

        return is_writable($dir) ? '可写' : '不可写，请执行 chmod -R 755 ' . $dir;
    }

    private function ensureDir(string $dir): void
    {
        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('目录创建失败：' . $dir);
        }
    }

    private function atomicWrite(string $path, string $content): void
    {
        $this->ensureDir(dirname($path));

        $tmp = $path . '.tmp' . bin2hex(random_bytes(4));
        if (file_put_contents($tmp, $content, LOCK_EX) === false) {
            @unlink($tmp);
            throw new \RuntimeException('文件写入失败：' . $path);
        }

        @chmod($tmp, 0640);

        if (!@rename($tmp, $path)) {
            @unlink($tmp);
            throw new \RuntimeException('文件写入失败（重命名被拒绝）：' . $path);
        }
    }
}