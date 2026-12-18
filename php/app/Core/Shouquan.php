<?php

/**
 * 网站授权管理（shouquan 表）
 *
 * 使用方：
 *  - api/shouquan/receive.php  接收 main.go 提交的服务商网址（首次默认授权 3 天）
 *  - api/shouquan/check.php    客户端登录前读取授权状态
 *  - 后台「授权管理」模块       查看授权列表、延长授权时间
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use PDOException;

final class Shouquan
{
    /**
     * 新网址首次登记的默认授权天数
     */
    public const DEFAULT_DAYS = 3;

    /**
     * 本次请求内是否已确认表存在（避免每次查询都访问 information_schema）
     */
    private static bool $ensured = false;

    /**
     * 确保 shouquan 表存在（老站点升级后无需重装即可使用）
     */
    public static function ensureTable(): void
    {
        if (self::$ensured) {
            return;
        }

        if (!Database::tableExists('shouquan')) {
            $statements = Schema::adminStatements();

            if (isset($statements['shouquan'])) {
                Database::execute($statements['shouquan']);
            }
        }

        self::$ensured = true;
    }

    /**
     * 网址归一化：去掉协议与路径，统一小写，便于唯一索引比对
     */
    public static function normalizeWebsite(string $website): string
    {
        $website = trim($website);

        if ($website === '') {
            return '';
        }

        $website = (string) preg_replace('#^(https?:)?//#i', '', $website);
        $website = explode('/', $website)[0];
        $website = explode('?', $website)[0];
        $website = strtolower(rtrim($website, '.'));

        return mb_substr($website, 0, 255);
    }

    /**
     * 登记网址（已存在则不重复写入）
     *
     * @return array{created:bool,row:array<string,mixed>}
     */
    public static function register(string $website, int $days = self::DEFAULT_DAYS): array
    {
        self::ensureTable();

        $website = self::normalizeWebsite($website);

        if ($website === '') {
            throw new \RuntimeException('网址不能为空。');
        }

        $existing = self::find($website);

        if ($existing !== null) {
            return ['created' => false, 'row' => $existing];
        }

        $days = max(1, min(3650, $days));
        $now = date('Y-m-d H:i:s');
        $expiresAt = date('Y-m-d H:i:s', time() + $days * 86400);

        try {
            Database::execute(
                'INSERT INTO `shouquan` (`website`, `authorized_at`, `created_at`, `updated_at`)
                 VALUES (:w, :a, :c, NULL)',
                ['w' => $website, 'a' => $expiresAt, 'c' => $now]
            );
        } catch (PDOException $e) {
            // 并发提交时唯一索引冲突：直接复用已存在的记录
            $row = self::find($website);

            if ($row === null) {
                throw $e;
            }

            return ['created' => false, 'row' => $row];
        }

        return ['created' => true, 'row' => (array) self::find($website)];
    }

    /**
     * 按网址查询授权记录
     *
     * @return array<string,mixed>|null
     */
    public static function find(string $website): ?array
    {
        self::ensureTable();

        $website = self::normalizeWebsite($website);

        if ($website === '') {
            return null;
        }

        return Database::fetch('SELECT * FROM `shouquan` WHERE `website` = :w LIMIT 1', ['w' => $website]);
    }

    /**
     * 授权记录是否仍在有效期内
     *
     * @param array<string,mixed>|null $row
     */
    public static function isAuthorized(?array $row): bool
    {
        if ($row === null) {
            return false;
        }

        $ts = strtotime((string) ($row['authorized_at'] ?? ''));

        return $ts !== false && $ts > time();
    }

    /**
     * 读取授权状态（供客户端登录前校验）
     *
     * @return array{website:string,authorized:bool,authorized_at:string,expires_in:int}
     */
    public static function status(string $website): array
    {
        $website = self::normalizeWebsite($website);
        $row = $website === '' ? null : self::find($website);

        $authorizedAt = (string) ($row['authorized_at'] ?? '');
        $ts = $authorizedAt === '' ? false : strtotime($authorizedAt);

        return [
            'website'       => $website,
            'authorized'    => self::isAuthorized($row),
            'authorized_at' => $ts === false ? '' : date('Y-m-d H:i:s', $ts),
            'expires_in'    => $ts === false ? 0 : (int) floor(($ts - time()) / 86400),
        ];
    }

    /**
     * 分页查询授权记录
     *
     * @param array{keyword?:string,status?:string,sort?:string} $filters
     * @return array{items:array<int,array<string,mixed>>,total:int}
     */
    public static function paginate(array $filters, int $page, int $perPage): array
    {
        self::ensureTable();

        $where = [];
        $params = [];

        if (!empty($filters['keyword'])) {
            $where[] = '`website` LIKE :kw';
            $params['kw'] = '%' . $filters['keyword'] . '%';
        }

        if (!empty($filters['status'])) {
            $params['now'] = date('Y-m-d H:i:s');

            if ($filters['status'] === 'valid') {
                $where[] = '`authorized_at` > :now';
            } elseif ($filters['status'] === 'expired') {
                $where[] = '`authorized_at` <= :now';
            } else {
                unset($params['now']);
            }
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) (Database::value('SELECT COUNT(*) FROM `shouquan`' . $sqlWhere, $params) ?? 0);

        $orderBy = match ($filters['sort'] ?? '') {
            'id_asc'      => '`id` ASC',
            'expire_asc'  => '`authorized_at` ASC',
            'expire_desc' => '`authorized_at` DESC',
            default       => '`id` DESC',
        };

        $offset = max(0, ($page - 1) * $perPage);

        $items = Database::fetchAll(
            'SELECT * FROM `shouquan`' . $sqlWhere . ' ORDER BY ' . $orderBy . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * 延长授权时间（从当前到期时间与当前时间中较晚者开始累加）
     *
     * @return array{row:array<string,mixed>,authorized_at:string}
     */
    public static function extend(int $id, int $days): array
    {
        self::ensureTable();

        $row = Database::fetch('SELECT * FROM `shouquan` WHERE `id` = :id LIMIT 1', ['id' => $id]);

        if ($row === null) {
            throw new \RuntimeException('授权记录不存在或已被删除，请刷新列表后重试。');
        }

        $days = max(1, min(3650, $days));
        $current = strtotime((string) ($row['authorized_at'] ?? ''));
        $base = max(time(), $current === false ? time() : $current);
        $authorizedAt = date('Y-m-d H:i:s', $base + $days * 86400);

        Database::execute(
            'UPDATE `shouquan` SET `authorized_at` = :a, `updated_at` = :u WHERE `id` = :id',
            ['a' => $authorizedAt, 'u' => date('Y-m-d H:i:s'), 'id' => $id]
        );

        return [
            'row'           => $row,
            'authorized_at' => $authorizedAt,
        ];
    }
}