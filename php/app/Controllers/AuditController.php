<?php

/**
 * 操作审计日志
 *
 * 记录：管理员、时间、动作、目标 ID、备注、IP。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Paginator;
use App\Core\Request;

final class AuditController extends Controller
{
    public function index(): void
    {
        $action = Request::str('action', '', 64);
        $keyword = Request::str('q', '', 64);
        $adminId = Request::int('admin_id', 0, 0);

        $page = Request::int('page', 1, 1);

        $result = Audit::paginate(
            [
                'action'   => $action,
                'keyword'  => $keyword,
                'admin_id' => $adminId,
            ],
            $page,
            30
        );

        $paginator = new Paginator((int) $result['total'], $page, 30);

        $this->view('audit/index', [
            'pageTitle'     => '操作审计日志',
            'pageSubtitle'  => '后台所有关键操作的留痕记录，可用于责任回溯',
            'logs'          => $result['items'],
            'paginator'     => $paginator,
            'actionFilter'  => $action,
            'keyword'       => $keyword,
            'adminIdFilter' => $adminId,
            'actions'       => Audit::actions(),
            'filters'       => ['action' => $action, 'q' => $keyword, 'admin_id' => $adminId],
        ]);
    }
}
