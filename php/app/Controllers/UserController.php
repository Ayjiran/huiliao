<?php

/**
 * 用户管理
 *
 * 功能：搜索筛选、编辑资料、封号 / 解封、禁言 / 解除禁言；id = 1 超级管理员受保护。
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
use PDOException;

final class UserController extends Controller
{
    public function index(): void
    {
        $keyword = Request::str('q', '', 64);
        $status = Request::str('status', 'all', 16);
        $sort = Request::str('sort', 'id_desc', 16);

        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '(`u`.`account` LIKE :kw OR `u`.`nickname` LIKE :kw OR `u`.`email` LIKE :kw)';
            $params['kw'] = '%' . $keyword . '%';
        }

        switch ($status) {
            case 'banned':
                $where[] = '`u`.`banned` = 1';
                break;
            case 'normal':
                $where[] = '`u`.`banned` = 0 AND `u`.`cancelled` = 0';
                break;
            case 'cancelled':
                $where[] = '`u`.`cancelled` = 1';
                break;
            case 'muted':
                $where[] = 'EXISTS (SELECT 1 FROM `admin_mutes` m WHERE m.`user_id` = `u`.`id`
                                     AND m.`lifted_at` IS NULL
                                     AND (m.`expires_at` IS NULL OR m.`expires_at` > NOW()))';
                break;
            default:
                $status = 'all';
                break;
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $orderBy = match ($sort) {
            'id_asc'   => '`u`.`id` ASC',
            'newest'   => '`u`.`created_at` DESC, `u`.`id` DESC',
            'account'  => '`u`.`account` ASC',
            default    => '`u`.`id` DESC',
        };

        if (!in_array($sort, ['id_asc', 'newest', 'account'], true)) {
            $sort = 'id_desc';
        }

        $total = (int) Database::value('SELECT COUNT(*) FROM `users` u' . $sqlWhere, $params);
        $paginator = Paginator::fromRequest($total, 'page', 20);

        $users = Database::fetchAll(
            'SELECT `u`.`id`, `u`.`account`, `u`.`nickname`, `u`.`avatar`, `u`.`email`,
                    `u`.`banned`, `u`.`cancelled`, `u`.`notify_push`, `u`.`notify_email`, `u`.`created_at`
               FROM `users` u' . $sqlWhere . '
              ORDER BY ' . $orderBy . '
              LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $params
        );

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $users);

        $this->view('users/index', [
            'pageTitle'    => '用户管理',
            'pageSubtitle' => '账号检索、资料维护、封号与禁言处置',
            'users'        => $users,
            'paginator'    => $paginator,
            'keyword'      => $keyword,
            'status'       => $status,
            'sort'         => $sort,
            'bans'         => Moderation::bansFor($ids),
            'mutes'        => Moderation::mutesFor($ids),
            'durationOpts' => $this->durationOptions(),
            'filters'      => ['q' => $keyword, 'status' => $status, 'sort' => $sort],
        ]);
    }

    public function edit(): void
    {
        $userId = Request::int('id', 0, 0);
        $user = $this->findUser($userId);

        $stats = [
            'friends'        => (int) Database::value('SELECT COUNT(*) FROM `friendships` WHERE `user_id` = :id', ['id' => $userId]),
            'friends_of'     => (int) Database::value('SELECT COUNT(*) FROM `friendships` WHERE `friend_id` = :id', ['id' => $userId]),
            'sent'           => (int) Database::value('SELECT COUNT(*) FROM `chat_messages` WHERE `sender_id` = :id', ['id' => $userId]),
            'received'       => (int) Database::value('SELECT COUNT(*) FROM `chat_messages` WHERE `receiver_id` = :id', ['id' => $userId]),
            'groups'         => (int) Database::value('SELECT COUNT(*) FROM `group_members` WHERE `user_id` = :id', ['id' => $userId]),
            'owned_groups'   => (int) Database::value('SELECT COUNT(*) FROM `group_chats` WHERE `owner_id` = :id', ['id' => $userId]),
            'moments'        => (int) Database::value('SELECT COUNT(*) FROM `moments` WHERE `user_id` = :id', ['id' => $userId]),
            'reported'       => (int) Database::value(
                "SELECT COUNT(*) FROM `reports` WHERE `target_type` = 'user' AND `target_id` = :id",
                ['id' => $userId]
            ),
            'reports_made'   => (int) Database::value('SELECT COUNT(*) FROM `reports` WHERE `reporter_id` = :id', ['id' => $userId]),
        ];

        $recentMoments = Database::fetchAll(
            'SELECT `id`, `content`, `created_at` FROM `moments` WHERE `user_id` = :id ORDER BY `id` DESC LIMIT 5',
            ['id' => $userId]
        );

        $this->view('users/edit', [
            'pageTitle'     => '编辑用户资料',
            'pageSubtitle'  => '账号 #' . $userId,
            'user'          => $user,
            'stats'         => $stats,
            'recentMoments' => $recentMoments,
            'ban'           => Moderation::currentBan($userId),
            'mute'          => Moderation::currentMute($userId),
            'banHistory'    => Moderation::bansFor([$userId])[$userId] ?? [],
            'muteHistory'   => Moderation::mutesFor([$userId])[$userId] ?? [],
            'durationOpts'  => $this->durationOptions(),
            'isSuperAdmin'  => $userId === Auth::superAdminId(),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();

        $userId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $user = $this->findUser($userId);

        $account = Request::str('account', '', 64, true);
        $nickname = Request::str('nickname', '', 64, true);
        $email = Request::str('email', '', 128, true);

        if ($account === '') {
            $this->redirect(route_url('users.edit', ['id' => $userId]), '账号不能为空。', 'danger');
        }

        if (!preg_match('/^[\w\.@\-]{2,64}$/u', $account)) {
            $this->redirect(
                route_url('users.edit', ['id' => $userId]),
                '账号仅支持 2-64 位字母、数字、下划线、点、@ 或短横线。',
                'danger'
            );
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->redirect(route_url('users.edit', ['id' => $userId]), '邮箱格式不正确。', 'danger');
        }

        try {
            Database::execute(
                'UPDATE `users` SET `account` = :a, `nickname` = :n, `email` = :e WHERE `id` = :id',
                ['a' => $account, 'n' => $nickname, 'e' => $email, 'id' => $userId]
            );
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $this->redirect(route_url('users.edit', ['id' => $userId]), '账号「' . $account . '」已被其他用户占用，请更换。', 'danger');
            }

            throw $e;
        }

        Audit::log(
            'user_update',
            '编辑用户资料',
            'user',
            $userId,
            'account: ' . $user['account'] . ' → ' . $account . '；nickname: ' . (string) $user['nickname'] . ' → ' . $nickname
        );

        $this->redirect(route_url('users.edit', ['id' => $userId]), '用户资料已更新。');
    }

    public function ban(): void
    {
        $this->requirePost();

        $userId = Request::int('user_id', 0, 0, PHP_INT_MAX, true);
        $reason = Request::str('reason', '', 200, true);
        $days = Request::int('days', 0, 0, 3650, true);

        $user = $this->findUser($userId);
        $this->assertNotSuperAdmin($userId, '封号');

        if (mb_strlen($reason) < 2) {
            $this->backToList('users.index', '请填写封号原因（至少 2 个字），原因会记录在处置记录中。', 'danger');
        }

        Moderation::ban($userId, $reason, $days, Auth::id());

        Audit::log(
            'user_ban',
            '封禁用户',
            'user',
            $userId,
            '账号 ' . $user['account'] . '；原因：' . $reason . '；时长：' . ($days > 0 ? $days . ' 天' : '永久')
        );

        $this->backToList(
            'users.index',
            '已封禁用户 ' . $user['account'] . '（' . ($days > 0 ? $days . ' 天后自动解封' : '永久封禁') . '）。'
        );
    }

    public function unban(): void
    {
        $this->requirePost();

        $userId = Request::int('user_id', 0, 0, PHP_INT_MAX, true);
        $user = $this->findUser($userId);

        Moderation::liftBan($userId, Auth::id());
        Audit::log('user_unban', '解除封号', 'user', $userId, '账号 ' . $user['account']);

        $this->backToList('users.index', '已解除用户 ' . $user['account'] . ' 的封禁状态。');
    }

    public function mute(): void
    {
        $this->requirePost();

        $userId = Request::int('user_id', 0, 0, PHP_INT_MAX, true);
        $reason = Request::str('reason', '', 200, true);
        $days = Request::int('days', 0, 0, 3650, true);

        $user = $this->findUser($userId);
        $this->assertNotSuperAdmin($userId, '禁言');

        if (mb_strlen($reason) < 2) {
            $this->backToList('users.index', '请填写禁言原因（至少 2 个字）。', 'danger');
        }

        Moderation::mute($userId, $reason, $days, Auth::id());

        Audit::log(
            'user_mute',
            '禁言用户',
            'user',
            $userId,
            '账号 ' . $user['account'] . '；原因：' . $reason . '；时长：' . ($days > 0 ? $days . ' 天' : '永久')
        );

        $this->backToList(
            'users.index',
            '已禁言用户 ' . $user['account'] . '（' . ($days > 0 ? $days . ' 天后自动解除' : '永久禁言') . '）。'
        );
    }

    public function unmute(): void
    {
        $this->requirePost();

        $userId = Request::int('user_id', 0, 0, PHP_INT_MAX, true);
        $user = $this->findUser($userId);

        Moderation::liftMute($userId, Auth::id());
        Audit::log('user_unmute', '解除禁言', 'user', $userId, '账号 ' . $user['account']);

        $this->backToList('users.index', '已解除用户 ' . $user['account'] . ' 的禁言状态。');
    }
}
