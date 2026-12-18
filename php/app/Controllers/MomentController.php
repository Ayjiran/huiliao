<?php

/**
 * 说说（动态）管理
 *
 * 功能：列表检索、查看正文与互动数据（点赞 / 评论）、屏蔽 / 恢复、删除。
 * 屏蔽采用后台软隐藏（admin_hidden_moments），不修改业务原文，可随时恢复。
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
use App\Support\Resolver;

final class MomentController extends Controller
{
    public function index(): void
    {
        $keyword = Request::str('q', '', 100);
        $author = Request::str('author', '', 64);
        $state = Request::str('state', 'all', 16);
        $state = in_array($state, ['all', 'hidden', 'visible'], true) ? $state : 'all';

        $where = [];
        $params = [];

        if ($keyword !== '') {
            $where[] = '`m`.`content` LIKE :kw';
            $params['kw'] = '%' . $keyword . '%';
        }

        if ($author !== '') {
            $where[] = '(`u`.`account` LIKE :author OR `u`.`nickname` LIKE :author OR CAST(`m`.`user_id` AS CHAR) = :author_id)';
            $params['author'] = '%' . $author . '%';
            $params['author_id'] = $author;
        }

        if ($state === 'hidden') {
            $where[] = '`h`.`id` IS NOT NULL';
        } elseif ($state === 'visible') {
            $where[] = '`h`.`id` IS NULL';
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $base = ' FROM `moments` m
                  LEFT JOIN `users` u ON u.`id` = m.`user_id`
                  LEFT JOIN `admin_hidden_moments` h ON h.`moment_id` = m.`id`';

        $total = (int) Database::value('SELECT COUNT(*)' . $base . $sqlWhere, $params);
        $paginator = Paginator::fromRequest($total, 'page', 20);

        $moments = Database::fetchAll(
            'SELECT m.`id`, m.`user_id`, m.`content`, m.`created_at`,
                    u.`account`, u.`nickname`, u.`avatar`, u.`banned`,
                    h.`reason` AS hide_reason, h.`created_at` AS hidden_at,
                    (SELECT COUNT(*) FROM `moment_likes` l WHERE l.`moment_id` = m.`id`) AS like_count,
                    (SELECT COUNT(*) FROM `moment_comments` c WHERE c.`moment_id` = m.`id`) AS comment_count'
            . $base . $sqlWhere
            . ' ORDER BY m.`id` DESC LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $params
        );

        $this->view('moments/index', [
            'pageTitle'    => '说说帖子管理',
            'pageSubtitle' => '动态内容与互动数据核查、屏蔽与删除',
            'moments'      => $moments,
            'paginator'    => $paginator,
            'keyword'      => $keyword,
            'author'       => $author,
            'state'        => $state,
            'filters'      => ['q' => $keyword, 'author' => $author, 'state' => $state],
        ]);
    }

    public function show(): void
    {
        $momentId = Request::int('id', 0, 0);
        $moment = Database::fetch(
            'SELECT m.*, u.`account`, u.`nickname`, u.`avatar`, u.`banned`, u.`email`
               FROM `moments` m
               LEFT JOIN `users` u ON u.`id` = m.`user_id`
              WHERE m.`id` = :id LIMIT 1',
            ['id' => $momentId]
        );

        if ($moment === null) {
            throw new \RuntimeException('说说 #' . $momentId . ' 不存在或已被删除。');
        }

        $likeCount = (int) Database::value('SELECT COUNT(*) FROM `moment_likes` WHERE `moment_id` = :id', ['id' => $momentId]);
        $commentTotal = (int) Database::value('SELECT COUNT(*) FROM `moment_comments` WHERE `moment_id` = :id', ['id' => $momentId]);
        $commentPaginator = Paginator::fromRequest($commentTotal, 'cpage', 20);

        $comments = Database::fetchAll(
            'SELECT c.`id`, c.`user_id`, c.`content`, c.`created_at`, u.`account`, u.`nickname`
               FROM `moment_comments` c
               LEFT JOIN `users` u ON u.`id` = c.`user_id`
              WHERE c.`moment_id` = :id
              ORDER BY c.`id` ASC
              LIMIT ' . $commentPaginator->perPage . ' OFFSET ' . $commentPaginator->offset(),
            ['id' => $momentId]
        );

        $likes = Database::fetchAll(
            'SELECT l.`user_id`, l.`created_at`, u.`account`, u.`nickname`
               FROM `moment_likes` l
               LEFT JOIN `users` u ON u.`id` = l.`user_id`
              WHERE l.`moment_id` = :id
              ORDER BY l.`id` ASC
              LIMIT 30',
            ['id' => $momentId]
        );

        $hidden = Moderation::hiddenMomentsFor([$momentId])[$momentId] ?? null;

        $this->view('moments/show', [
            'pageTitle'        => '说说详情',
            'pageSubtitle'     => '帖子 #' . $momentId . ' 正文与互动数据',
            'moment'           => $moment,
            'likeCount'        => $likeCount,
            'commentTotal'     => $commentTotal,
            'comments'         => $comments,
            'likes'            => $likes,
            'commentPaginator' => $commentPaginator,
            'hidden'           => $hidden,
            'author'           => Resolver::users([(int) $moment['user_id']])[(int) $moment['user_id']] ?? null,
        ]);
    }

    public function hide(): void
    {
        $this->requirePost();

        $momentId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $reason = Request::str('reason', '', 200, true);

        $moment = Database::fetch('SELECT `id`, `user_id`, `content` FROM `moments` WHERE `id` = :id LIMIT 1', ['id' => $momentId]);

        if ($moment === null) {
            $this->backToList('moments.index', '说说不存在或已被删除。', 'danger');
        }

        if (mb_strlen($reason) < 2) {
            $this->backToList('moments.index', '请填写屏蔽原因（至少 2 个字）。', 'danger');
        }

        Moderation::hideMoment($momentId, $reason, Auth::id());

        Audit::log(
            'moment_hide',
            '屏蔽说说',
            'moment',
            $momentId,
            ['user_id' => (int) $moment['user_id'], 'reason' => $reason, 'excerpt' => cut((string) $moment['content'], 80)]
        );

        $this->backToList('moments.index', '说说 #' . $momentId . ' 已屏蔽，客户端将不再展示该内容。');
    }

    public function restore(): void
    {
        $this->requirePost();

        $momentId = Request::int('id', 0, 0, PHP_INT_MAX, true);

        Moderation::restoreMoment($momentId);
        Audit::log('moment_restore', '恢复说说', 'moment', $momentId);

        $this->backToList('moments.index', '说说 #' . $momentId . ' 已恢复展示。');
    }

    public function delete(): void
    {
        $this->requirePost();

        $momentId = Request::int('id', 0, 0, PHP_INT_MAX, true);

        $moment = Database::fetch('SELECT `id`, `user_id`, `content` FROM `moments` WHERE `id` = :id LIMIT 1', ['id' => $momentId]);

        if ($moment === null) {
            $this->backToList('moments.index', '说说不存在或已被删除。', 'danger');
        }

        Database::transaction(static function () use ($momentId): void {
            Database::execute('DELETE FROM `moment_likes` WHERE `moment_id` = :id', ['id' => $momentId]);
            Database::execute('DELETE FROM `moment_comments` WHERE `moment_id` = :id', ['id' => $momentId]);
            Database::execute('DELETE FROM `moments` WHERE `id` = :id', ['id' => $momentId]);
            Database::execute('DELETE FROM `admin_hidden_moments` WHERE `moment_id` = :id', ['id' => $momentId]);
        });

        Audit::log(
            'moment_delete',
            '删除说说',
            'moment',
            $momentId,
            ['user_id' => (int) $moment['user_id'], 'excerpt' => cut((string) $moment['content'], 80)]
        );

        $this->backToList('moments.index', '说说 #' . $momentId . ' 及其点赞、评论已删除。');
    }
}
