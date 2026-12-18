<?php

/**
 * 新消息通知分发：APNs 系统推送 + 可选邮件提醒
 *
 * 由 Go 服务（main.go）在消息入库后调用 api/notify/push.php 触发。
 * 规则：
 *  - 接收方有 device_token 时，始终投递 APNs 系统通知（App 前后台都能收到）
 *  - 接收方开启「消息推送」且填写了邮箱时，再补发一封邮件
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Support;

use App\Core\Database;
use Throwable;

final class Notifier
{
    /**
     * 通知某个用户有新消息
     *
     * @param array{kind:string,from_name:string,content:string,group_name?:string,from_id?:int,group_id?:int} $ctx
     * @return array{push:string,mail:string}
     */
    public static function message(int $toUserId, array $ctx): array
    {
        $result = ['push' => 'skip', 'mail' => 'skip'];

        if ($toUserId <= 0) {
            return $result;
        }

        try {
            $user = Database::fetch(
                'SELECT `id`, `nickname`, `email`, `notify_push`, `notify_email`, `device_token` FROM `users` WHERE `id` = :id LIMIT 1',
                ['id' => $toUserId]
            );
        } catch (Throwable $e) {
            // 老库可能还没有 device_token 列（Go 服务下次启动 AutoMigrate 会自动补齐）
            $user = Database::fetch(
                'SELECT `id`, `nickname`, `email`, `notify_push`, `notify_email` FROM `users` WHERE `id` = :id LIMIT 1',
                ['id' => $toUserId]
            );
        }

        if ($user === null) {
            $result['push'] = 'user_not_found';

            return $result;
        }

        $kind = (string) ($ctx['kind'] ?? 'chat');
        $fromName = trim((string) ($ctx['from_name'] ?? '')) ?: '新消息';
        $content = trim((string) ($ctx['content'] ?? ''));
        $content = $content === '' ? '你有一条新消息' : mb_substr($content, 0, 120);

        if ($kind === 'group_chat') {
            $groupName = trim((string) ($ctx['group_name'] ?? '')) ?: '群聊';
            $title = $groupName;
            $body = $fromName . '：' . $content;
        } elseif ($kind === 'group_card') {
            $groupName = trim((string) ($ctx['group_name'] ?? '')) ?: '群聊';
            $title = '群聊邀请';
            $body = $fromName . ' 邀请你加入「' . $groupName . '」';
        } else {
            $title = $fromName;
            $body = $content;
        }

        $deviceToken = trim((string) ($user['device_token'] ?? ''));

        if ($deviceToken !== '') {
            $extra = [
                'kind'      => $kind,
                'from_id'   => (int) ($ctx['from_id'] ?? 0),
                'group_id'  => (int) ($ctx['group_id'] ?? 0),
                'from_name' => $fromName,
            ];

            $badge = self::unreadCount($toUserId);
            $sent = Apns::send($deviceToken, $title, $body, $extra, $badge);
            $result['push'] = $sent['ok'] ? 'ok' : ('fail: ' . $sent['reason']);
        }

        $email = trim((string) ($user['email'] ?? ''));
        // 「消息推送开关」打开时才叠加邮件提醒（notify_push / notify_email 任一开启均视为开启）
        $mailOn = (int) ($user['notify_push'] ?? 0) === 1 || (int) ($user['notify_email'] ?? 0) === 1;

        if ($mailOn && $email !== '') {
            $mailSubject = $kind === 'group_card'
                ? '【幻隐即时通讯】' . $fromName . ' 邀请你加入群聊'
                : '【幻隐即时通讯】' . $title . ' 发来一条新消息';

            $mailBody = implode("\n", [
                '你好，' . (trim((string) ($user['nickname'] ?? '')) ?: '用户') . '：',
                '',
                '你在「幻隐即时通讯」收到一条新消息。',
                '',
                '发送人：' . $fromName,
                $kind !== 'chat' ? '群聊：' . $title : '',
                '内容：' . $content,
                '',
                '时间：' . date('Y-m-d H:i:s'),
                '',
                '请打开 App 查看并回复。',
            ]);

            $mailBody = preg_replace("/\n{3,}/", "\n\n", $mailBody) ?? $mailBody;

            $mail = Mailer::send($email, $mailSubject, $mailBody);
            $result['mail'] = $mail['ok'] ? 'ok' : ('fail: ' . $mail['reason']);
        }

        return $result;
    }

    /**
     * 接收方未读私聊数（用作角标）
     */
    private static function unreadCount(int $userId): int
    {
        try {
            return (int) Database::value(
                'SELECT COUNT(*) FROM `chat_messages` WHERE `receiver_id` = :id AND `read` = 0',
                ['id' => $userId]
            );
        } catch (Throwable $e) {
            return 0;
        }
    }
}