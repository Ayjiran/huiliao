<?php
/**
 * 安装向导布局
 *
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 * @var string $title
 * @var string $body
 * @var int $stepNo
 * @var string $rootUrl
 * @var string $installUrl
 */

$stepNo = (int) ($stepNo ?? 1);
$title = (string) ($title ?? '安装向导');

$steps = [
    1 => '免责声明',
    2 => '数据库配置',
    3 => '冲突处理',
    4 => '安装完成',
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($title) ?> · <?= e($brand['app_name']) ?></title>
    <link rel="stylesheet" href="<?= e($rootUrl . '/assets/css/app.css') ?>">
    <script src="<?= e($rootUrl . '/assets/js/app.js') ?>" defer></script>
</head>
<body>
<div class="wizard">
    <header class="wizard-top">
        <strong style="font-size:15px;letter-spacing:.2px"><?= e($brand['product']) ?> · 安装向导</strong>
        <div class="top-meta">
            <span><?= e($brand['company']) ?></span>
            <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener noreferrer"><?= e(preg_replace('#^https?://#', '', $brand['site'])) ?></a>
        </div>
    </header>

    <main class="wizard-body">
        <?php if ($stepNo >= 1 && $stepNo <= 4): ?>
            <div class="steps">
                <?php foreach ($steps as $no => $label): ?>
                    <div class="step<?= $no === $stepNo ? ' active' : ($no < $stepNo ? ' done' : '') ?>">
                        <span class="idx"><?= $no < $stepNo ? '✓' : $no ?></span><?= e($label) ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <section class="wizard-card">
            <?= $body ?>
        </section>

        <p class="center-actions" style="margin-top:18px;font-size:12.5px;color:var(--ink-300)">
            © <?= date('Y') ?> <?= e($brand['company']) ?> ·
            <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener noreferrer"><?= e($brand['site']) ?></a>
        </p>
    </main>
</div>
</body>
</html>
