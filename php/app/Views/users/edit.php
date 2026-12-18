<?php

/**
 * 用户管理 · 编辑资料与处置
 *
 * 数据：user / stats / recentMoments / ban / mute / banHistory / muteHistory / durationOpts / isSuperAdmin
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<string,mixed> $user */
/** @var array<string,int> $stats */
/** @var array<int,array<string,mixed>> $recentMoments */
/** @var array<string,mixed>|null $ban */
/** @var array<string,mixed>|null $mute */
/** @var array<int,string> $durationOpts */

$userId = (int) $user['id'];
$dayOptionHtml = '';

foreach ($durationOpts as $days => $label) {
    $dayOptionHtml .= '<option value="' . (int) $days . '">' . e($label) . '</option>';
}

$banFields = '<div class="field"><label>封号原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字" autocomplete="off"></div>'
    . '<div class="field"><label>封号时长</label><select class="select" name="days">' . $dayOptionHtml . '</select></div>';

$muteFields = '<div class="field"><label>禁言原因<span class="req">*</span></label>'
    . '<input class="input" type="text" name="reason" maxlength="100" placeholder="至少 2 个字" autocomplete="off"></div>'
    . '<div class="field"><label>禁言时长</label><select class="select" name="days">' . $dayOptionHtml . '</select></div>';

$statItems = [
    ['label' => '好友数', 'value' => $stats['friends'] ?? 0],
    ['label' => '被加好友', 'value' => $stats['friends_of'] ?? 0],
    ['label' => '发送消息', 'value' => $stats['sent'] ?? 0],
    ['label' => '接收消息', 'value' => $stats['received'] ?? 0],
    ['label' => '所在群聊', 'value' => $stats['groups'] ?? 0],
    ['label' => '创建群聊', 'value' => $stats['owned_groups'] ?? 0],
    ['label' => '说说条数', 'value' => $stats['moments'] ?? 0],
    ['label' => '被举报次数', 'value' => $stats['reported'] ?? 0],
];
?>

<div class="detail-grid">
    <section class="card">
        <div class="card-head">
            <h3>基础资料</h3>
            <span class="spacer"></span>
            <a class="btn btn-ghost btn-sm" href="<?= e(route_url('users.index')) ?>">返回列表</a>
        </div>

        <form method="post" action="<?= e(route_url('users.update')) ?>" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= $userId ?>">

            <div class="form-grid">
                <div class="field">
                    <label>账号<span class="req">*</span></label>
                    <input class="input" type="text" name="account" value="<?= e($user['account']) ?>" maxlength="64" required autocomplete="off">
                    <div class="hint">2-64 位字母、数字、下划线、点、@ 或短横线，需全局唯一。</div>
                </div>

                <div class="field">
                    <label>昵称</label>
                    <input class="input" type="text" name="nickname" value="<?= e($user['nickname']) ?>" maxlength="64" autocomplete="off">
                </div>

                <div class="field">
                    <label>邮箱</label>
                    <input class="input" type="email" name="email" value="<?= e($user['email']) ?>" maxlength="128" autocomplete="off">
                </div>

                <div class="field">
                    <label>注册时间</label>
                    <input class="input" type="text" value="<?= e(fmt_dt($user['created_at'])) ?>" disabled>
                </div>
            </div>

            <div class="center-actions">
                <button type="submit" class="btn btn-primary">保存资料</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>账号与处置状态</h3>
        </div>

        <div class="kv">
            <div class="k">用户 ID</div>
            <div class="v">#<?= $userId ?><?= ((int) ($superAdminId ?? 1)) === $userId ? '（超级管理员 · 受保护）' : '' ?></div>

            <div class="k">当前状态</div>
            <div class="v">
                <?php if ((int) $user['banned'] === 1): ?>
                    <span class="badge danger">已封号</span>
                <?php elseif ($mute !== null): ?>
                    <span class="badge warn">已禁言</span>
                <?php elseif ((int) $user['cancelled'] === 1): ?>
                    <span class="badge muted">已注销</span>
                <?php else: ?>
                    <span class="badge ok">正常</span>
                <?php endif; ?>
            </div>

            <div class="k">消息通知</div>
            <div class="v">
                推送：<?= (int) $user['notify_push'] === 1 ? '开启' : '关闭' ?> · 邮件：<?= (int) $user['notify_email'] === 1 ? '开启' : '关闭' ?>
            </div>

            <div class="k">举报记录</div>
            <div class="v">被举报 <?= (int) ($stats['reported'] ?? 0) ?> 次 · 主动举报 <?= (int) ($stats['reports_made'] ?? 0) ?> 次</div>

            <div class="k">封号信息</div>
            <div class="v">
                <?php if ($ban !== null): ?>
                    原因：<?= e((string) ($ban['reason'] ?? '')) ?><br>
                    <span class="num">时长：<?= e(duration_text($ban)) ?> · 开始于 <?= e(fmt_dt($ban['started_at'] ?? null)) ?></span>
                <?php else: ?>
                    <span class="num">当前无生效封号</span>
                <?php endif; ?>
            </div>

            <div class="k">禁言信息</div>
            <div class="v">
                <?php if ($mute !== null): ?>
                    原因：<?= e((string) ($mute['reason'] ?? '')) ?><br>
                    <span class="num">时长：<?= e(duration_text($mute)) ?> · 开始于 <?= e(fmt_dt($mute['started_at'] ?? null)) ?></span>
                <?php else: ?>
                    <span class="num">当前无生效禁言</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isSuperAdmin): ?>
            <div class="alert info">ID 为 <?= $userId ?> 的超级管理员账号受系统保护，不可封号或禁言。</div>
        <?php else: ?>
            <div class="act-row" style="margin-top:6px">
                <?php if ((int) $user['banned'] === 1): ?>
                    <form method="post" action="<?= e(route_url('users.unban')) ?>" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        <button type="submit" class="btn btn-sm" data-confirm="确认解除该用户的封禁状态？" data-confirm-title="解除封号" data-confirm-ok="确认解封">解除封号</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= e(route_url('users.ban')) ?>" data-modal-fields="<?= e($banFields) ?>" data-modal-title="封禁用户 <?= e($user['account']) ?>" data-modal-text="封禁后该账号立即无法登录客户端，到期将自动解封。" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        <input type="hidden" name="reason" data-clone="reason" value="">
                        <input type="hidden" name="days" data-clone="days" value="0">
                        <button type="submit" class="btn btn-sm btn-danger" data-confirm="确认封禁该用户？" data-danger data-confirm-ok="确认封号">封禁账号</button>
                    </form>
                <?php endif; ?>

                <?php if ($mute !== null): ?>
                    <form method="post" action="<?= e(route_url('users.unmute')) ?>" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        <button type="submit" class="btn btn-sm" data-confirm="确认解除该用户的禁言状态？" data-confirm-title="解除禁言" data-confirm-ok="确认解除">解除禁言</button>
                    </form>
                <?php else: ?>
                    <form method="post" action="<?= e(route_url('users.mute')) ?>" data-modal-fields="<?= e($muteFields) ?>" data-modal-title="禁言用户 <?= e($user['account']) ?>" data-modal-text="禁言后该用户在其所在群内将无法发送消息。" data-once>
                        <?= csrf_field() ?>
                        <input type="hidden" name="user_id" value="<?= $userId ?>">
                        <input type="hidden" name="reason" data-clone="reason" value="">
                        <input type="hidden" name="days" data-clone="days" value="0">
                        <button type="submit" class="btn btn-sm" data-confirm="确认禁言该用户？" data-confirm-ok="确认禁言">禁言用户</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card-head">
        <h3>互动数据</h3>
    </div>

    <div class="grid cols-4">
        <?php foreach ($statItems as $item): ?>
            <div class="stat">
                <div class="label"><?= e($item['label']) ?></div>
                <div class="value"><?= e(num($item['value'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <div class="card-head">
        <h3>最近说说</h3>
        <span class="spacer"></span>
        <a class="btn btn-ghost btn-sm" href="<?= e(route_url('moments.index', ['author' => $user['account']])) ?>">查看全部</a>
    </div>

    <?php if ($recentMoments === []): ?>
        <div class="empty">该用户还未发布说说</div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="data">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>内容</th>
                        <th>发布时间</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recentMoments as $moment): ?>
                        <tr>
                            <td class="num">#<?= (int) $moment['id'] ?></td>
                            <td class="cell-ellipsis"><?= e(cut((string) $moment['content'], 60)) ?></td>
                            <td class="num"><?= e(fmt_dt($moment['created_at'])) ?></td>
                            <td><a class="act" href="<?= e(route_url('moments.show', ['id' => (int) $moment['id']])) ?>">查看</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
