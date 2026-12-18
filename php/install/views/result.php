<?php
/**
 * 第 4 步：安装结果
 *
 * @var array<string, mixed> $result
 * @var string $adminUrl
 * @var string $loginUrl
 * @var bool $installed
 * @var array{site:string,company:string,product:string,app_name:string} $brand
 * @var string $installUrl
 * @var string $csrfToken
 */

$title = !empty($result['ok']) ? '安装完成' : '安装未完成';
$stepNo = 4;
$ok = !empty($result['ok']);
$logs = (array) ($result['logs'] ?? []);
$modeText = [
    'fresh' => '全新安装',
    'skip'  => '跳过安装（保留既有数据）',
    'force' => '强制重装（已备份）',
][(string) ($result['mode'] ?? 'fresh')] ?? '全新安装';

ob_start();
?>
<div class="head">
    <h1><?= $ok ? '安装完成' : '安装未完成' ?></h1>
    <p><?= $ok ? '数据表与超级管理员已就绪，可立即进入管理后台。' : '安装过程中遇到问题，请根据下方日志修复后重试。' ?></p>
</div>

<div class="body">
    <div class="result-hero">
        <div class="tick" style="<?= $ok ? '' : 'background:var(--danger-soft);color:var(--danger)' ?>"><?= $ok ? '✓' : '!' ?></div>
        <h2><?= $ok ? '部署完成，可以开始使用了' : '安装中止，请检查后重试' ?></h2>
        <p><?= e((string) ($result['message'] ?? '')) ?></p>
        <p style="margin-top:6px">处理方式：<?= e($modeText) ?><?= $ok ? ' · 共 ' . num(count((array) ($result['tables'] ?? []))) . ' 张数据表' : '' ?></p>
    </div>

    <?php if (!empty($result['backup'])): ?>
        <div class="alert ok" style="margin-bottom:14px">
            强制重装前的数据备份已保存：<code><?= e((string) $result['backup']) ?></code>
        </div>
    <?php endif; ?>

    <?php if ($ok && !empty($result['admin'])): ?>
        <div class="detail-grid" style="margin-bottom:16px">
            <div class="kv"><span>超级管理员 ID</span><strong><?= e((string) ($result['admin']['id'] ?? '1')) ?></strong></div>
            <div class="kv"><span>登录账号</span><strong><?= e((string) ($result['admin']['account'] ?? 'admin')) ?></strong></div>
            <?php if (!empty($result['seeded'])): ?>
                <div class="kv"><span>初始密码</span><strong>123456</strong></div>
            <?php else: ?>
                <div class="kv"><span>初始密码</span><strong>沿用既有密码</strong></div>
            <?php endif; ?>
            <div class="kv"><span>配置文件</span><strong>config/config.php</strong></div>
            <div class="kv"><span>安装锁</span><strong>install/install.lock</strong></div>
        </div>

        <?php if (!empty($result['seeded'])): ?>
            <div class="alert warn" style="margin-bottom:16px">
                请立即登录后台并修改默认密码 123456，避免被他人使用默认凭据登录。
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($logs !== []): ?>
        <div class="card" style="margin-bottom:16px">
            <strong style="font-size:13.5px">安装日志</strong>
            <div class="check-list" style="margin-top:10px">
                <?php foreach ($logs as $log): ?>
                    <?php
                    $status = (string) ($log['status'] ?? 'info');
                    $cls = in_array($status, ['ok'], true) ? 'pass' : (in_array($status, ['fail'], true) ? 'fail' : 'warn');
                    $ico = $status === 'ok' ? '✓' : ($status === 'fail' ? '✕' : '·');
                    ?>
                    <div class="check-item <?= $cls ?>">
                        <span class="s-ico"><?= $ico ?></span>
                        <span class="name" style="flex:1"><?= e((string) ($log['text'] ?? '')) ?></span>
                        <span class="val"><?= e((string) ($log['time'] ?? '')) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="center-actions" style="display:flex;gap:12px;flex-wrap:wrap;padding-top:4px">
        <?php if ($ok): ?>
            <a class="btn btn-primary" href="<?= e($loginUrl) ?>">进入后台</a>
            <a class="btn btn-ghost" href="<?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?>" target="_blank" rel="noopener noreferrer">APP 下载</a>
        <?php else: ?>
            <a class="btn btn-primary" href="<?= e($installUrl . '/index.php?step=2') ?>">返回数据库配置</a>
            <a class="btn btn-ghost" href="<?= e($installUrl . '/index.php?step=1') ?>">重新开始</a>
        <?php endif; ?>
    </div>

    <?php if ($ok): ?>
        <p style="margin-top:16px;font-size:12.5px;color:var(--ink-300)">
            安全提示：安装完成后请删除或重命名 install 目录，并确认 config/config.php 权限为 640。
            APP 下载与技术支持请访问
            <a href="<?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?>" target="_blank" rel="noopener noreferrer"><?= e($brand['download'] ?? 'https://im.ayjrw.cn/app.php') ?></a>。
        </p>
    <?php endif; ?>
</div>
<?php
$body = ob_get_clean();
require __DIR__ . '/layout.php';