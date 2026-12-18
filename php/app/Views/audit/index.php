<?php

/**
 * 操作审计日志 · 列表
 *
 * 数据：logs / paginator / actionFilter / keyword / adminIdFilter / actions
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $logs */
/** @var App\Core\Paginator $paginator */
/** @var array<string,string> $actions */
?>

<section class="card">
    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="audit.index">

        <div class="f-item">
            <div class="label">操作类型</div>
            <select class="select" name="action" data-auto-submit>
                <option value="">全部操作</option>
                <?php foreach ($actions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($actionFilter, $value) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="f-item">
            <div class="label">管理员 ID</div>
            <input class="input" type="number" name="admin_id" value="<?= $adminIdFilter > 0 ? (int) $adminIdFilter : '' ?>" min="0" placeholder="如 1" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">关键词</div>
            <input class="input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="动作名称 / 管理员账号 / 备注" autocomplete="off">
        </div>

        <div class="f-actions">
            <button type="submit" class="btn btn-primary btn-sm">筛选</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('audit.index')) ?>">重置</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>管理员</th>
                    <th>操作</th>
                    <th>目标</th>
                    <th>详情</th>
                    <th>IP</th>
                    <th>时间</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($logs === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">暂无审计记录</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($logs as $log): ?>
                    <?php
                    $detailText = '';
                    $rawDetail = (string) ($log['detail'] ?? '');

                    if ($rawDetail !== '') {
                        $decoded = json_decode($rawDetail, true);

                        if (is_array($decoded)) {
                            $parts = [];

                            foreach ($decoded as $key => $value) {
                                if (is_array($value)) {
                                    $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                                }

                                $parts[] = $key . '=' . (string) $value;
                            }

                            $detailText = implode('，', $parts);
                        } else {
                            $detailText = $rawDetail;
                        }
                    }

                    $targetTypeLabel = (string) ($log['target_type'] ?? '');
                    $targetText = $targetTypeLabel === ''
                        ? '—'
                        : $targetTypeLabel . ' #' . (int) ($log['target_id'] ?? 0);
                    ?>
                    <tr>
                        <td class="num">#<?= (int) $log['id'] ?></td>
                        <td>
                            <div class="meta">
                                <div class="name"><?= e(cut((string) ($log['admin_account'] ?? '未知'), 18)) ?></div>
                                <div class="sub">ID <?= (int) ($log['admin_id'] ?? 0) ?></div>
                            </div>
                        </td>
                        <td>
                            <div class="name" style="font-weight:600"><?= e((string) ($log['action_text'] ?? $log['action'])) ?></div>
                            <div class="sub" style="font-size:11.5px;color:var(--ink-300)"><?= e((string) $log['action']) ?></div>
                        </td>
                        <td class="num"><?= e($targetText) ?></td>
                        <td class="cell-ellipsis"><?= $detailText === '' ? '<span class="num">—</span>' : e(cut($detailText, 46)) ?></td>
                        <td class="num"><?= e((string) ($log['ip'] ?? '—')) ?></td>
                        <td class="num"><?= e(fmt_dt($log['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php include __DIR__ . '/../partials/pager.php'; ?>
</section>
