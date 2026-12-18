<?php

/**
 * 授权管理
 *
 * 数据来源：shouquan 表（由 main.go 启动时提交网址自动登记）。
 * 功能：查看授权列表、检索筛选、延长授权时间。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Shouquan;

final class ShouquanController extends Controller
{
    public function index(): void
    {
        $keyword = Request::str('q', '', 128);
        $status = Request::str('status', 'all', 16);
        $sort = Request::str('sort', 'id_desc', 16);

        if (!in_array($status, ['valid', 'expired'], true)) {
            $status = 'all';
        }

        if (!in_array($sort, ['id_asc', 'expire_asc', 'expire_desc'], true)) {
            $sort = 'id_desc';
        }

        $page = Request::int('page', 1, 1);

        $result = Shouquan::paginate(
            ['keyword' => $keyword, 'status' => $status, 'sort' => $sort],
            $page,
            20
        );

        $paginator = new Paginator((int) $result['total'], $page, 20);

        $validCount = (int) Database::value(
            'SELECT COUNT(*) FROM `shouquan` WHERE `authorized_at` > :now',
            ['now' => date('Y-m-d H:i:s')]
        );
        $expiredCount = (int) Database::value(
            'SELECT COUNT(*) FROM `shouquan` WHERE `authorized_at` <= :now',
            ['now' => date('Y-m-d H:i:s')]
        );

        $this->view('shouquan/index', [
            'pageTitle'    => '授权管理',
            'pageSubtitle' => '服务商网址授权登记与到期时间管理',
            'items'        => $result['items'],
            'paginator'    => $paginator,
            'keyword'      => $keyword,
            'status'       => $status,
            'sort'         => $sort,
            'validCount'   => $validCount,
            'expiredCount' => $expiredCount,
            'durationOpts' => $this->durationOptions(),
            'filters'      => ['q' => $keyword, 'status' => $status, 'sort' => $sort],
        ]);
    }

    public function extend(): void
    {
        $this->requirePost();

        $id = Request::int('id', 0, 0, PHP_INT_MAX, true);
        $days = Request::int('days', 0, 0, 3650, true);

        if ($days <= 0) {
            $this->backToList('shouquan.index', '请选择需要延长的时长。', 'danger');
        }

        $result = Shouquan::extend($id, $days);
        $website = (string) ($result['row']['website'] ?? '');

        Audit::log(
            'shouquan_extend',
            '延长授权时间',
            'shouquan',
            $id,
            '网址 ' . $website . '；延长 ' . $days . ' 天；新到期时间 ' . $result['authorized_at']
        );

        $this->backToList('shouquan.index', '已为「' . $website . '」延长 ' . $days . ' 天授权，到期时间 ' . $result['authorized_at'] . '。');
    }
}