<?php

/**
 * 说说帖子管理 · 详情
 *
 * 数据：moment / likeCount / commentTotal / comments / likes / commentPaginator / hidden / author
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<string,mixed> $moment */
/** @var App\Core\Paginator $commentPaginator */

$momentId = (int) $moment['id'];
$isHidden = $hidden !== null;
$authorName = trim((string) ($moment['nickname'] ?? '')) !== ''
    ? (string) $moment['nickname']
    : (string) ($moment['account'] ?? '已注销用户');

$hideFields = '<div class="field"><label>屏蔽原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字，会记入审计日志" autocomplete="off"></div>';
?>

<section class="card">
    <div class="card-head">
        <h3>说说 #<?= $momentId ?></h3>
        <span class="spacer"></span>
        <div class="act-row">
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('moments.index')) ?>">返回列表</a>

            <?php if ($isHidden): ?>
                <form method="post" action="<?= e(route_url('moments.restore')) ?>" data-once>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $momentId ?>">
                    <button type="submit" class="btn btn-sm" data-confirm="确认恢复该说说的正常展示？" data-confirm-title="恢复说说" data-confirm-ok="确认恢复">恢复展示</button>
                </form>
            <?php else: ?>
                <form method="post" action="<?= e(route_url('moments.hide')) ?>" data-modal-fields="<?= e($hideFields) ?>" data-modal-title="屏蔽说说 #<?= $momentId ?>" data-modal-text="屏蔽后客户端不再展示该内容，原文保留，可随时恢复。" data-once>
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $momentId ?>">
                    <input type="hidden" name="reason" data-clone="reason" value="">
                    <button type="submit" class="btn btn-sm btn-danger" data-confirm="确认屏蔽该说说？" data-confirm-ok="确认屏蔽">屏蔽内容</button>
                </form>
            <?php endif; ?>

            <form method="post" action="<?= e(route_url('moments.delete')) ?>" data-once>
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $momentId ?>">
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="删除后该说说及其点赞、评论将永久移除，无法恢复。确认删除？" data-confirm-title="永久删除说说" data-danger data-confirm-ok="确认删除">删除说说</button>
            </form>
        </div>
    </div>

    <?php if ($isHidden): ?>
        <div class="alert danger">
            该说说已被屏蔽（原因：<?= e((string) ($hidden['reason'] ?? '未填写')) ?>，处理时间 <?= e(fmt_dt($hidden['created_at'] ?? null)) ?>）。
        </div>
    <?php endif; ?>

    <div class="detail-grid">
        <div>
            <div class="table-user" style="margin-bottom:14px">
                <span class="avatar lg"><?= e(mb_substr($authorName, 0, 1)) ?></span>
                <div class="meta">
                    <div class="name"><?= e($authorName) ?></div>
                    <div class="sub">
                        账号 <?= e((string) ($moment['account'] ?? '—')) ?>
                        · 用户 ID <?= (int) $moment['user_id'] ?>
                        · <?= (int) ($moment['banned'] ?? 0) === 1 ? '已封号' : '账号正常' ?>
                    </div>
                </div>
            </div>

            <div class="moment-content"><?= e((string) $moment['content']) ?></div>

            <div class="meta-row" style="margin-top:12px">
                <span>发布于 <?= e(fmt_dt($moment['created_at'])) ?></span>
                <span>·</span>
                <a class="act" href="<?= e(route_url('users.edit', ['id' => (int) $moment['user_id']])) ?>">查看作者</a>
                <span>·</span>
                <a class="act" href="<?= e(route_url('moments.index', ['author' => (string) ($moment['account'] ?? '')])) ?>">该作者全部说说</a>
            </div>
        </div>

        <div>
            <div class="grid cols-2">
                <div class="stat">
                    <div class="label">点赞数</div>
                    <div class="value"><?= e(num($likeCount)) ?></div>
                </div>
                <div class="stat">
                    <div class="label">评论数</div>
                    <div class="value"><?= e(num($commentTotal)) ?></div>
                </div>
            </div>

            <div style="margin-top:14px">
                <div class="label" style="font-size:12px;color:var(--ink-400);margin-bottom:8px">点赞用户</div>
                <?php if ($likes === []): ?>
                    <div class="empty" style="padding:14px">暂无点赞</div>
                <?php else: ?>
                    <div class="meta-row" style="flex-wrap:wrap;gap:8px">
                        <?php foreach ($likes as $like): ?>
                            <?php $likeName = trim((string) ($like['nickname'] ?? '')) !== '' ? (string) $like['nickname'] : (string) ($like['account'] ?? ('用户 ' . (int) $like['user_id'])); ?>
                            <span class="badge"><?= e(cut($likeName, 12)) ?></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h3>评论列表</h3>
        <span class="spacer"></span>
        <span class="small muted">共 <?= e(num($commentTotal)) ?> 条</span>
    </div>

    <?php if ($comments === []): ?>
        <div class="empty">该说说暂无评论</div>
    <?php else: ?>
        <?php foreach ($comments as $comment): ?>
            <?php $commentName = trim((string) ($comment['nickname'] ?? '')) !== '' ? (string) $comment['nickname'] : (string) ($comment['account'] ?? ('用户 ' . (int) $comment['user_id'])); ?>
            <div class="comment-item">
                <span class="avatar"><?= e(mb_substr($commentName, 0, 1)) ?></span>
                <div class="body">
                    <div class="who">
                        <?= e($commentName) ?>
                        <span class="when">#<?= (int) $comment['id'] ?> · <?= e(fmt_dt($comment['created_at'])) ?></span>
                    </div>
                    <div class="text"><?= e((string) $comment['content']) ?></div>
                </div>
            </div>
        <?php endforeach; ?>

        <?php if ($commentPaginator->lastPage() > 1): ?>
            <div class="pager">
                <div class="info"><?= e($commentPaginator->summary()) ?></div>

                <?php if ($commentPaginator->hasPrev()): ?>
                    <a href="<?= e(url('index.php') . '?' . query_string(['cpage' => $commentPaginator->page - 1])) ?>" rel="prev">上一页</a>
                <?php else: ?>
                    <span class="dis">上一页</span>
                <?php endif; ?>

                <?php foreach ($commentPaginator->window() as $p): ?>
                    <?php if ($p === $commentPaginator->page): ?>
                        <span class="cur"><?= $p ?></span>
                    <?php else: ?>
                        <a href="<?= e(url('index.php') . '?' . query_string(['cpage' => $p])) ?>"><?= $p ?></a>
                    <?php endif; ?>
                <?php endforeach; ?>

                <?php if ($commentPaginator->hasNext()): ?>
                    <a href="<?= e(url('index.php') . '?' . query_string(['cpage' => $commentPaginator->page + 1])) ?>" rel="next">下一页</a>
                <?php else: ?>
                    <span class="dis">下一页</span>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
