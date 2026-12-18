<?php
/**
 * 登录页
 *
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 * @var string $error
 * @var string $account
 * @var bool $locked
 * @var array<int,array{type:string,message:string}> $flashMessages
 */
?>
<div class="auth-wrap">
    <aside class="auth-aside">
        <div class="brand">
            <div class="brand-logo brand-logo-img"><img src="<?= e(asset('icon.png')) ?>" alt="<?= e($brand['app_name']) ?>" width="38" height="38"></div>
            <div class="brand-text">
                <div class="brand-name"><?= e($brand['app_name']) ?></div>
                <div class="brand-sub"><a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener"><?= e($brand['site']) ?></a></div>
            </div>
        </div>

        <div class="auth-headline">
            <h2><?= e($brand['product']) ?><br>运营管理后台</h2>
            <p>统一管理用户、聊天记录、说说内容与举报处置，所有关键操作留痕可追溯。</p>
            <ul class="auth-points">
                <li><span class="dot"></span>仅限超级管理员（users 表 id = 1）登录</li>
                <li><span class="dot"></span>PDO 预处理 + CSRF 校验 + 会话固定防护</li>
                <li><span class="dot"></span>封号 / 禁言 / 屏蔽 / 撤回全流程可回滚</li>
            </ul>
        </div>

        <div class="auth-foot">
            <?= e($brand['company']) ?> · <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener" style="color:inherit;text-decoration:underline"><?= e($brand['site']) ?></a>
        </div>
    </aside>

    <main class="auth-main">
        <div class="auth-card">
            <h1>管理员登录</h1>
            <div class="sub">请使用超级管理员账号进入后台</div>

            <?php if (!empty($flashMessages)): ?>
                <?php foreach ($flashMessages as $flash): ?>
                    <div class="alert <?= e($flash['type']) ?>">
                        <div><?= e($flash['message']) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert danger">
                    <span class="ico">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.2v.2"/></svg>
                    </span>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(route_url('auth.login')) ?>" autocomplete="off" data-once>
                <?= csrf_field() ?>
                <?php if (($redirect ?? '') !== ''): ?>
                    <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
                <?php endif; ?>

                <div class="field">
                    <label for="account">管理员账号<span class="req">*</span></label>
                    <input class="input" id="account" name="account" type="text" value="<?= e($account ?? '') ?>" placeholder="请输入账号" required autofocus <?= !empty($locked) ? 'disabled' : '' ?>>
                </div>

                <div class="field">
                    <label for="password">登录密码<span class="req">*</span></label>
                    <input class="input" id="password" name="password" type="password" placeholder="请输入密码" required <?= !empty($locked) ? 'disabled' : '' ?>>
                </div>

                <button type="submit" class="btn btn-primary btn-block" <?= !empty($locked) ? 'disabled' : '' ?>>登 录</button>
            </form>

            <div class="auth-tip">
                <div class="small muted">仅 users 表中 id = 1 的超级管理员可登录后台；连续 5 次密码错误将锁定 10 分钟。</div>
            </div>

            <div class="center-actions">
                <a class="btn btn-sm btn-ghost" href="<?= e($brand['site']) ?>" target="_blank" rel="noopener">访问官网</a>
                <a class="btn btn-sm btn-ghost" href="<?= e(url('install/index.php')) ?>">重新安装 / 修复</a>
            </div>

            <div class="mt-16 small muted" style="text-align:center">
                <?= e($brand['company']) ?>
            </div>
        </div>
    </main>
</div>