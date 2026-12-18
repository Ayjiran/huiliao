<?php

/**
 * 数据库访问层（PDO 单例 + 预处理封装）
 *
 * 设计要点：
 *  - 全程 PDO 预处理，禁止字符串拼接入 SQL（防注入）。
 *  - 异常统一为 PDOException，由上层捕获并转换为友好提示。
 *  - 提供事务包装，出现异常自动回滚。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use PDO;
use PDOException;
use PDOStatement;
use Throwable;

final class Database
{
    private static ?PDO $pdo = null;

    /**
     * 建立（或复用）连接
     *
     * @param array<string,mixed> $cfg
     */
    public static function connect(array $cfg): PDO
    {
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int) ($cfg['port'] ?? 3306);
        $name = (string) ($cfg['name'] ?? '');
        $charset = (string) ($cfg['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $name, $charset);

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_STRINGIFY_FETCHES  => false,
            PDO::ATTR_PERSISTENT         => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES {$charset} COLLATE {$charset}_unicode_ci",
        ];

        return new PDO($dsn, (string) ($cfg['user'] ?? ''), (string) ($cfg['pass'] ?? ''), $options);
    }

    /**
     * 服务器级连接（不指定 dbname，供安装前检测库是否存在）
     *
     * @param array<string,mixed> $cfg
     */
    public static function connectServer(array $cfg): PDO
    {
        $host = (string) ($cfg['host'] ?? '127.0.0.1');
        $port = (int) ($cfg['port'] ?? 3306);
        $charset = (string) ($cfg['charset'] ?? 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);

        return new PDO(
            $dsn,
            (string) ($cfg['user'] ?? ''),
            (string) ($cfg['pass'] ?? ''),
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }

    /**
     * 后台默认连接
     */
    public static function pdo(): PDO
    {
        if (self::$pdo instanceof PDO) {
            return self::$pdo;
        }

        if (!Config::exists() && !Config::all()) {
            throw new PDOException('未找到数据库配置文件，请先完成安装向导。');
        }

        self::$pdo = self::connect(Config::db());

        return self::$pdo;
    }

    public static function reset(): void
    {
        self::$pdo = null;
    }

    /**
     * 执行预处理语句
     *
     * @param array<string,mixed>|array<int,mixed> $params
     */
    public static function query(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);

        foreach ($params as $key => $value) {
            $param = is_int($key) ? $key + 1 : (strpos($key, ':') === 0 ? $key : ':' . $key);
            $type = PDO::PARAM_STR;

            if (is_int($value)) {
                $type = PDO::PARAM_INT;
            } elseif (is_bool($value)) {
                $type = PDO::PARAM_BOOL;
                $value = $value ? 1 : 0;
            } elseif ($value === null) {
                $type = PDO::PARAM_NULL;
            }

            $stmt->bindValue($param, $value, $type);
        }

        $stmt->execute();

        return $stmt;
    }

    /**
     * @param array<string,mixed>|array<int,mixed> $params
     * @return array<string,mixed>|null
     */
    public static function fetch(string $sql, array $params = []): ?array
    {
        $row = self::query($sql, $params)->fetch();

        return $row === false ? null : $row;
    }

    /**
     * @param array<string,mixed>|array<int,mixed> $params
     * @return array<int,array<string,mixed>>
     */
    public static function fetchAll(string $sql, array $params = []): array
    {
        return self::query($sql, $params)->fetchAll();
    }

    /**
     * 取首行首列
     *
     * @param array<string,mixed>|array<int,mixed> $params
     * @return mixed
     */
    public static function value(string $sql, array $params = [])
    {
        $value = self::query($sql, $params)->fetchColumn();

        return $value === false ? null : $value;
    }

    /**
     * 执行写操作，返回受影响行数
     *
     * @param array<string,mixed>|array<int,mixed> $params
     */
    public static function execute(string $sql, array $params = []): int
    {
        return self::query($sql, $params)->rowCount();
    }

    public static function lastInsertId(): int
    {
        return (int) self::pdo()->lastInsertId();
    }

    /**
     * 事务包装：回调抛出异常则自动回滚
     *
     * @template T
     * @param callable():T $callback
     * @return T
     */
    public static function transaction(callable $callback)
    {
        $pdo = self::pdo();

        if ($pdo->inTransaction()) {
            return $callback();
        }

        $pdo->beginTransaction();

        try {
            $result = $callback();
            $pdo->commit();

            return $result;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public static function tableExists(string $table): bool
    {
        $row = self::fetch(
            'SELECT COUNT(*) AS c FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = :t',
            ['t' => $table]
        );

        return ((int) ($row['c'] ?? 0)) > 0;
    }

    /**
     * 将数据库异常翻译为可读的中文提示（不泄露 SQL 细节）
     */
    public static function friendlyError(Throwable $e): string
    {
        $message = $e->getMessage();
        $code = (int) $e->getCode();

        if ($e instanceof PDOException) {
            if (strpos($message, '2002') !== false || strpos($message, 'Connection refused') !== false) {
                return '无法连接数据库服务器，请确认数据库地址与端口是否正确、MySQL 服务是否已启动。';
            }

            if (strpos($message, '1045') !== false || strpos($message, 'Access denied') !== false) {
                return '数据库账号或密码错误，请检查后重试。';
            }

            if (strpos($message, '1049') !== false || strpos($message, 'Unknown database') !== false) {
                return '指定的数据库不存在，请先创建数据库或确认数据库名称是否拼写正确。';
            }

            if (strpos($message, '2005') !== false || strpos($message, 'Unknown MySQL server host') !== false) {
                return '数据库地址无法解析，请填写正确的 IP 或域名（默认 127.0.0.1）。';
            }

            if (strpos($message, '1044') !== false) {
                return '当前账号没有访问该数据库的权限，请更换账号或联系数据库管理员授权。';
            }

            switch ($code) {
                case 23000:
                    return '数据冲突：存在重复或关联约束限制，操作已回滚，请检查后重试。';
                case 42:
                    return '数据表结构缺失或字段不匹配，请确认已完成安装并建表成功。';
                default:
                    return '数据库操作失败，请稍后重试；如持续出现请联系技术支持。';
            }
        }

        return '系统处理时遇到异常，操作未生效，请稍后重试。';
    }
}
