<?php

/**
 * 聊天记录管理 · 列表
 *
 * 数据：scope / messages / recalled / paginator / senderKw / receiverKw / groupKeyword / type / keyword / dateFrom / dateTo
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $messages */
/** @var array<int,array<string,mixed>> $recalled */
/** @var App\Core\Paginator $paginator */
/** @var string $scope */

$isGroup = $scope === 'group';
$baseInput = 'height:34px;';

$typeOptions = [
    ''           => '全部类型',
    'text'       => '文本',
    'group_card' => '群名片',
];
?>

<section class="card">
    <div class="filters" style="border-bottom:none;padding-bottom:6px;background:transparent">
        <div class="f-item" style="min-width:auto">
            <div class="label">会话类型</div>
            <div class="act-row">
                <a class="btn btn-sm <?= $isGroup ? 'btn-ghost' : 'btn-primary' ?>" href="<?= e(route_url('messages.index', ['scope' => 'private'])) ?>">私聊记录</a>
                <a class="btn btn-sm <?= $isGroup ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(route_url('messages.index', ['scope' => 'group'])) ?>">群聊记录</a>
            </div>
        </div>
    </div>

    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="messages.index">
        <input type="hidden" name="scope" value="<?= e($scope) ?>">

        <div class="f-item">
            <div class="label">发送者</div>
            <input class="input" type="search" name="sender" value="<?= e($senderKw) ?>" placeholder="账号 / 昵称 / ID" autocomplete="off">
        </div>

        <?php if ($isGroup): ?>
            <div class="f-item">
                <div class="label">群聊</div>
                <input class="input" type="search" name="group_kw" value="<?= e($groupKeyword) ?>" placeholder="群名称 / 群 ID" autocomplete="off">
            </div>
        <?php else: ?>
            <div class="f-item">
                <div class="label">接收者</div>
                <input class="input" type="search" name="receiver" value="<?= e($receiverKw) ?>" placeholder="账号 / 昵称 / ID" autocomplete="off">
            </div>

            <div class="f-item">
                <div class="label">消息类型</div>
                <select class="select" name="type" data-auto-submit>
                    <?php foreach ($typeOptions as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= selected($type, $value) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="f-item">
            <div class="label">关键词</div>
            <input class="input" type="search" name="kw" value="<?= e($keyword) ?>" placeholder="消息内容关键词" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">开始日期</div>
            <input class="input" type="date" name="date_from" value="<?= e($dateFrom) ?>" style="<?= e($baseInput) ?>">
        </div>

        <div class="f-item">
            <div class="label">结束日期</div>
            <input class="input" type="date" name="date_to" value="<?= e($dateTo) ?>" style="<?= e($baseInput) ?>">
        </div>

        <div class="f-actions">
            <button type="submit" class="btn btn-primary btn-sm">查询</button>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('messages.index', ['scope' => $scope])) ?>">重置</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>消息 ID</th>
                    <th>发送者</th>
                    <th><?= $isGroup ? '群聊' : '接收者' ?></th>
                    <th>内容</th>
                    <th>状态</th>
                    <th>发送时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($messages === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">没有符合条件的聊天记录</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($messages as $message): ?>
                    <?php
                    $messageId = (int) $message['id'];
                    $recallInfo = $recalled[$messageId] ?? null;
                    $senderName = trim((string) ($message['sender_nickname'] ?? '')) !== ''
                        ? (string) $message['sender_nickname']
                        : (string) ($message['sender_account'] ?? '已注销用户');
                    ?>
                    <tr>
                        <td class="num">#<?= $messageId ?></td>
                        <td>
                            <div class="table-user">
                                <div class="meta">
                                    <div class="name"><?= e(cut($senderName, 16)) ?></div>
                                    <div class="sub">ID <?= (int) $message['sender_id'] ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <?php if ($isGroup): ?>
                                <div class="meta">
                                    <div class="name"><?= e(cut((string) ($message['group_name'] ?? '未知群聊'), 16)) ?></div>
                                    <div class="sub">群 ID <?= (int) $message['group_id'] ?></div>
                                </div>
                            <?php else: ?>
                                <?php $receiverName = trim((string) ($message['receiver_nickname'] ?? '')) !== '' ? (string) $message['receiver_nickname'] : (string) ($message['receiver_account'] ?? '已注销用户'); ?>
                                <div class="meta">
                                    <div class="name"><?= e(cut($receiverName, 16)) ?></div>
                                    <div class="sub">ID <?= (int) $message['receiver_id'] ?></div>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="bubble-cell">
                            <div class="bubble<?= $recallInfo !== null ? ' is-recall' : '' ?>"><?= e(cut((string) $message['content'], 80)) ?></div>
                            <?php if (!$isGroup && (string) $message['type'] !== 'text'): ?>
                                <span class="badge info"><?= e((string) $message['type']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($recallInfo !== null): ?>
                                <span class="badge warn">已撤回</span>
                            <?php else: ?>
                                <span class="badge ok">正常</span>
                            <?php endif; ?>
                            <?php if ((int) ($message['read'] ?? 0) === 1): ?>
                                <span class="badge muted">已读</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt($message['created_at'])) ?></td>
                        <td>
                            <div class="act-row">
                                <?php if ($recallInfo === null): ?>
                                    <form method="post" action="<?= e(route_url('messages.recall')) ?>" data-once>
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $messageId ?>">
                                        <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                        <button type="submit" class="act" data-confirm="将该消息标记为「已撤回」？客户端会显示撤回占位文案，原文保留备查。" data-confirm-title="标记撤回" data-confirm-ok="确认撤回">标记撤回</button>
                                    </form>
                                <?php endif; ?>

                                <form method="post" action="<?= e(route_url('messages.delete')) ?>" data-once>
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $messageId ?>">
                                    <input type="hidden" name="scope" value="<?= e($scope) ?>">
                                    <button type="submit" class="act danger" data-confirm="删除后该消息将从数据库永久移除，无法恢复。确认删除消息 #<?= $messageId ?>？" data-confirm-title="永久删除消息" data-danger data-confirm-ok="确认删除">删除</button>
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
