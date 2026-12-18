<?php

/**
 * 数据概览
 *
 * 展示：用户总数、封号/禁言人数、聊天消息数、说说帖子数、待处理举报数，
 * 以及近 7 天趋势、最近注册用户、最新举报。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Support\Resolver;

final class DashboardController extends Controller
{
    public function index(): void
    {
        $stats = [
            'users'          => (int) Database::value('SELECT COUNT(*) FROM `users`'),
            'banned'         => (int) Database::value('SELECT COUNT(*) FROM `users` WHERE `banned` = 1'),
            'muted'          => (int) Database::value(
                'SELECT COUNT(DISTINCT `user_id`) FROM `admin_mutes`
                  WHERE `lifted_at` IS NULL AND (`expires_at` IS NULL OR `expires_at` > NOW())'
            ),
            'cancelled'      => (int) Database::value('SELECT COUNT(*) FROM `users` WHERE `cancelled` = 1'),
            'messages'       => (int) Database::value('SELECT COUNT(*) FROM `chat_messages`'),
            'group_messages' => (int) Database::value('SELECT COUNT(*) FROM `group_messages`'),
            'moments'        => (int) Database::value('SELECT COUNT(*) FROM `moments`'),
            'comments'       => (int) Database::value('SELECT COUNT(*) FROM `moment_comments`'),
            'groups'         => (int) Database::value('SELECT COUNT(*) FROM `group_chats`'),
            'reports'        => (int) Database::value('SELECT COUNT(*) FROM `reports`'),
            'pending'        => (int) Database::value(
                'SELECT COUNT(*) FROM `reports` r
                   LEFT JOIN `admin_report_handles` h ON h.`report_id` = r.`id`
                  WHERE h.`id` IS NULL'
            ),
            'recalled'       => (int) Database::value('SELECT COUNT(*) FROM `admin_recalled_messages`'),
            'hidden_moments' => (int) Database::value('SELECT COUNT(*) FROM `admin_hidden_moments`'),
        ];

        $recentUsers = Database::fetchAll(
            'SELECT `id`, `account`, `nickname`, `avatar`, `email`, `banned`, `created_at`
               FROM `users` ORDER BY `id` DESC LIMIT 6'
        );

        $recentReports = Resolver::reports(Database::fetchAll(
            'SELECT r.*, h.`status` AS handle_status
               FROM `reports` r
               LEFT JOIN `admin_report_handles` h ON h.`report_id` = r.`id`
              ORDER BY r.`id` DESC LIMIT 6'
        ));

        $this->view('dashboard/index', [
            'pageTitle'     => '数据概览',
            'pageSubtitle'  => '幻隐即时通讯运行概况，数据实时读取业务库',
            'stats'         => $stats,
            'recentUsers'   => $recentUsers,
            'recentReports' => $recentReports,
            'trend'         => $this->trend(),
            'activeUsers'   => $this->activeUsers(),
        ]);
    }

    /**
     * 近 7 天新增用户 / 私聊消息 / 说说
     *
     * @return array{labels:array<int,string>,users:array<int,int>,messages:array<int,int>,moments:array<int,int>,max:int}
     */
    private function trend(): array
    {
        $labels = [];
        $users = [];
        $messages = [];
        $moments = [];
        $days = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} day"));
            $days[$day] = true;
            $labels[] = date('m-d', strtotime($day));
            $users[$day] = 0;
            $messages[$day] = 0;
            $moments[$day] = 0;
        }

        $keys = array_keys($days);
        $from = (string) reset($keys) . ' 00:00:00';

        $fill = static function (string $table, array $bucket) use ($from): array {
            $rows = Database::fetchAll(
                "SELECT DATE(`created_at`) AS d, COUNT(*) AS c FROM `{$table}`
                  WHERE `created_at` >= :from GROUP BY DATE(`created_at`)",
                ['from' => $from]
            );

            foreach ($rows as $row) {
                $key = (string) $row['d'];

                if (isset($bucket[$key])) {
                    $bucket[$key] = (int) $row['c'];
                }
            }

            return $bucket;
        };

        $users = $fill('users', $users);
        $messages = $fill('chat_messages', $messages);
        $moments = $fill('moments', $moments);

        $max = 1;

        foreach ([$users, $messages, $moments] as $series) {
            foreach ($series as $value) {
                $max = max($max, (int) $value);
            }
        }

        return [
            'labels'   => $labels,
            'users'    => array_values($users),
            'messages' => array_values($messages),
            'moments'  => array_values($moments),
            'max'      => $max,
        ];
    }

    /**
     * 活跃用户（按发出消息量）
     *
     * @return array<int,array<string,mixed>>
     */
    private function activeUsers(): array
    {
        return Database::fetchAll(
            'SELECT u.`id`, u.`account`, u.`nickname`, COUNT(m.`id`) AS msg_count
               FROM `chat_messages` m
               JOIN `users` u ON u.`id` = m.`sender_id`
              GROUP BY u.`id`, u.`account`, u.`nickname`
              ORDER BY msg_count DESC, u.`id` ASC
              LIMIT 5'
        );
    }
}
