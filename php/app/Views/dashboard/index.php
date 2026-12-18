<?php
/**
 * 数据概览
 *
 * @var array<string,int> $stats
 * @var array<int,array<string,mixed>> $recentUsers
 * @var array<int,array<string,mixed>> $recentReports
 * @var array{labels:array<int,string>,users:array<int,int>,messages:array<int,int>,moments:array<int,int>,max:int} $trend
 * @var array<int,array<string,mixed>> $activeUsers
 */
$statCards = [
    ['key' => 'users', 'label' => '用户总数', 'tone' => '', 'link' => 'users.index', 'foot' => '注册账号数'],
    ['key' => 'banned', 'label' => '封号人数', 'tone' => 'danger', 'link' => 'users.index', 'foot' => '当前生效中被封禁'],
    ['key' => 'muted', 'label' => '禁言人数', 'tone' => 'warn', 'link' => 'users.index', 'foot' => '群内被禁言用户'],
    ['key' => 'messages', 'label' => '聊天消息数', 'tone' => '', 'link' => 'messages.index', 'foot' => '私聊消息'],
    ['key' => 'group_messages', 'label' => '群聊消息数', 'tone' => '', 'link' => 'messages.index', 'foot' => '群组消息'],
    ['key' => 'moments', 'label' => '说说帖子数', 'tone' => 'ok', 'link' => 'moments.index', 'foot' => '累计发布'],
    ['key' => 'pending', 'label' => '待处理举报数', 'tone' => 'danger', 'link' => 'reports.index', 'foot' => '需尽快处置'],
    ['key' => 'groups', 'label' => '群组总数', 'tone' => '', 'link' => 'dashboard', 'foot' => '群聊数量'],
];

$maxTrend = max(1, (int) ($trend['max'] ?? 1));
?>
<div class="page-head">
    <div>
        <h2>运行概览</h2>
        <div class="desc">数据来自业务库（main.go 同一套 MySQL 表结构），刷新页面即可拉取最新数值。</div>
    </div>
    <div class="spacer"></div>
    <div class="btn-row">
        <a class="btn btn-sm" href="<?= e(route_url('reports.index')) ?>">处置举报</a>
        <a class="btn btn-sm btn-primary" href="<?= e(route_url('users.index')) ?>">管理用户</a>
    </div>
</div>

<div class="grid cols-4">
    <?php foreach ($statCards as $card): ?>
        <div class="stat <?= e($card['tone']) ?>">
            <div class="label"><?= e($card['label']) ?></div>
            <div class="value"><?= e(num($stats[$card['key']] ?? 0)) ?></div>
            <div class="foot"><?= e($card['foot']) ?></div>
            <div class="icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 18V9M10 18V5M16 18v-6M22 18H2"/></svg>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="grid cols-2 mt-16">
    <section class="card">
        <div class="card-head">
            <h3>近 7 天趋势</h3>
            <span class="spacer"></span>
            <span class="small muted">新增用户 / 私聊消息 / 说说</span>
        </div>
        <div class="card-body">
            <?php $labels = $trend['labels'] ?? []; ?>
            <div style="display:flex;align-items:flex-end;gap:14px;height:170px">
                <?php foreach ($labels as $i => $label): ?>
                    <?php
                    $u = (int) ($trend['users'][$i] ?? 0);
                    $m = (int) ($trend['messages'][$i] ?? 0);
                    $mo = (int) ($trend['moments'][$i] ?? 0);
                    ?>
                    <div style="flex:1;display:flex;flex-direction:column;align-items:center;gap:8px">
                        <div style="display:flex;align-items:flex-end;gap:4px;height:130px;width:100%;justify-content:center">
                            <div title="新增用户 <?= $u ?>" style="width:9px;border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#6f9bff,#2f6bff);height:<?= max(3, (int) round($u / $maxTrend * 100)) ?>%"></div>
                            <div title="私聊消息 <?= $m ?>" style="width:9px;border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#7fd8b6,#15a577);height:<?= max(3, (int) round($m / $maxTrend * 100)) ?>%"></div>
                            <div title="说说 <?= $mo ?>" style="width:9px;border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#ffd489,#e39a13);height:<?= max(3, (int) round($mo / $maxTrend * 100)) ?>%"></div>
                        </div>
                        <div class="small muted"><?= e($label) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="legend">
                <span><i style="background:#2f6bff"></i>新增用户</span>
                <span><i style="background:#15a577"></i>私聊消息</span>
                <span><i style="background:#e39a13"></i>说说</span>
            </div>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>活跃用户 TOP5</h3>
            <span class="spacer"></span>
            <span class="small muted">按发出消息量</span>
        </div>
        <div class="card-body tight">
            <?php if (empty($activeUsers)): ?>
                <div class="empty">暂无消息数据</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table data">
                        <thead>
                        <tr>
                            <th style="width:52px">排名</th>
                            <th>用户</th>
                            <th style="width:110px">消息数</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($activeUsers as $i => $row): ?>
                            <tr>
                                <td class="num"><?= $i + 1 ?></td>
                                <td>
                                    <div class="table-user">
                                        <span class="avatar"><?= e(mb_substr((string) ($row['nickname'] !== '' ? $row['nickname'] : $row['account']), 0, 1)) ?></span>
                                        <div class="meta">
                                            <div class="name"><?= e((string) ($row['nickname'] !== '' ? $row['nickname'] : $row['account'])) ?></div>
                                            <div class="sub"><?= e((string) $row['account']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="badge info"><?= e(num($row['msg_count'] ?? 0)) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<div class="grid cols-2 mt-16">
    <section class="card">
        <div class="card-head">
            <h3>最新注册用户</h3>
            <span class="spacer"></span>
            <a class="btn btn-sm btn-ghost" href="<?= e(route_url('users.index')) ?>">查看全部</a>
        </div>
        <div class="card-body tight">
            <?php if (empty($recentUsers)): ?>
                <div class="empty">暂无用户</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table data">
                        <thead>
                        <tr>
                            <th style="width:60px">ID</th>
                            <th>用户</th>
                            <th style="width:110px">状态</th>
                            <th style="width:130px">注册时间</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentUsers as $row): ?>
                            <tr>
                                <td class="num"><?= (int) $row['id'] ?></td>
                                <td>
                                    <div class="table-user">
                                        <span class="avatar"><?= e(mb_substr((string) ($row['nickname'] !== '' ? $row['nickname'] : $row['account']), 0, 1)) ?></span>
                                        <div class="meta">
                                            <div class="name"><?= e((string) ($row['nickname'] !== '' ? $row['nickname'] : $row['account'])) ?></div>
                                            <div class="sub"><?= e((string) $row['account']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ((int) $row['id'] === 1): ?>
                                        <span class="badge info">超级管理员</span>
                                    <?php elseif ((int) $row['banned'] === 1): ?>
                                        <span class="badge danger">已封号</span>
                                    <?php else: ?>
                                        <span class="badge ok">正常</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small muted"><?= e(fmt_dt($row['created_at'] ?? null)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>最新举报</h3>
            <span class="spacer"></span>
            <a class="btn btn-sm btn-ghost" href="<?= e(route_url('reports.index')) ?>">举报中心</a>
        </div>
        <div class="card-body tight">
            <?php if (empty($recentReports)): ?>
                <div class="empty">暂无举报记录</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="table data">
                        <thead>
                        <tr>
                            <th style="width:60px">ID</th>
                            <th>被举报对象</th>
                            <th style="width:120px">状态</th>
                            <th style="width:120px">提交时间</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentReports as $row): ?>
                            <?php $handled = !empty($row['handle_status']); ?>
                            <tr>
                                <td class="num"><?= (int) $row['id'] ?></td>
                                <td>
                                    <div class="cell-ellipsis"><?= e((string) ($row['target_label'] ?? '')) ?></div>
                                    <div class="small muted cell-ellipsis"><?= e(cut((string) ($row['reason'] ?? ''), 40)) ?></div>
                                </td>
                                <td>
                                    <?php if (!$handled): ?>
                                        <span class="badge warn">待处理</span>
                                    <?php elseif ((string) $row['handle_status'] === 'rejected'): ?>
                                        <span class="badge muted">已驳回</span>
                                    <?php else: ?>
                                        <span class="badge ok">已处理</span>
                                    <?php endif; ?>
                                </td>
                                <td class="small muted"><?= e(fmt_dt($row['created_at'] ?? null)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>
