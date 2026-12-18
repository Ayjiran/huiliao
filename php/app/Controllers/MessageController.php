<?php

/**
 * 聊天记录管理
 *
 * 支持私聊（chat_messages）与群聊（group_messages）两类记录：
 * 按发送者 / 接收者 / 会话类型 / 关键词 / 时间范围检索，支持删除与标记撤回。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Moderation;
use App\Core\Paginator;
use App\Core\Request;

final class MessageController extends Controller
{
    public function index(): void
    {
        $scope = Request::str('scope', 'private', 16);
        $scope = $scope === 'group' ? 'group' : 'private';

        $senderKw = Request::str('sender', '', 64);
        $receiverKw = Request::str('receiver', '', 64);
        $type = Request::str('type', '', 20);
        $keyword = Request::str('kw', '', 100);
        $groupKeyword = Request::str('group_kw', '', 64);
        $dateFrom = $this->normalizeDate(Request::str('date_from', '', 10));
        $dateTo = $this->normalizeDate(Request::str('date_to', '', 10));

        $where = [];
        $params = [];

        if ($senderKw !== '') {
            $where[] = '(`su`.`account` LIKE :sender_kw OR `su`.`nickname` LIKE :sender_kw OR CAST(`m`.`sender_id` AS CHAR) = :sender_id)';
            $params['sender_kw'] = '%' . $senderKw . '%';
            $params['sender_id'] = $senderKw;
        }

        if ($keyword !== '') {
            $where[] = '`m`.`content` LIKE :kw';
            $params['kw'] = '%' . $keyword . '%';
        }

        if ($dateFrom !== '') {
            $where[] = '`m`.`created_at` >= :date_from';
            $params['date_from'] = $dateFrom . ' 00:00:00';
        }

        if ($dateTo !== '') {
            $where[] = '`m`.`created_at` <= :date_to';
            $params['date_to'] = $dateTo . ' 23:59:59';
        }

        if ($scope === 'private') {
            if ($receiverKw !== '') {
                $where[] = '(`ru`.`account` LIKE :receiver_kw OR `ru`.`nickname` LIKE :receiver_kw OR CAST(`m`.`receiver_id` AS CHAR) = :receiver_id)';
                $params['receiver_kw'] = '%' . $receiverKw . '%';
                $params['receiver_id'] = $receiverKw;
            }

            if ($type === 'text' || $type === 'group_card') {
                $where[] = '`m`.`type` = :type';
                $params['type'] = $type;
            }

            $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

            $total = (int) Database::value(
                'SELECT COUNT(*) FROM `chat_messages` m
                   LEFT JOIN `users` su ON su.`id` = m.`sender_id`
                   LEFT JOIN `users` ru ON ru.`id` = m.`receiver_id`' . $sqlWhere,
                $params
            );

            $paginator = Paginator::fromRequest($total, 'page', 30);

            $messages = Database::fetchAll(
                'SELECT m.`id`, m.`sender_id`, m.`receiver_id`, m.`content`, m.`type`, m.`group_id`,
                        m.`read`, m.`created_at`,
                        su.`account` AS sender_account, su.`nickname` AS sender_nickname,
                        ru.`account` AS receiver_account, ru.`nickname` AS receiver_nickname
                   FROM `chat_messages` m
                   LEFT JOIN `users` su ON su.`id` = m.`sender_id`
                   LEFT JOIN `users` ru ON ru.`id` = m.`receiver_id`'
                . $sqlWhere
                . ' ORDER BY m.`id` DESC LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
                $params
            );
        } else {
            $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

            $groupWhere = $sqlWhere;
            $groupParams = $params;

            if ($groupKeyword !== '') {
                $groupWhere .= ($groupWhere === '' ? ' WHERE ' : ' AND ') . '(`g`.`name` LIKE :group_kw OR CAST(`m`.`group_id` AS CHAR) = :group_id)';
                $groupParams['group_kw'] = '%' . $groupKeyword . '%';
                $groupParams['group_id'] = $groupKeyword;
            }

            $total = (int) Database::value(
                'SELECT COUNT(*) FROM `group_messages` m
                   LEFT JOIN `users` su ON su.`id` = m.`sender_id`
                   LEFT JOIN `group_chats` g ON g.`id` = m.`group_id`' . $groupWhere,
                $groupParams
            );

            $paginator = Paginator::fromRequest($total, 'page', 30);

            $messages = Database::fetchAll(
                'SELECT m.`id`, m.`group_id`, m.`sender_id`, m.`content`, m.`created_at`,
                        su.`account` AS sender_account, su.`nickname` AS sender_nickname,
                        g.`name` AS group_name
                   FROM `group_messages` m
                   LEFT JOIN `users` su ON su.`id` = m.`sender_id`
                   LEFT JOIN `group_chats` g ON g.`id` = m.`group_id`'
                . $groupWhere
                . ' ORDER BY m.`id` DESC LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
                $groupParams
            );
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $messages);

        $this->view('messages/index', [
            'pageTitle'    => '聊天记录管理',
            'pageSubtitle' => '私聊与群聊消息检索、删除、标记撤回',
            'scope'        => $scope,
            'messages'     => $messages,
            'recalled'     => Moderation::recalledFor($ids, $scope),
            'paginator'    => $paginator,
            'senderKw'     => $senderKw,
            'receiverKw'   => $receiverKw,
            'groupKeyword' => $groupKeyword,
            'type'         => $type,
            'keyword'      => $keyword,
            'dateFrom'     => $dateFrom,
            'dateTo'       => $dateTo,
            'filters'      => [
                'scope'     => $scope,
                'sender'    => $senderKw,
                'receiver'  => $receiverKw,
                'group_kw'  => $groupKeyword,
                'type'      => $type,
                'kw'        => $keyword,
                'date_from' => $dateFrom,
                'date_to'   => $dateTo,
            ],
        ]);
    }

    /**
     * 标记撤回：保留原文备查，并将消息内容替换为撤回占位文案
     */
    public function recall(): void
    {
        $this->requirePost();

        $messageId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $scope = Request::str('scope', 'private', 16, true) === 'group' ? 'group' : 'private';

        $ok = Moderation::recallMessage($messageId, Auth::id(), $scope);

        if (!$ok) {
            $this->backToList('messages.index', '消息不存在或已被删除，无法撤回。', 'danger');
        }

        Audit::log(
            'message_recall',
            '标记消息撤回',
            $scope === 'group' ? 'group_message' : 'chat_message',
            $messageId,
            ['scope' => $scope, 'placeholder' => Moderation::RECALL_PLACEHOLDER]
        );

        $this->backToList('messages.index', '消息 #' . $messageId . ' 已标记撤回，客户端将显示「' . Moderation::RECALL_PLACEHOLDER . '」。');
    }

    /**
     * 物理删除消息（不可恢复，操作前页面会二次确认）
     */
    public function delete(): void
    {
        $this->requirePost();

        $messageId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $scope = Request::str('scope', 'private', 16, true) === 'group' ? 'group' : 'private';

        [, $table] = Moderation::recallTarget($scope);

        $message = Database::fetch(
            "SELECT `id`, `content` FROM `{$table}` WHERE `id` = :id LIMIT 1",
            ['id' => $messageId]
        );

        if ($message === null) {
            $this->backToList('messages.index', '消息不存在或已被删除。', 'danger');
        }

        Database::execute("DELETE FROM `{$table}` WHERE `id` = :id", ['id' => $messageId]);

        Audit::log(
            'message_delete',
            '删除消息',
            $scope === 'group' ? 'group_message' : 'chat_message',
            $messageId,
            ['scope' => $scope, 'content' => cut((string) $message['content'], 120)]
        );

        $this->backToList('messages.index', '消息 #' . $messageId . ' 已从数据库删除。');
    }

    private function normalizeDate(string $value): string
    {
        if ($value === '' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return '';
        }

        return $value;
    }
}
