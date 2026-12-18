<?php
/**
 * 已安装提示页（检测到 install/install.lock）
 *
 * @var array<string, mixed> $lockInfo
 * @var array<string, string> $errors
 * @var string $adminUrl
 * @var string $loginUrl
 * @var string $installUrl
 * @var string $csrfToken
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 */

$title = '系统已安装';
$stepNo = 0;
$errors = $errors ?? [];
$lockInfo = (array) ($lockInfo ?? []);

ob_start();
?>
<div class="head">
    <h1>系统已完成安装</h1>
    <p>检测到 install/install.lock 安装锁，安装向导已停用，避免误操作覆盖既有数据。</p>
</div>

<div class="body">
    <?php if ($errors !== []): ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= e((string) $error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="result-hero">
        <div class="tick">✓</div>
        <h2>已安装 <?= e((string) ($brand['app_name'])) ?></h2>
        <p>如需重新初始化，请先确认数据已备份，再通过下方入口重新执行安装向导。</p>
    </div>

    <?php if ($lockInfo !== []): ?>
        <div class="detail-grid" style="margin-bottom:16px">
            <div class="kv"><span>安装时间</span><strong><?= e(fmt_dt((string) ($lockInfo['installed_at'] ?? ''), 'Y-m-d H:i')) ?></strong></div>
            <div class="kv"><span>超级管理员</span><strong>id=<?= e((string) ($lockInfo['super_admin_id'] ?? '1')) ?> / <?= e((string) ($lockInfo['super_admin'] ?? 'admin')) ?></strong></div>
            <div class="kv"><span>数据库</span><strong><?= e((string) ($lockInfo['database'] ?? '')) ?> @ <?= e((string) ($lockInfo['db_host'] ?? '')) ?>:<?= e((string) ($lockInfo['db_port'] ?? '')) ?></strong></div>
            <div class="kv"><span>数据表数量</span><strong><?= num((int) ($lockInfo['tables'] ?? 0)) ?></strong></div>
            <div class="kv"><span>PHP 版本</span><strong><?= e((string) ($lockInfo['php'] ?? PHP_VERSION)) ?></strong></div>
        </div>
    <?php endif; ?>

    <div class="center-actions" style="display:flex;gap:12px;flex-wrap:wrap;margin-bottom:18px">
        <a class="btn btn-primary" href="<?= e($loginUrl) ?>">进入后台</a>
        <a class="btn btn-ghost" href="<?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?>" target="_blank" rel="noopener noreferrer">APP 下载</a>
    </div>

    <div class="card">
        <div class="meta-row" style="display:flex;gap:10px;align-items:center">
            <span class="badge danger">危险操作</span>
            <strong style="font-size:13.5px">重新执行安装向导</strong>
        </div>
        <p style="margin-top:10px;font-size:13px;color:var(--ink-300)">
            将会删除 install/install.lock 与既有安装结果，恢复到未安装状态。数据库中的业务数据不会被自动删除，
            重新安装时如遇 id=1 冲突可再次选择“跳过”或“强制重装（含备份）”。
        </p>
        <form method="post" action="<?= e($installUrl . '/index.php?step=1') ?>" style="margin-top:14px" autocomplete="off">
            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="unlock">
            <div class="field" style="max-width:320px">
                <label for="confirm">输入 REINSTALL 确认解锁</label>
                <input class="input" type="text" id="confirm" name="confirm" placeholder="REINSTALL" required>
            </div>
            <button type="submit" class="btn btn-danger" style="margin-top:12px">解锁并重新安装</button>
        </form>
    </div>

    <p style="margin-top:16px;font-size:12.5px;color:var(--ink-300)">
        技术支持与 APP 下载：<a href="<?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?>" target="_blank" rel="noopener noreferrer"><?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?></a>
        · <?= e($brand['company']) ?>
    </p>
</div>
<?php
$body = ob_get_clean();
require __DIR__ . '/layout.php';