<?php

/**
 * 举报信息管理 · 列表
 *
 * 数据：reports / paginator / status / targetType / keyword / durationOpts / counts
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $reports */
/** @var App\Core\Paginator $paginator */
/** @var array<string,int> $counts */
/** @var array<int,string> $durationOpts */

$stateOptions = [
    'all'       => '全部状态',
    'pending'   => '待处理',
    'processed' => '已处理',
    'rejected'  => '已驳回',
];

$targetOptions = [
    'all'   => '全部对象',
    'user'  => '用户',
    'group' => '群组',
];

$stateTabs = [
    'all'       => ['label' => '全部', 'count' => $counts['pending'] + $counts['processed'] + $counts['rejected']],
    'pending'   => ['label' => '待处理', 'count' => $counts['pending']],
    'processed' => ['label' => '已处理', 'count' => $counts['processed']],
    'rejected'  => ['label' => '已驳回', 'count' => $counts['rejected']],
];

$noteFields = '<div class="field"><label>处理备注<span class="req">*</span></label>'
    . '<textarea class="textarea" name="note" rows="3" maxlength="200" placeholder="至少 2 个字，会记入审计日志与举报档案"></textarea></div>';

$dayOptionHtml = '';

foreach ($durationOpts as $days => $label) {
    $dayOptionHtml .= '<option value="' . (int) $days . '">' . e($label) . '</option>';
}

$banFields = '<div class="field"><label>封禁原因</label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="留空则自动使用举报理由" autocomplete="off"></div>'
    . '<div class="field"><label>封禁时长</label><select class="select" name="days">' . $dayOptionHtml . '</select></div>';
?>

<section class="card">
    <div class="filters" style="border-bottom:none;padding-bottom:6px;background:transparent">
        <div class="f-item" style="min-width:auto">
            <div class="label">处理状态</div>
            <div class="act-row">
                <?php foreach ($stateTabs as $value => $tab): ?>
                    <a class="btn btn-sm <?= $status === $value ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(route_url('reports.index', ['state' => $value, 'target_type' => $targetType])) ?>">
                        <?= e($tab['label']) ?>(<?= (int) $tab['count'] ?>)
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="reports.index">
        <input type="hidden" name="state" value="<?= e($status) ?>">

        <div class="f-item">
            <div class="label">被举报对象</div>
            <select class="select" name="target_type" data-auto-submit>
                <?php foreach ($targetOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($targetType, $value) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="f-item">
            <div class="label">关键词</div>
            <input class="input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="举报理由 / 举报人账号 / 举报 ID" autocomplete="off">
        </div>

        <div class="f-actions">
            <button type="submit" class="btn btn-primary btn-sm">筛选</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('reports.index')) ?>">重置</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>举报 ID</th>
                    <th>举报人</th>
                    <th>被举报对象</th>
                    <th>举报理由</th>
                    <th>状态</th>
                    <th>举报时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($reports === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">没有符合条件的举报记录</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($reports as $report): ?>
                    <?php
                    $reportId = (int) $report['id'];
                    $handleStatus = (string) ($report['handle_status'] ?? '');
                    $targetTypeValue = (string) $report['target_type'];
                    $isPending = $handleStatus === '';
                    $reporterName = trim((string) ($report['reporter_nickname'] ?? '')) !== ''
                        ? (string) $report['reporter_nickname']
                        : (string) ($report['reporter_account'] ?? '已注销用户');
                    ?>
                    <tr>
                        <td class="num">#<?= $reportId ?></td>
                        <td>
                            <div class="table-user">
                                <div class="meta">
                                    <div class="name"><?= e(cut($reporterName, 14)) ?></div>
                                    <div class="sub">ID <?= (int) $report['reporter_id'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="meta">
                                <div class="name"><?= e(cut((string) ($report['target_label'] ?? ('#' . (int) $report['target_id'])), 22)) ?></div>
                                <div class="sub"><?= $targetTypeValue === 'group' ? '群组' : '用户' ?> · ID <?= (int) $report['target_id'] ?></div>
                            </div>
                        </td>
                        <td class="cell-ellipsis"><?= e(cut((string) $report['reason'], 40)) ?></td>
                        <td>
                            <?php if ($handleStatus === 'processed'): ?>
                                <span class="badge ok">已处理</span>
                            <?php elseif ($handleStatus === 'rejected'): ?>
                                <span class="badge muted">已驳回</span>
                            <?php else: ?>
                                <span class="badge warn">待处理</span>
                            <?php endif; ?>
                            <?php if ((string) ($report['handle_note'] ?? '') !== ''): ?>
                                <div class="sub" style="font-size:11.5px;color:var(--ink-300);margin-top:3px"><?= e(cut((string) $report['handle_note'], 24)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt($report['created_at'])) ?></td>
                        <td>
                            <div class="act-row">
                                <?php if ($isPending): ?>
                                    <form method="post" action="<?= e(route_url('reports.process')) ?>" data-modal-fields="<?= e($noteFields) ?>" data-modal-title="处理举报 #<?= $reportId ?>" data-modal-text="标记为已处理后，举报记录归档，可继续对目标执行封禁。" data-once>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $reportId ?>">
                                        <input type="hidden" name="note" data-clone="note" value="">
                                        <button type="submit" class="act" data-confirm="确认将该举报标记为已处理？" data-confirm-ok="确认处理">标记已处理</button>
                                    </form>

                                    <form method="post" action="<?= e(route_url('reports.reject')) ?>" data-modal-fields="<?= e($noteFields) ?>" data-modal-title="驳回举报 #<?= $reportId ?>" data-modal-text="请填写驳回原因，该举报将归档为已驳回。" data-once>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $reportId ?>">
                                        <input type="hidden" name="note" data-clone="note" value="">
                                        <button type="submit" class="act" data-confirm="确认驳回该举报？" data-confirm-ok="确认驳回">驳回</button>
                                    </form>

                                    <?php if ($targetTypeValue === 'user'): ?>
                                        <form method="post" action="<?= e(route_url('reports.ban')) ?>" data-modal-fields="<?= e($banFields) ?>" data-modal-title="封禁被举报用户 #<?= (int) $report['target_id'] ?>" data-modal-text="封禁后该账号立即无法登录客户端，举报将自动归档为已处理。" data-once>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= $reportId ?>">
                                            <input type="hidden" name="reason" data-clone="reason" value="">
                                            <input type="hidden" name="days" data-clone="days" value="7">
                                            <button type="submit" class="act danger" data-confirm="确认封禁被举报用户？" data-confirm-title="一键封禁" data-danger data-confirm-ok="确认封禁">一键封禁</button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?php if ($targetTypeValue === 'user'): ?>
                                        <a class="act" href="<?= e(route_url('users.edit', ['id' => (int) $report['target_id']])) ?>">查看用户</a>
                                    <?php else: ?>
                                        <a class="act" href="<?= e(route_url('users.index', ['q' => (string) ($report['target_account'] ?? '')])) ?>">关联用户</a>
                                    <?php endif; ?>
                                    <span class="sub" style="font-size:11.5px;color:var(--ink-300)">处理人 #<?= (int) ($report['handler_id'] ?? 0) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php include __DIR__ . '/../partials/pager.php'; ?>
</section>
