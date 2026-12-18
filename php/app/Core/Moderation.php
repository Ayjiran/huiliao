<?php

/**
 * 内容与账号治理
 *
 * main.go 的 GORM 模型不包含"封号原因/时长""禁言""屏蔽""撤回""举报处理状态"等
 * 管理端字段，为保持与 Go 服务模型完全一致（AutoMigrate 不产生冲突），
 * 这些状态统一记录在 admin_ 前缀的扩展表中，并按需回写业务表的可见字段：
 *   - 封号：users.banned = 1
 *   - 禁言：admin_mutes 记录 + 该用户所在群的 group_members.muted = 1（使 Go 端即时生效）
 *   - 撤回：chat_messages.content 替换为撤回占位文案，原文留档在 admin_recalled_messages
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Moderation
{
    public const RECALL_PLACEHOLDER = '[该消息已被管理员撤回]';

    /**
     * 当前生效的封号记录（到期自动解封）
     *
     * @return array<string,mixed>|null
     */
    public static function currentBan(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            $row = Database::fetch(
                'SELECT * FROM `admin_bans`
                  WHERE `user_id` = :u AND `lifted_at` IS NULL
                  ORDER BY `id` DESC LIMIT 1',
                ['u' => $userId]
            );

            if ($row === null) {
                return null;
            }

            if (!self::isExpired($row)) {
                return $row;
            }

            self::liftBan($userId, 0);

            return null;
        } catch (Throwable $e) {
            ErrorHandler::writeLog($e);

            return null;
        }
    }

    /**
     * @param array<string,mixed> $row
     */
    private static function isExpired(array $row): bool
    {
        $expires = $row['expires_at'] ?? null;

        if ($expires === null || $expires === '') {
            return false;
        }

        $ts = strtotime((string) $expires);

        return $ts !== false && $ts <= time();
    }

    public static function isBanned(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $row = Database::fetch('SELECT `banned` FROM `users` WHERE `id` = :id', ['id' => $userId]);

        if ($row === null) {
            return false;
        }

        $banned = (int) $row['banned'] === 1;

        if (!$banned) {
            return false;
        }

        // users.banned 为 1 但封号记录已到期：自动解封
        if (self::currentBan($userId) === null) {
            try {
                Database::execute('UPDATE `users` SET `banned` = 0 WHERE `id` = :id', ['id' => $userId]);
            } catch (Throwable $e) {
                ErrorHandler::writeLog($e);
            }

            return false;
        }

        return true;
    }

    /**
     * 封号
     *
     * @param int $days 0 = 永久
     */
    public static function ban(int $userId, string $reason, int $days, int $adminId): bool
    {
        return Database::transaction(static function () use ($userId, $reason, $days, $adminId): bool {
            $now = date('Y-m-d H:i:s');
            $expires = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null;

            Database::execute(
                'UPDATE `admin_bans` SET `lifted_at` = :t, `lifted_by` = :b
                  WHERE `user_id` = :u AND `lifted_at` IS NULL',
                ['t' => $now, 'b' => $adminId, 'u' => $userId]
            );

            Database::execute(
                'INSERT INTO `admin_bans`
                    (`user_id`, `reason`, `duration_days`, `started_at`, `expires_at`, `admin_id`, `created_at`)
                 VALUES (:u, :r, :d, :s, :e, :a, :c)',
                [
                    'u' => $userId,
                    'r' => mb_substr($reason, 0, 255),
                    'd' => $days,
                    's' => $now,
                    'e' => $expires,
                    'a' => $adminId,
                    'c' => $now,
                ]
            );

            Database::execute('UPDATE `users` SET `banned` = 1 WHERE `id` = :id', ['id' => $userId]);

            return true;
        });
    }

    /**
     * 解封
     */
    public static function liftBan(int $userId, int $adminId): bool
    {
        return Database::transaction(static function () use ($userId, $adminId): bool {
            $now = date('Y-m-d H:i:s');

            Database::execute(
                'UPDATE `admin_bans` SET `lifted_at` = :t, `lifted_by` = :b
                  WHERE `user_id` = :u AND `lifted_at` IS NULL',
                ['t' => $now, 'b' => $adminId, 'u' => $userId]
            );

            Database::execute('UPDATE `users` SET `banned` = 0 WHERE `id` = :id', ['id' => $userId]);

            return true;
        });
    }

    /**
     * 当前生效的禁言记录（到期自动解除）
     *
     * @return array<string,mixed>|null
     */
    public static function currentMute(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        try {
            $row = Database::fetch(
                'SELECT * FROM `admin_mutes`
                  WHERE `user_id` = :u AND `lifted_at` IS NULL
                  ORDER BY `id` DESC LIMIT 1',
                ['u' => $userId]
            );

            if ($row === null) {
                return null;
            }

            if (!self::isExpired($row)) {
                return $row;
            }

            self::liftMute($userId, 0);

            return null;
        } catch (Throwable $e) {
            ErrorHandler::writeLog($e);

            return null;
        }
    }

    public static function isMuted(int $userId): bool
    {
        return self::currentMute($userId) !== null;
    }

    /**
     * 禁言（同时在用户所在的全部群内置 muted，使 Go 端立即生效）
     *
     * @param int $days 0 = 永久
     */
    public static function mute(int $userId, string $reason, int $days, int $adminId): bool
    {
        return Database::transaction(static function () use ($userId, $reason, $days, $adminId): bool {
            $now = date('Y-m-d H:i:s');
            $expires = $days > 0 ? date('Y-m-d H:i:s', time() + $days * 86400) : null;

            Database::execute(
                'UPDATE `admin_mutes` SET `lifted_at` = :t, `lifted_by` = :b
                  WHERE `user_id` = :u AND `lifted_at` IS NULL',
                ['t' => $now, 'b' => $adminId, 'u' => $userId]
            );

            Database::execute(
                'INSERT INTO `admin_mutes`
                    (`user_id`, `reason`, `duration_days`, `started_at`, `expires_at`, `admin_id`, `created_at`)
                 VALUES (:u, :r, :d, :s, :e, :a, :c)',
                [
                    'u' => $userId,
                    'r' => mb_substr($reason, 0, 255),
                    'd' => $days,
                    's' => $now,
                    'e' => $expires,
                    'a' => $adminId,
                    'c' => $now,
                ]
            );

            Database::execute(
                'UPDATE `group_members` SET `muted` = 1 WHERE `user_id` = :u',
                ['u' => $userId]
            );

            return true;
        });
    }

    /**
     * 解除禁言
     */
    public static function liftMute(int $userId, int $adminId): bool
    {
        return Database::transaction(static function () use ($userId, $adminId): bool {
            $now = date('Y-m-d H:i:s');

            Database::execute(
                'UPDATE `admin_mutes` SET `lifted_at` = :t, `lifted_by` = :b
                  WHERE `user_id` = :u AND `lifted_at` IS NULL',
                ['t' => $now, 'b' => $adminId, 'u' => $userId]
            );

            Database::execute(
                'UPDATE `group_members` SET `muted` = 0 WHERE `user_id` = :u',
                ['u' => $userId]
            );

            return true;
        });
    }

    /**
     * 批量获取封号信息（列表页避免 N+1 查询）
     *
     * @param array<int,int> $userIds
     * @return array<int,array<string,mixed>>
     */
    public static function bansFor(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT b.* FROM `admin_bans` b
               JOIN (SELECT `user_id`, MAX(`id`) AS mid FROM `admin_bans`
                      WHERE `user_id` IN ({$in}) AND `lifted_at` IS NULL GROUP BY `user_id`) t
                 ON t.mid = b.`id`
              WHERE b.`lifted_at` IS NULL",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            if (!self::isExpired($row)) {
                $map[(int) $row['user_id']] = $row;
            }
        }

        return $map;
    }

    /**
     * @param array<int,int> $userIds
     * @return array<int,array<string,mixed>>
     */
    public static function mutesFor(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT m.* FROM `admin_mutes` m
               JOIN (SELECT `user_id`, MAX(`id`) AS mid FROM `admin_mutes`
                      WHERE `user_id` IN ({$in}) AND `lifted_at` IS NULL GROUP BY `user_id`) t
                 ON t.mid = m.`id`
              WHERE m.`lifted_at` IS NULL",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            if (!self::isExpired($row)) {
                $map[(int) $row['user_id']] = $row;
            }
        }

        return $map;
    }

    /* ------------------------------ 说说屏蔽 ------------------------------ */

    public static function hideMoment(int $momentId, string $reason, int $adminId): void
    {
        Database::execute(
            'INSERT INTO `admin_hidden_moments` (`moment_id`, `reason`, `admin_id`, `created_at`)
             VALUES (:m, :r, :a, :c)
             ON DUPLICATE KEY UPDATE `reason` = VALUES(`reason`), `admin_id` = VALUES(`admin_id`), `created_at` = VALUES(`created_at`)',
            [
                'm' => $momentId,
                'r' => mb_substr($reason, 0, 255),
                'a' => $adminId,
                'c' => date('Y-m-d H:i:s'),
            ]
        );
    }

    public static function restoreMoment(int $momentId): void
    {
        Database::execute('DELETE FROM `admin_hidden_moments` WHERE `moment_id` = :m', ['m' => $momentId]);
    }

    /**
     * @param array<int,int> $momentIds
     * @return array<int,array<string,mixed>>
     */
    public static function hiddenMomentsFor(array $momentIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $momentIds))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT * FROM `admin_hidden_moments` WHERE `moment_id` IN ({$in})",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['moment_id']] = $row;
        }

        return $map;
    }

    /* ------------------------------ 消息撤回 ------------------------------ */

    /**
     * 撤回来源：private = chat_messages，group = group_messages
     *
     * @return array{0:string,1:string}
     */
    public static function recallTarget(string $source): array
    {
        return $source === 'group'
            ? ['group', 'group_messages']
            : ['private', 'chat_messages'];
    }

    /**
     * @return array<string,mixed>|null
     */
    public static function recallInfo(int $messageId, string $source = 'private'): ?array
    {
        [$source] = self::recallTarget($source);

        return Database::fetch(
            'SELECT * FROM `admin_recalled_messages` WHERE `source` = :s AND `message_id` = :m LIMIT 1',
            ['s' => $source, 'm' => $messageId]
        );
    }

    /**
     * @param array<int,int> $messageIds
     * @return array<int,array<string,mixed>>
     */
    public static function recalledFor(array $messageIds, string $source = 'private'): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $messageIds))));

        if ($ids === []) {
            return [];
        }

        [$source] = self::recallTarget($source);

        $in = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge([$source], $ids);

        $rows = Database::fetchAll(
            "SELECT * FROM `admin_recalled_messages` WHERE `source` = ? AND `message_id` IN ({$in})",
            $params
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['message_id']] = $row;
        }

        return $map;
    }

    /**
     * 标记撤回：原文留档 + 内容替换为占位文案（Go 客户端即时可见）
     */
    public static function recallMessage(int $messageId, int $adminId, string $source = 'private'): bool
    {
        [$source, $table] = self::recallTarget($source);

        return Database::transaction(static function () use ($messageId, $adminId, $source, $table): bool {
            $message = Database::fetch(
                "SELECT `id`, `content` FROM `{$table}` WHERE `id` = :id LIMIT 1",
                ['id' => $messageId]
            );

            if ($message === null) {
                return false;
            }

            $existing = self::recallInfo($messageId, $source);

            if ($existing === null) {
                Database::execute(
                    'INSERT INTO `admin_recalled_messages` (`source`, `message_id`, `original_content`, `admin_id`, `created_at`)
                     VALUES (:s, :m, :o, :a, :c)',
                    [
                        's' => $source,
                        'm' => $messageId,
                        'o' => (string) $message['content'],
                        'a' => $adminId,
                        'c' => date('Y-m-d H:i:s'),
                    ]
                );
            }

            Database::execute(
                "UPDATE `{$table}` SET `content` = :c WHERE `id` = :id",
                ['c' => self::RECALL_PLACEHOLDER, 'id' => $messageId]
            );

            return true;
        });
    }

    /* ------------------------------ 举报处理 ------------------------------ */

    /**
     * @param array<int,int> $reportIds
     * @return array<int,array<string,mixed>>
     */
    public static function reportHandlesFor(array $reportIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $reportIds))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT * FROM `admin_report_handles` WHERE `report_id` IN ({$in})",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['report_id']] = $row;
        }

        return $map;
    }

    public static function handleReport(int $reportId, string $status, string $note, int $adminId): void
    {
        $now = date('Y-m-d H:i:s');
        $status = $status === 'rejected' ? 'rejected' : 'processed';

        Database::execute(
            'INSERT INTO `admin_report_handles` (`report_id`, `status`, `note`, `admin_id`, `created_at`, `updated_at`)
             VALUES (:r, :s, :n, :a, :c, :u)
             ON DUPLICATE KEY UPDATE `status` = VALUES(`status`), `note` = VALUES(`note`),
                                     `admin_id` = VALUES(`admin_id`), `updated_at` = VALUES(`updated_at`)',
            [
                'r' => $reportId,
                's' => $status,
                'n' => mb_substr($note, 0, 255),
                'a' => $adminId,
                'c' => $now,
                'u' => $now,
            ]
        );
    }
}
