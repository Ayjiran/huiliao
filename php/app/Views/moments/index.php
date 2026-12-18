<?php

/**
 * 说说帖子管理 · 列表
 *
 * 数据：moments / paginator / keyword / author / state
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $moments */
/** @var App\Core\Paginator $paginator */

$stateOptions = [
    'all'     => '全部状态',
    'visible' => '正常展示',
    'hidden'  => '已屏蔽',
];

$hideFields = '<div class="field"><label>屏蔽原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字，会记入审计日志" autocomplete="off"></div>';
?>

<section class="card">
    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="moments.index">

        <div class="f-item">
            <div class="label">内容关键词</div>
            <input class="input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="说说正文关键词" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">作者</div>
            <input class="input" type="search" name="author" value="<?= e($author) ?>" placeholder="账号 / 昵称 / 用户 ID" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">展示状态</div>
            <select class="select" name="state" data-auto-submit>
                <?php foreach ($stateOptions as $value => $label): ?>
                    <option value="<?= e($value) ?>"<?= selected($state, $value) ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="f-actions">
            <button type="submit" class="btn btn-primary btn-sm">筛选</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('moments.index')) ?>">重置</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>作者</th>
                    <th>内容</th>
                    <th>互动</th>
                    <th>状态</th>
                    <th>发布时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($moments === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">没有符合条件的说说</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($moments as $moment): ?>
                    <?php
                    $momentId = (int) $moment['id'];
                    $isHidden = ($moment['hide_reason'] ?? null) !== null;
                    $authorName = trim((string) ($moment['nickname'] ?? '')) !== ''
                        ? (string) $moment['nickname']
                        : (string) ($moment['account'] ?? '已注销用户');
                    ?>
                    <tr>
                        <td class="num">#<?= $momentId ?></td>
                        <td>
                            <div class="table-user">
                                <span class="avatar"><?= e(mb_substr($authorName, 0, 1)) ?></span>
                                <div class="meta">
                                    <div class="name"><?= e(cut($authorName, 16)) ?></div>
                                    <div class="sub">ID <?= (int) $moment['user_id'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="cell-ellipsis"><?= e(cut((string) $moment['content'], 56)) ?></td>
                        <td class="num">赞 <?= (int) ($moment['like_count'] ?? 0) ?> · 评 <?= (int) ($moment['comment_count'] ?? 0) ?></td>
                        <td>
                            <?php if ($isHidden): ?>
                                <span class="badge danger">已屏蔽</span>
                            <?php else: ?>
                                <span class="badge ok">正常</span>
                            <?php endif; ?>
                            <?php if ((int) ($moment['banned'] ?? 0) === 1): ?>
                                <span class="badge warn">作者已封号</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt($moment['created_at'])) ?></td>
                        <td>
                            <div class="act-row">
                                <a class="act" href="<?= e(route_url('moments.show', ['id' => $momentId])) ?>">查看</a>

                                <?php if ($isHidden): ?>
                                    <form method="post" action="<?= e(route_url('moments.restore')) ?>" data-once>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $momentId ?>">
                                        <button type="submit" class="act ok" data-confirm="确认恢复该说说的正常展示？" data-confirm-title="恢复说说" data-confirm-ok="确认恢复">恢复</button>
                                    </form>
                                <?php else: ?>
                                    <form method="post" action="<?= e(route_url('moments.hide')) ?>" data-modal-fields="<?= e($hideFields) ?>" data-modal-title="屏蔽说说 #<?= $momentId ?>" data-modal-text="屏蔽后客户端不再展示该内容，原文保留，可随时恢复。" data-once>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $momentId ?>">
                                        <input type="hidden" name="reason" data-clone="reason" value="">
                                        <button type="submit" class="act" data-confirm="确认屏蔽该说说？" data-confirm-ok="确认屏蔽">屏蔽</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="<?= e(route_url('moments.delete')) ?>" data-once>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $momentId ?>">
                                    <button type="submit" class="act danger" data-confirm="删除后该说说及其点赞、评论将永久移除，无法恢复。确认删除？" data-confirm-title="永久删除说说" data-danger data-confirm-ok="确认删除">删除</button>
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
