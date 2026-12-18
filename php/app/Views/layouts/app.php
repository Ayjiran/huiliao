<?php
/**
 * 后台框架布局：侧边栏 + 顶栏 + 内容区
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 *
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 * @var array<string,mixed>|null $admin
 * @var string $adminName
 * @var string $content
 * @var string $currentRoute
 * @var array<int,array{type:string,message:string}> $flashMessages
 * @var int $pendingReports
 */
$pageTitle = $pageTitle ?? '管理后台';
$pageSubtitle = $pageSubtitle ?? '';
$adminName = $adminName ?? '管理员';
$currentRoute = $currentRoute ?? '';
$flashMessages = $flashMessages ?? [];
$pendingReports = $pendingReports ?? 0;
$isSuper = ((int) ($adminId ?? 0)) === ((int) ($superAdminId ?? 1));

$navGroups = [
    '运营总览' => [
        ['route' => 'dashboard', 'label' => '数据概览', 'icon' => '<path d="M3 13h4v8H3zM10 3h4v18h-4zM17 9h4v12h-4z"/>'],
    ],
    '内容与互动' => [
        ['route' => 'users.index', 'label' => '用户管理', 'icon' => '<circle cx="9" cy="8" r="3.2"/><path d="M3.5 20c0-3.2 2.6-5.2 5.5-5.2s5.5 2 5.5 5.2"/><path d="M17 11.5a2.6 2.6 0 1 0 0-5.2"/><path d="M17.5 20c0-2.4-1-4-2.6-4.8"/>'],
        ['route' => 'messages.index', 'label' => '聊天记录', 'icon' => '<path d="M4 5.5h16v10H9.5L4 19z"/><path d="M8 10h8"/>'],
        ['route' => 'moments.index', 'label' => '说说帖子', 'icon' => '<rect x="3.5" y="4.5" width="17" height="15" rx="3"/><path d="M7.5 9.5h9M7.5 14h5.5"/>'],
    ],
    '安全与审计' => [
        ['route' => 'reports.index', 'label' => '举报信息', 'icon' => '<path d="M12 3.5l8 3.4v5.2c0 4.2-3.1 7.4-8 8.4-4.9-1-8-4.2-8-8.4V6.9z"/><path d="M12 9v4"/><circle cx="12" cy="16" r=".9"/>'],
        ['route' => 'audit.index', 'label' => '审计日志', 'icon' => '<circle cx="12" cy="12" r="8.2"/><path d="M12 7.5V12l3.2 2"/>'],
    ],
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($pageTitle) ?> · <?= e($brand['app_name']) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('icon.png') . '?v=' . (string) (@filemtime(ROOT_DIR . '/assets/icon.png') ?: 1)) ?>">
    <link rel="apple-touch-icon" href="<?= e(asset('icon.png') . '?v=' . (string) (@filemtime(ROOT_DIR . '/assets/icon.png') ?: 1)) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
    <script src="<?= e(asset('js/app.js')) ?>" defer></script>
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-logo brand-logo-img"><img src="<?= e(asset('icon.png')) ?>" alt="<?= e($brand['app_name']) ?>" width="38" height="38"></div>
            <div class="brand-text">
                <div class="brand-name"><?= e($brand['app_name']) ?></div>
                <div class="brand-sub"><a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener"><?= e($brand['site']) ?></a></div>
            </div>
        </div>

        <nav class="nav">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <div class="nav-group-label"><?= e($groupLabel) ?></div>
                <?php foreach ($items as $item): ?>
                    <a class="nav-item<?= nav_active($currentRoute, $item['route']) ?>" href="<?= e(route_url($item['route'])) ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $item['icon'] ?></svg>
                        <span><?= e($item['label']) ?></span>
                        <?php if ($item['route'] === 'reports.index' && (int) ($pendingReports ?? 0) > 0): ?>
                            <span class="nav-badge"><?= (int) $pendingReports ?></span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <?= e($brand['company']) ?><br>
            <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener"><?= e($brand['site']) ?></a><br>
            <span class="muted"><?= e($brand['product']) ?> · PHP <?= e(PHP_VERSION) ?></span>
        </div>
    </aside>

    <main class="main">
        <header class="topbar">
            <div>
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?>
                    <div class="crumb"><?= e($pageSubtitle) ?></div>
                <?php endif; ?>
            </div>
            <div class="topbar-right">
                <a class="btn btn-sm" href="<?= e(download_url()) ?>" target="_blank" rel="noopener">APP 下载</a>
                <div class="user-chip">
                    <span class="avatar"><?= e(mb_substr((string) $adminName, 0, 1)) ?></span>
                    <span class="uname"><?= e($adminName) ?><?= $isSuper ? '（超管）' : '' ?></span>
                </div>
                <form method="post" action="<?= e(route_url('auth.logout')) ?>" data-confirm="确定要退出登录吗？" data-confirm-ok="退出登录">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-ghost">退出</button>
                </form>
            </div>
        </header>

        <div class="content">
            <?php if (!empty($flashMessages)): ?>
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="alert <?= e($flash['type']) ?>">
                        <span class="ico">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.2v.2"/></svg>
                        </span>
                        <div><?= e($flash['message']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </main>
</div>
</body>
</html>