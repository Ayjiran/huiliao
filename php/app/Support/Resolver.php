<?php

/**
 * 关联信息解析：把 id 转成可读的账号 / 昵称 / 群名，避免视图里逐条查询。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;

final class Resolver
{
    /**
     * @param array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    public static function users(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT `id`, `account`, `nickname`, `avatar`, `banned` FROM `users` WHERE `id` IN ({$in})",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row;
        }

        return $map;
    }

    /**
     * @param array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    public static function groups(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if ($ids === []) {
            return [];
        }

        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT `id`, `name`, `owner_id` FROM `group_chats` WHERE `id` IN ({$in})",
            $ids
        );

        $map = [];

        foreach ($rows as $row) {
            $map[(int) $row['id']] = $row;
        }

        return $map;
    }

    /**
     * 为举报记录追加被举报对象文案
     *
     * @param array<int,array<string,mixed>> $reports
     * @return array<int,array<string,mixed>>
     */
    public static function reports(array $reports): array
    {
        $userIds = [];
        $groupIds = [];

        foreach ($reports as $report) {
            if ((string) $report['target_type'] === 'group') {
                $groupIds[] = (int) $report['target_id'];
            } else {
                $userIds[] = (int) $report['target_id'];
            }
        }

        $users = self::users($userIds);
        $groups = self::groups($groupIds);

        foreach ($reports as &$report) {
            $targetId = (int) $report['target_id'];

            if ((string) $report['target_type'] === 'group') {
                $group = $groups[$targetId] ?? null;
                $report['target_label'] = $group === null
                    ? '群组 #' . $targetId . '（已删除）'
                    : '群组「' . (string) $group['name'] . '」';
                $report['target_account'] = '';
                $report['target_exists'] = $group !== null;
            } else {
                $user = $users[$targetId] ?? null;
                $report['target_label'] = $user === null
                    ? '用户 #' . $targetId . '（已注销/删除）'
                    : (string) ($user['nickname'] !== '' ? $user['nickname'] : $user['account'])
                        . '（' . (string) $user['account'] . '）';
                $report['target_account'] = $user === null ? '' : (string) $user['account'];
                $report['target_exists'] = $user !== null;
            }
        }
        unset($report);

        return $reports;
    }

    /**
     * 批量取用户（发件人 / 收件人）用于消息列表
     *
     * @param array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    public static function messageUsers(array $ids): array
    {
        return self::users($ids);
    }
}
