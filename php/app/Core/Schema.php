<?php

/**
 * 数据表结构定义（唯一来源）
 *
 * 业务表字段严格对齐 main.go 中的 GORM 模型（User / FriendRequest / Friendship /
 * ChatMessage / GroupChat / GroupMember / GroupMessage / Report / Moment /
 * MomentLike / MomentComment），索引命名也沿用 GORM 生成的名称，
 * 以保证 Go 服务 gorm.AutoMigrate 与 PHP 建表结果一致、互不冲突。
 *
 * 管理端扩展表统一使用 admin_ 前缀，Go 服务无需感知：
 *  - admin_audit_logs          后台操作审计日志
 *  - admin_bans                封号记录（原因 / 时长 / 到期时间）
 *  - admin_mutes               禁言记录（原因 / 时长 / 到期时间）
 *  - admin_hidden_moments      说说屏蔽状态
 *  - admin_recalled_messages   聊天记录撤回状态（保留原文备查）
 *  - admin_report_handles      举报处理状态与备注
 *  - shouquan                  服务商网站授权（域名 / 授权到期时间，独立于 admin_ 前缀）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Schema
{
    /**
     * 与 main.go 模型对应的业务表（按依赖顺序）
     *
     * @var array<int,string>
     */
    public const BUSINESS_TABLES = [
        'users',
        'friend_requests',
        'friendships',
        'chat_messages',
        'group_chats',
        'group_members',
        'group_messages',
        'reports',
        'moments',
        'moment_likes',
        'moment_comments',
    ];

    /**
     * 管理端扩展表
     *
     * @var array<int,string>
     */
    public const ADMIN_TABLES = [
        'admin_audit_logs',
        'admin_bans',
        'admin_mutes',
        'admin_hidden_moments',
        'admin_recalled_messages',
        'admin_report_handles',
        'shouquan',
    ];

    /**
     * 全部表名
     *
     * @return array<int,string>
     */
    public static function tables(): array
    {
        return array_merge(self::BUSINESS_TABLES, self::ADMIN_TABLES);
    }

    /**
     * 业务表建表语句
     *
     * @return array<string,string> 表名 => SQL
     */
    public static function businessStatements(): array
    {
        $suffix = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        return [
            'users' => 'CREATE TABLE IF NOT EXISTS `users` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT COMMENT \'用户ID\',
  `account` VARCHAR(64) NOT NULL COMMENT \'登录账号\',
  `avatar` VARCHAR(512) NOT NULL DEFAULT \'\' COMMENT \'头像地址\',
  `nickname` VARCHAR(64) NOT NULL DEFAULT \'\' COMMENT \'昵称\',
  `email` VARCHAR(128) NOT NULL DEFAULT \'\' COMMENT \'邮箱\',
  `password_hash` VARCHAR(255) NOT NULL COMMENT \'密码哈希\',
  `banned` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'是否封号\',
  `cancelled` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'是否注销\',
  `notify_push` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'推送通知\',
  `notify_email` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'邮件通知\',
  `device_token` VARCHAR(128) NOT NULL DEFAULT \'\' COMMENT \'APNs 推送令牌\',
  `created_at` DATETIME(3) NULL DEFAULT NULL COMMENT \'创建时间\',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_users_account` (`account`)
)' . $suffix,

            'friend_requests' => 'CREATE TABLE IF NOT EXISTS `friend_requests` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `from_user_id` BIGINT UNSIGNED NOT NULL COMMENT \'发起人\',
  `to_user_id` BIGINT UNSIGNED NOT NULL COMMENT \'接收人\',
  `status` VARCHAR(20) NOT NULL DEFAULT \'pending\' COMMENT \'pending / accepted\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_friend_requests_from_user_id` (`from_user_id`),
  KEY `idx_friend_requests_to_user_id` (`to_user_id`)
)' . $suffix,

            'friendships' => 'CREATE TABLE IF NOT EXISTS `friendships` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `friend_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_friend` (`user_id`, `friend_id`)
)' . $suffix,

            'chat_messages' => 'CREATE TABLE IF NOT EXISTS `chat_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `sender_id` BIGINT UNSIGNED NOT NULL COMMENT \'发送者\',
  `receiver_id` BIGINT UNSIGNED NOT NULL COMMENT \'接收者\',
  `content` TEXT NOT NULL COMMENT \'消息内容\',
  `type` VARCHAR(20) NOT NULL DEFAULT \'text\' COMMENT \'text / group_card\',
  `group_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT \'关联群ID（分享群名片时）\',
  `read` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'是否已读\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pair` (`sender_id`, `receiver_id`),
  KEY `idx_chat_messages_group_id` (`group_id`)
)' . $suffix,

            'group_chats' => 'CREATE TABLE IF NOT EXISTS `group_chats` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(128) NOT NULL COMMENT \'群名称\',
  `owner_id` BIGINT UNSIGNED NOT NULL COMMENT \'群主\',
  `announcement` TEXT NULL COMMENT \'群公告\',
  `avatar` VARCHAR(512) NOT NULL DEFAULT \'\' COMMENT \'群头像\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_chats_owner_id` (`owner_id`)
)' . $suffix,

            'group_members' => 'CREATE TABLE IF NOT EXISTS `group_members` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `muted` TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'群内禁言\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_user` (`group_id`, `user_id`)
)' . $suffix,

            'group_messages' => 'CREATE TABLE IF NOT EXISTS `group_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `group_id` BIGINT UNSIGNED NOT NULL,
  `sender_id` BIGINT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_messages_group_id` (`group_id`),
  KEY `idx_group_messages_sender_id` (`sender_id`)
)' . $suffix,

            'reports' => 'CREATE TABLE IF NOT EXISTS `reports` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reporter_id` BIGINT UNSIGNED NOT NULL COMMENT \'举报人\',
  `target_type` VARCHAR(20) NOT NULL COMMENT \'user / group\',
  `target_id` BIGINT UNSIGNED NOT NULL COMMENT \'被举报对象ID\',
  `reason` TEXT NULL COMMENT \'举报理由\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reports_reporter_id` (`reporter_id`),
  KEY `idx_reports_target_id` (`target_id`)
)' . $suffix,

            'moments' => 'CREATE TABLE IF NOT EXISTS `moments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL COMMENT \'说说内容\',
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moments_user_id` (`user_id`)
)' . $suffix,

            'moment_likes' => 'CREATE TABLE IF NOT EXISTS `moment_likes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moment_user` (`moment_id`, `user_id`)
)' . $suffix,

            'moment_comments' => 'CREATE TABLE IF NOT EXISTS `moment_comments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moment_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` DATETIME(3) NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moment_comments_moment_id` (`moment_id`),
  KEY `idx_moment_comments_user_id` (`user_id`)
)' . $suffix,
        ];
    }

    /**
     * 管理端扩展表建表语句
     *
     * @return array<string,string>
     */
    public static function adminStatements(): array
    {
        $suffix = ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        return [
            'admin_audit_logs' => 'CREATE TABLE IF NOT EXISTS `admin_audit_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id` BIGINT UNSIGNED NOT NULL COMMENT \'操作管理员ID\',
  `admin_account` VARCHAR(64) NOT NULL DEFAULT \'\' COMMENT \'操作管理员账号\',
  `action` VARCHAR(64) NOT NULL COMMENT \'动作标识\',
  `action_text` VARCHAR(128) NOT NULL DEFAULT \'\' COMMENT \'动作描述\',
  `target_type` VARCHAR(32) NOT NULL DEFAULT \'\' COMMENT \'目标类型\',
  `target_id` BIGINT UNSIGNED NOT NULL DEFAULT 0 COMMENT \'目标ID\',
  `detail` TEXT NULL COMMENT \'明细（JSON）\',
  `ip` VARCHAR(64) NOT NULL DEFAULT \'\' COMMENT \'来源IP\',
  `user_agent` VARCHAR(255) NOT NULL DEFAULT \'\' COMMENT \'UA\',
  `created_at` DATETIME NOT NULL COMMENT \'操作时间\',
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_target` (`target_type`, `target_id`),
  KEY `idx_audit_time` (`created_at`)
)' . $suffix,

            'admin_bans' => 'CREATE TABLE IF NOT EXISTS `admin_bans` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
  `duration_days` INT NOT NULL DEFAULT 0 COMMENT \'0 表示永久\',
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL COMMENT \'NULL 表示永久\',
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `lifted_at` DATETIME NULL DEFAULT NULL,
  `lifted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bans_user` (`user_id`, `lifted_at`),
  KEY `idx_bans_expires` (`expires_at`)
)' . $suffix,

            'admin_mutes' => 'CREATE TABLE IF NOT EXISTS `admin_mutes` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
  `duration_days` INT NOT NULL DEFAULT 0 COMMENT \'0 表示永久\',
  `started_at` DATETIME NOT NULL,
  `expires_at` DATETIME NULL DEFAULT NULL COMMENT \'NULL 表示永久\',
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `lifted_at` DATETIME NULL DEFAULT NULL,
  `lifted_by` BIGINT UNSIGNED NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mutes_user` (`user_id`, `lifted_at`),
  KEY `idx_mutes_expires` (`expires_at`)
)' . $suffix,

            'admin_hidden_moments' => 'CREATE TABLE IF NOT EXISTS `admin_hidden_moments` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `moment_id` BIGINT UNSIGNED NOT NULL,
  `reason` VARCHAR(255) NOT NULL DEFAULT \'\',
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_hidden_moment` (`moment_id`)
)' . $suffix,

            'admin_recalled_messages' => 'CREATE TABLE IF NOT EXISTS `admin_recalled_messages` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `source` VARCHAR(16) NOT NULL DEFAULT \'private\' COMMENT \'private=私聊 chat_messages / group=群聊 group_messages\',
  `message_id` BIGINT UNSIGNED NOT NULL,
  `original_content` TEXT NULL COMMENT \'撤回前的原始内容（备查）\',
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_recalled_message` (`source`, `message_id`)
)' . $suffix,

            'admin_report_handles' => 'CREATE TABLE IF NOT EXISTS `admin_report_handles` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `report_id` BIGINT UNSIGNED NOT NULL,
  `status` VARCHAR(20) NOT NULL DEFAULT \'processed\' COMMENT \'processed / rejected\',
  `note` VARCHAR(255) NOT NULL DEFAULT \'\' COMMENT \'处理备注\',
  `admin_id` BIGINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_handle_report` (`report_id`),
  KEY `idx_handle_status` (`status`)
)' . $suffix,

            'shouquan' => 'CREATE TABLE IF NOT EXISTS `shouquan` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `website` VARCHAR(255) NOT NULL COMMENT \'授权网址（域名）\',
  `authorized_at` DATETIME NOT NULL COMMENT \'授权到期时间\',
  `created_at` DATETIME NOT NULL COMMENT \'首次登记时间\',
  `updated_at` DATETIME NULL DEFAULT NULL COMMENT \'最近一次延长授权时间\',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_shouquan_website` (`website`)
)' . $suffix,
        ];
    }

    /**
     * 全部建表语句
     *
     * @return array<string,string>
     */
    public static function statements(): array
    {
        return array_merge(self::businessStatements(), self::adminStatements());
    }

    /**
     * 删除语句（强制重装时使用，按依赖反序）
     *
     * @return array<int,string>
     */
    public static function dropStatements(): array
    {
        $tables = array_merge(array_reverse(self::BUSINESS_TABLES), array_reverse(self::ADMIN_TABLES));

        return array_map(
            static fn (string $table): string => "DROP TABLE IF EXISTS `{$table}`",
            $tables
        );
    }

    /**
     * 业务表字段说明（安装/文档展示用）
     *
     * @return array<string,array<int,string>>
     */
    public static function describe(): array
    {
        return [
            'users'            => ['id', 'account', 'avatar', 'nickname', 'email', 'password_hash', 'banned', 'cancelled', 'notify_push', 'notify_email', 'device_token', 'created_at'],
            'friend_requests'  => ['id', 'from_user_id', 'to_user_id', 'status', 'created_at'],
            'friendships'      => ['id', 'user_id', 'friend_id', 'created_at'],
            'chat_messages'    => ['id', 'sender_id', 'receiver_id', 'content', 'type', 'group_id', 'read', 'created_at'],
            'group_chats'      => ['id', 'name', 'owner_id', 'announcement', 'avatar', 'created_at'],
            'group_members'    => ['id', 'group_id', 'user_id', 'muted', 'created_at'],
            'group_messages'   => ['id', 'group_id', 'sender_id', 'content', 'created_at'],
            'reports'          => ['id', 'reporter_id', 'target_type', 'target_id', 'reason', 'created_at'],
            'moments'          => ['id', 'user_id', 'content', 'created_at'],
            'moment_likes'     => ['id', 'moment_id', 'user_id', 'created_at'],
            'moment_comments'  => ['id', 'moment_id', 'user_id', 'content', 'created_at'],
            'shouquan'         => ['id', 'website', 'authorized_at', 'created_at', 'updated_at'],
        ];
    }
}