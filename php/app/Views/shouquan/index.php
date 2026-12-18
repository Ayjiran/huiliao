<?php

/**
 * 授权管理 · 列表
 *
 * 数据：items / paginator / keyword / status / sort / validCount / expiredCount / durationOpts
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $items */
/** @var App\Core\Paginator $paginator */
/** @var array<int,string> $durationOpts */

$statusOptions = [
    'all'     => '全部授权',
    'valid'   => '授权有效',
    'expired' => '已过期',
];

$sortOptions = [
    'id_desc'     => 'ID 倒序（新登记在前）',
    'id_asc'      => 'ID 正序',
    'expire_asc'  => '到期时间正序（最快到期在前）',
    'expire_desc' => '到期时间倒序',
];

$dayOptionHtml = '';

foreach ($durationOpts as $days => $label) {
    if ((int) $days <= 0) {
        continue;
    }

    $dayOptionHtml .= '<option value="' . (int) $days . '"' . ((int) $days === 3 ? ' selected' : '') . '>' . e($label) . '</option>';
}

$extendFields = '<div class="field"><label>延长时长<span class="req">*</span></label>'
    . '<select class="select" name="days">' . $dayOptionHtml . '</select></div>';
?>

<section class="card">
    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="shouquan.index">

        <div class="f-item">
            <div class="label">关键词</div>
            <input class="input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="网址 / 域名" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">授权状态</div>
            <select class="select" name="status" data-auto-submit>
                <?php foreach ($statusOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($status, $value) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="f-item">
            <div class="label">排序</div>
            <select class="select" name="sort" data-auto-submit>
                <?php foreach ($sortOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($sort, $value) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="f-actions">
            <button type="submit" class="btn btn-primary btn-sm">筛选</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('shouquan.index')) ?>">重置</a>
        </div>
    </form>

    <div class="stat-row">
        <span class="badge ok">有效授权 <?= (int) $validCount ?></span>
        <span class="badge danger">已过期 <?= (int) $expiredCount ?></span>
        <span class="small muted">共 <?= (int) $paginator->total ?> 个网址；main.go 首次提交时自动登记，默认授权 3 天。</span>
    </div>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>授权网址</th>
                    <th>授权状态</th>
                    <th>授权到期时间</th>
                    <th>剩余</th>
                    <th>首次登记</th>
                    <th>最近延长</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($items === []): ?>
                    <tr>
                        <td colspan="8">
                            <div class="empty">暂无授权记录，客户端或 Go 服务提交网址后会自动登记</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($items as $item): ?>
                    <?php
                    $itemId = (int) $item['id'];
                    $expiresAt = (string) ($item['authorized_at'] ?? '');
                    $expiresTs = $expiresAt === '' ? false : strtotime($expiresAt);
                    $isValid = $expiresTs !== false && $expiresTs > time();
                    $remainDays = $expiresTs === false ? 0 : (int) ceil(($expiresTs - time()) / 86400);
                    ?>
                    <tr>
                        <td class="num">#<?= $itemId ?></td>
                        <td>
                            <div class="table-user">
                                <div class="meta">
                                    <div class="name"><?= e((string) ($item['website'] ?? '')) ?></div>
                                    <div class="sub">http://<?= e((string) ($item['website'] ?? '')) ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($isValid): ?>
                                <span class="badge ok">授权中</span>
                            <?php else: ?>
                                <span class="badge danger">已过期</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt($expiresAt)) ?></td>
                        <td class="num">
                            <?php if ($isValid): ?>
                                <?= $remainDays ?> 天
                            <?php else: ?>
                                <span class="num">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt((string) ($item['created_at'] ?? ''))) ?></td>
                        <td class="num"><?= e(fmt_dt((string) ($item['updated_at'] ?? ''))) ?></td>
                        <td>
                            <div class="act-row">
                                <form method="post" action="<?= e(route_url('shouquan.extend')) ?>" data-modal-fields="<?= e($extendFields) ?>" data-modal-title="延长授权 · <?= e((string) ($item['website'] ?? '')) ?>" data-modal-text="将在当前到期时间基础上累加所选时长（已过期则从现在开始计算）。" data-once>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $itemId ?>">
                                    <input type="hidden" name="days" data-clone="days" value="3">
                                    <button type="submit" class="act" data-confirm="确认延长该网址的授权时间？" data-confirm-ok="确认延长">延长授权</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php include __DIR__ . '/../partials/pager.php'; ?>
</section>