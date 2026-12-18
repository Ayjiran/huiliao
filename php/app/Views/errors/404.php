<?php

/**
 * 404 页面（内容片段，由 layouts/app 或 layouts/guest 包裹）
 *
 * 数据：brand / route / isLoggedIn
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

$homeUrl = ($isLoggedIn ?? false) ? route_url('dashboard') : url('index.php');
?>

<section class="card">
    <div class="result-hero">
        <div class="tick" style="background:#f4f5f7;color:var(--ink-400)">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M9.5 9.5l5 5M14.5 9.5l-5 5"></path>
            </svg>
        </div>
        <h2>页面不存在</h2>
        <p>您访问的路由 <span class="num"><?= e((string) ($route ?? '')) ?></span> 未在后台注册，可能已被移除或链接输入有误。</p>

        <div class="center-actions">
            <a class="btn btn-primary" href="<?= e($homeUrl) ?>"><?= ($isLoggedIn ?? false) ? '返回数据概览' : '前往登录' ?></a>
            <a class="btn btn-ghost" href="<?= e((string) $brand['site']) ?>" target="_blank" rel="noopener">访问官网</a>
        </div>
    </div>
</section>