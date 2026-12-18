<?php

/**
 * 用户管理 · 列表
 *
 * 数据：users / paginator / keyword / status / sort / bans / mutes / durationOpts
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<int,array<string,mixed>> $users */
/** @var App\Core\Paginator $paginator */
/** @var array<int,array<string,mixed>> $bans */
/** @var array<int,array<string,mixed>> $mutes */
/** @var array<int,string> $durationOpts */

$statusOptions = [
    ''          => '全部状态',
    'normal'    => '正常',
    'banned'    => '已封号',
    'muted'     => '已禁言',
    'cancelled' => '已注销',
];

$sortOptions = [
    'id_desc' => 'ID 倒序（新用户在前）',
    'id_asc'  => 'ID 正序',
    'newest'  => '注册时间倒序',
    'account' => '账号字母序',
];

$dayOptionHtml = '';

foreach ($durationOpts as $days => $label) {
    $dayOptionHtml .= '<option value="' . (int) $days . '">' . e($label) . '</option>';
}

$banFields = '<div class="field"><label>封号原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字，会记入审计日志" autocomplete="off"></div>'
    . '<div class="field"><label>封号时长</label>'
    . '<select class="select" name="days">' . $dayOptionHtml . '</select></div>';

$muteFields = '<div class="field"><label>禁言原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字，会记入审计日志" autocomplete="off"></div>'
    . '<div class="field"><label>禁言时长</label>'
    . '<select class="select" name="days">' . $dayOptionHtml . '</select></div>';
?>

<section class="card">
    <form class="filters" method="get" action="<?= e(url('index.php')) ?>">
        <input type="hidden" name="route" value="users.index">

        <div class="f-item">
            <div class="label">关键词</div>
            <input class="input" type="search" name="q" value="<?= e($keyword) ?>" placeholder="账号 / 昵称 / 邮箱" autocomplete="off">
        </div>

        <div class="f-item">
            <div class="label">账号状态</div>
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
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('users.index')) ?>">重置</a>
        </div>
    </form>

    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户</th>
                    <th>邮箱</th>
                    <th>状态</th>
                    <th>处置信息</th>
                    <th>注册时间</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($users === []): ?>
                    <tr>
                        <td colspan="7">
                            <div class="empty">没有符合条件的用户</div>
                        </td>
                    </tr>
                <?php endif; ?>

                <?php foreach ($users as $user): ?>
                    <?php
                    $userId = (int) $user['id'];
                    $isSuper = $userId === (int) ($superAdminId ?? 1);
                    $ban = $bans[$userId] ?? null;
                    $mute = $mutes[$userId] ?? null;
                    ?>
                    <tr>
                        <td class="num">#<?= (int) $userId ?></td>
                        <td>
                            <div class="table-user">
                                <span class="avatar"><?= e(mb_substr((string) ($user['nickname'] !== '' ? $user['nickname'] : $user['account']), 0, 1)) ?></span>
                                <div class="meta">
                                    <div class="name"><?= e($user['nickname'] !== '' ? $user['nickname'] : '未设置昵称') ?></div>
                                    <div class="sub"><?= e($user['account']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td class="cell-ellipsis"><?= $user['email'] !== '' ? e($user['email']) : '<span class="num">—</span>' ?></td>
                        <td>
                            <?php if ((int) $user['banned'] === 1): ?>
                                <span class="badge danger">封号</span>
                            <?php endif; ?>
                            <?php if ($mute !== null): ?>
                                <span class="badge warn">禁言</span>
                            <?php endif; ?>
                            <?php if ((int) $user['cancelled'] === 1): ?>
                                <span class="badge muted">已注销</span>
                            <?php endif; ?>
                            <?php if ((int) $user['banned'] !== 1 && $mute === null && (int) $user['cancelled'] !== 1): ?>
                                <span class="badge ok">正常</span>
                            <?php endif; ?>
                            <?php if ($isSuper): ?>
                                <span class="badge info">超管</span>
                            <?php endif; ?>
                        </td>
                        <td class="cell-ellipsis">
                            <?php if ($ban !== null): ?>
                                <div>封号：<?= e(cut((string) ($ban['reason'] ?? ''), 18)) ?></div>
                                <div class="num"><?= e(duration_text($ban)) ?></div>
                            <?php elseif ($mute !== null): ?>
                                <div>禁言：<?= e(cut((string) ($mute['reason'] ?? ''), 18)) ?></div>
                                <div class="num"><?= e(duration_text($mute)) ?></div>
                            <?php else: ?>
                                <span class="num">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="num"><?= e(fmt_dt($user['created_at'])) ?></td>
                        <td>
                            <div class="act-row">
                                <a class="act" href="<?= e(route_url('users.edit', ['id' => $userId])) ?>">资料</a>

                                <?php if ($isSuper): ?>
                                    <span class="badge info">受保护</span>
                                <?php else: ?>
                                    <?php if ((int) $user['banned'] === 1): ?>
                                        <form method="post" action="<?= e(route_url('users.unban')) ?>" data-once>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $userId ?>">
                                            <button type="submit" class="act ok" data-confirm="确认解除该用户的封禁状态？" data-confirm-title="解除封号" data-confirm-ok="确认解封">解封</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(route_url('users.ban')) ?>" data-modal-fields="<?= e($banFields) ?>" data-modal-title="封禁用户 <?= e($user['account']) ?>" data-modal-text="封禁后该账号立即无法登录客户端，到期将自动解封。" data-once>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $userId ?>">
                                            <input type="hidden" name="reason" data-clone="reason" value="">
                                            <input type="hidden" name="days" data-clone="days" value="0">
                                            <button type="submit" class="act danger" data-confirm="确认封禁该用户？" data-danger data-confirm-ok="确认封号">封号</button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($mute !== null): ?>
                                        <form method="post" action="<?= e(route_url('users.unmute')) ?>" data-once>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $userId ?>">
                                            <button type="submit" class="act ok" data-confirm="确认解除该用户的禁言状态？" data-confirm-title="解除禁言" data-confirm-ok="确认解除">解除禁言</button>
                                        </form>
                                    <?php else: ?>
                                        <form method="post" action="<?= e(route_url('users.mute')) ?>" data-modal-fields="<?= e($muteFields) ?>" data-modal-title="禁言用户 <?= e($user['account']) ?>" data-modal-text="禁言后该用户在其所在群内将无法发送消息。" data-once>
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="user_id" value="<?= $userId ?>">
                                            <input type="hidden" name="reason" data-clone="reason" value="">
                                            <input type="hidden" name="days" data-clone="days" value="0">
                                            <button type="submit" class="act" data-confirm="确认禁言该用户？" data-confirm-ok="确认禁言">禁言</button>
                                        </form>
                                    <?php endif; ?>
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
