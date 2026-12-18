-- 幻隐即时通讯 · 强制重装前的数据备份
-- 生成时间：2026-12-17 07:01:28
-- 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `admin_audit_logs`;
CREATE TABLE `admin_audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned NOT NULL COMMENT '操作管理员ID',
  `admin_account` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '操作管理员账号',
  `action` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '动作标识',
  `action_text` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '动作描述',
  `target_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '目标类型',
  `target_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '目标ID',
  `detail` text COLLATE utf8mb4_unicode_ci COMMENT '明细（JSON）',
  `ip` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '来源IP',
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT 'UA',
  `created_at` datetime NOT NULL COMMENT '操作时间',
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`),
  KEY `idx_audit_action` (`action`),
  KEY `idx_audit_target` (`target_type`,`target_id`),
  KEY `idx_audit_time` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `admin_audit_logs` (`id`, `admin_id`, `admin_account`, `action`, `action_text`, `target_type`, `target_id`, `detail`, `ip`, `user_agent`, `created_at`) VALUES ('1', '1', 'admin', 'login', '管理员登录', 'admin', '1', '{\"account\":\"admin\"}', '127.0.0.1', 'curl/8.7.1', '2026-12-17 06:59:57');

DROP TABLE IF EXISTS `admin_bans`;
CREATE TABLE `admin_bans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `duration_days` int NOT NULL DEFAULT '0' COMMENT '0 表示永久',
  `started_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL COMMENT 'NULL 表示永久',
  `admin_id` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `lifted_at` datetime DEFAULT NULL,
  `lifted_by` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bans_user` (`user_id`,`lifted_at`),
  KEY `idx_bans_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `admin_hidden_moments`;
CREATE TABLE `admin_hidden_moments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `moment_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `admin_id` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_hidden_moment` (`moment_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `admin_mutes`;
CREATE TABLE `admin_mutes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '',
  `duration_days` int NOT NULL DEFAULT '0' COMMENT '0 表示永久',
  `started_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL COMMENT 'NULL 表示永久',
  `admin_id` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `lifted_at` datetime DEFAULT NULL,
  `lifted_by` bigint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_mutes_user` (`user_id`,`lifted_at`),
  KEY `idx_mutes_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `admin_recalled_messages`;
CREATE TABLE `admin_recalled_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'private' COMMENT 'private=私聊 chat_messages / group=群聊 group_messages',
  `message_id` bigint unsigned NOT NULL,
  `original_content` text COLLATE utf8mb4_unicode_ci COMMENT '撤回前的原始内容（备查）',
  `admin_id` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_recalled_message` (`source`,`message_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `admin_report_handles`;
CREATE TABLE `admin_report_handles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `report_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'processed' COMMENT 'processed / rejected',
  `note` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '处理备注',
  `admin_id` bigint unsigned NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_handle_report` (`report_id`),
  KEY `idx_handle_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `chat_messages`;
CREATE TABLE `chat_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint unsigned NOT NULL COMMENT '发送者',
  `receiver_id` bigint unsigned NOT NULL COMMENT '接收者',
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '消息内容',
  `type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text' COMMENT 'text / group_card',
  `group_id` bigint unsigned NOT NULL DEFAULT '0' COMMENT '关联群ID（分享群名片时）',
  `read` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否已读',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pair` (`sender_id`,`receiver_id`),
  KEY `idx_chat_messages_group_id` (`group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `friend_requests`;
CREATE TABLE `friend_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `from_user_id` bigint unsigned NOT NULL COMMENT '发起人',
  `to_user_id` bigint unsigned NOT NULL COMMENT '接收人',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending / accepted',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_friend_requests_from_user_id` (`from_user_id`),
  KEY `idx_friend_requests_to_user_id` (`to_user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `friendships`;
CREATE TABLE `friendships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `friend_id` bigint unsigned NOT NULL,
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_friend` (`user_id`,`friend_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `group_chats`;
CREATE TABLE `group_chats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '群名称',
  `owner_id` bigint unsigned NOT NULL COMMENT '群主',
  `announcement` text COLLATE utf8mb4_unicode_ci COMMENT '群公告',
  `avatar` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '群头像',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_chats_owner_id` (`owner_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `group_members`;
CREATE TABLE `group_members` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `muted` tinyint(1) NOT NULL DEFAULT '0' COMMENT '群内禁言',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_user` (`group_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `group_messages`;
CREATE TABLE `group_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `group_id` bigint unsigned NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_group_messages_group_id` (`group_id`),
  KEY `idx_group_messages_sender_id` (`sender_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `moment_comments`;
CREATE TABLE `moment_comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `moment_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moment_comments_moment_id` (`moment_id`),
  KEY `idx_moment_comments_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `moment_likes`;
CREATE TABLE `moment_likes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `moment_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moment_user` (`moment_id`,`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `moments`;
CREATE TABLE `moments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '说说内容',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_moments_user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `reports`;
CREATE TABLE `reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reporter_id` bigint unsigned NOT NULL COMMENT '举报人',
  `target_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'user / group',
  `target_id` bigint unsigned NOT NULL COMMENT '被举报对象ID',
  `reason` text COLLATE utf8mb4_unicode_ci COMMENT '举报理由',
  `created_at` datetime(3) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_reports_reporter_id` (`reporter_id`),
  KEY `idx_reports_target_id` (`target_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT COMMENT '用户ID',
  `account` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '登录账号',
  `avatar` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '头像地址',
  `nickname` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '昵称',
  `email` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '' COMMENT '邮箱',
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '密码哈希',
  `banned` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否封号',
  `cancelled` tinyint(1) NOT NULL DEFAULT '0' COMMENT '是否注销',
  `notify_push` tinyint(1) NOT NULL DEFAULT '0' COMMENT '推送通知',
  `notify_email` tinyint(1) NOT NULL DEFAULT '0' COMMENT '邮件通知',
  `created_at` datetime(3) DEFAULT NULL COMMENT '创建时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_users_account` (`account`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `users` (`id`, `account`, `avatar`, `nickname`, `email`, `password_hash`, `banned`, `cancelled`, `notify_push`, `notify_email`, `created_at`) VALUES ('1', 'admin', '', '超级管理员', 'admin@ayjrw.cn', '$2y$12$mLxh7K2OVm7SaH09ChRPi.FWIplLx.r5F5M45vbewzM0yl1/xkNRq', '0', '0', '1', '0', '2026-12-17 06:58:36.000');

SET FOREIGN_KEY_CHECKS = 1;
