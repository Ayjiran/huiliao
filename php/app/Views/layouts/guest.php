<?php
/**
 * 独立页布局（登录页 / 错误页）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 *
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 * @var string $content
 */
$pageTitle = $pageTitle ?? '管理后台';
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
<?= $content ?>
</body>
</html>