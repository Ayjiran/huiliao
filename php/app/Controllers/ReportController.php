<?php

/**
 * 举报信息管理
 *
 * 功能：举报列表与关联目标展示、标记已处理 / 已驳回、处理备注、一键封禁被举报用户。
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

final class ReportController extends Controller
{
    public function index(): void
    {
        $status = Request::str('state', 'all', 16);
        $status = in_array($status, ['all', 'pending', 'processed', 'rejected'], true) ? $status : 'all';

        $targetType = Request::str('target_type', 'all', 16);
        $targetType = in_array($targetType, ['all', 'user', 'group'], true) ? $targetType : 'all';

        $keyword = Request::str('q', '', 100);

        $where = [];
        $params = [];

        if ($status === 'pending') {
            $where[] = '`h`.`id` IS NULL';
        } elseif ($status === 'processed') {
            $where[] = "`h`.`status` = 'processed'";
        } elseif ($status === 'rejected') {
            $where[] = "`h`.`status` = 'rejected'";
        }

        if ($targetType !== 'all') {
            $where[] = '`r`.`target_type` = :target_type';
            $params['target_type'] = $targetType;
        }

        if ($keyword !== '') {
            $where[] = '(`r`.`reason` LIKE :kw OR `u`.`account` LIKE :kw OR `u`.`nickname` LIKE :kw
                         OR CAST(`r`.`target_id` AS CHAR) = :target_id OR CAST(`r`.`id` AS CHAR) = :report_id)';
            $params['kw'] = '%' . $keyword . '%';
            $params['target_id'] = $keyword;
            $params['report_id'] = $keyword;
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);

        $base = ' FROM `reports` r
                  LEFT JOIN `users` u ON u.`id` = r.`reporter_id`
                  LEFT JOIN `admin_report_handles` h ON h.`report_id` = r.`id`';

        $total = (int) Database::value('SELECT COUNT(*)' . $base . $sqlWhere, $params);
        $paginator = Paginator::fromRequest($total, 'page', 20);

        $reports = Database::fetchAll(
            'SELECT r.*, u.`account` AS reporter_account, u.`nickname` AS reporter_nickname,
                    h.`status` AS handle_status, h.`note` AS handle_note,
                    h.`created_at` AS handled_at, h.`admin_id` AS handler_id'
            . $base . $sqlWhere
            . ' ORDER BY r.`id` DESC LIMIT ' . $paginator->perPage . ' OFFSET ' . $paginator->offset(),
            $params
        );

        $reports = Resolver::reports($reports);

        $this->view('reports/index', [
            'pageTitle'    => '举报信息管理',
            'pageSubtitle' => '举报内容核查、处理归档与一键封禁',
            'reports'      => $reports,
            'paginator'    => $paginator,
            'status'       => $status,
            'targetType'   => $targetType,
            'keyword'      => $keyword,
            'durationOpts' => $this->durationOptions(),
            'counts'       => [
                'pending'   => (int) Database::value(
                    'SELECT COUNT(*) FROM `reports` r LEFT JOIN `admin_report_handles` h ON h.`report_id` = r.`id` WHERE h.`id` IS NULL'
                ),
                'processed' => (int) Database::value("SELECT COUNT(*) FROM `admin_report_handles` WHERE `status` = 'processed'"),
                'rejected'  => (int) Database::value("SELECT COUNT(*) FROM `admin_report_handles` WHERE `status` = 'rejected'"),
            ],
            'filters'      => ['state' => $status, 'target_type' => $targetType, 'q' => $keyword],
        ]);
    }

    /**
     * 标记为已处理
     */
    public function process(): void
    {
        $this->requirePost();

        $reportId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $note = Request::str('note', '', 200, true);
        $report = $this->findReport($reportId);

        if (mb_strlen($note) < 2) {
            $this->backToList('reports.index', '请填写处理备注（至少 2 个字），便于后续回溯。', 'danger');
        }

        Moderation::handleReport($reportId, 'processed', $note, Auth::id());

        Audit::log(
            'report_process',
            '举报标记已处理',
            'report',
            $reportId,
            ['target_type' => (string) $report['target_type'], 'target_id' => (int) $report['target_id'], 'note' => $note]
        );

        $this->backToList('reports.index', '举报 #' . $reportId . ' 已标记为已处理。');
    }

    /**
     * 标记为已驳回
     */
    public function reject(): void
    {
        $this->requirePost();

        $reportId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $note = Request::str('note', '', 200, true);
        $report = $this->findReport($reportId);

        if (mb_strlen($note) < 2) {
            $this->backToList('reports.index', '请填写驳回原因（至少 2 个字）。', 'danger');
        }

        Moderation::handleReport($reportId, 'rejected', $note, Auth::id());

        Audit::log(
            'report_reject',
            '举报标记已驳回',
            'report',
            $reportId,
            ['target_type' => (string) $report['target_type'], 'target_id' => (int) $report['target_id'], 'note' => $note]
        );

        $this->backToList('reports.index', '举报 #' . $reportId . ' 已标记为已驳回。');
    }

    /**
     * 一键封禁被举报用户（仅支持 target_type = user）
     */
    public function ban(): void
    {
        $this->requirePost();

        $reportId = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $days = Request::int('days', 7, 0, 3650, true);
        $reason = Request::str('reason', '', 200, true);

        $report = $this->findReport($reportId);

        if ((string) $report['target_type'] !== 'user') {
            $this->backToList('reports.index', '该举报的目标是群组，无法执行封禁；请在处理备注中说明处置结果。', 'danger');
        }

        $targetId = (int) $report['target_id'];

        if ($targetId === Auth::superAdminId()) {
            $this->backToList('reports.index', 'ID 为 ' . $targetId . ' 的超级管理员账号受系统保护，不能封禁。', 'danger');
        }

        $target = Database::fetch('SELECT `id`, `account` FROM `users` WHERE `id` = :id LIMIT 1', ['id' => $targetId]);

        if ($target === null) {
            $this->backToList('reports.index', '被举报用户不存在或已注销，无法封禁。', 'danger');
        }

        if ($reason === '') {
            $reason = '举报核实成立：' . cut((string) $report['reason'], 80);
        }

        Moderation::ban($targetId, $reason, $days, Auth::id());
        Moderation::handleReport(
            $reportId,
            'processed',
            '已封禁被举报用户 ' . (string) $target['account'] . '，处罚时长：' . ($days > 0 ? $days . ' 天' : '永久'),
            Auth::id()
        );

        Audit::log(
            'report_ban',
            '举报处置并封禁用户',
            'user',
            $targetId,
            [
                'report_id' => $reportId,
                'account'   => (string) $target['account'],
                'reason'    => $reason,
                'days'      => $days,
            ]
        );

        $this->backToList(
            'reports.index',
            '已封禁被举报用户 ' . (string) $target['account'] . '（' . ($days > 0 ? $days . ' 天后自动解封' : '永久') . '），举报已归档。'
        );
    }

    /**
     * @return array<string,mixed>
     */
    private function findReport(int $reportId): array
    {
        $report = Database::fetch('SELECT * FROM `reports` WHERE `id` = :id LIMIT 1', ['id' => $reportId]);

        if ($report === null) {
            throw new \RuntimeException('举报记录 #' . $reportId . ' 不存在，可能已被删除。');
        }

        return $report;
    }
}
