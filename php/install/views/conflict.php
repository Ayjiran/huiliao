<?php
/**
 * 第 3 步：id=1 已存在时的冲突处理
 *
 * @var array<string, string> $values
 * @var array<string, mixed> $test
 * @var array<string, string> $errors
 * @var string $installUrl
 * @var string $csrfToken
 */

$title = '账号冲突处理';
$stepNo = 3;
$errors = $errors ?? [];
$counts = (array) ($test['counts'] ?? []);
$backupTip = 'storage/backups/ 目录';

ob_start();
?>
<div class="head">
    <h1>检测到已存在的超级管理员</h1>
    <p>数据库中已存在 users 表且包含 id=1 的账号，请选择保留既有数据或强制重装。</p>
</div>

<div class="body">
    <?php if ($errors !== []): ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= e((string) $error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="detail-grid" style="margin-bottom:18px">
        <div class="kv"><span>目标数据库</span><strong><?= e((string) $values['name']) ?></strong></div>
        <div class="kv"><span>连接地址</span><strong><?= e($values['host'] . ':' . $values['port']) ?></strong></div>
        <div class="kv"><span>既有账号</span><strong><?= e((string) ($test['admin_account'] ?? '')) ?><?= !empty($test['admin_nick']) ? '（' . e((string) $test['admin_nick']) . '）' : '' ?></strong></div>
        <div class="kv"><span>业务数据表</span><strong><?= num(count((array) ($test['exists_tables'] ?? []))) ?> 张已存在</strong></div>
    </div>

    <?php if ($counts !== []): ?>
        <div class="card" style="margin-bottom:18px">
            <strong style="font-size:13.5px">既有数据概况</strong>
            <div class="detail-grid" style="margin-top:10px">
                <?php foreach ($counts as $table => $count): ?>
                    <div class="kv"><span><?= e((string) $table) ?></span><strong><?= num((int) $count) ?> 条</strong></div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card" style="margin-bottom:16px">
        <div class="meta-row" style="display:flex;gap:10px;align-items:center">
            <span class="badge info">选项一</span>
            <strong style="font-size:13.5px">跳过安装（保留全部既有数据）</strong>
        </div>
        <p style="margin-top:10px;font-size:13px;color:var(--ink-300)">
            仅补建缺失的数据表与管理扩展表，不修改 users 表中已存在的任何记录，id=1 账号及其密码保持原样。
            适用于 Go 端已在运行、数据不可丢失的场景。
        </p>
        <form method="post" action="<?= e($installUrl . '/index.php?step=3') ?>" style="margin-top:14px">
            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="conflict">
            <input type="hidden" name="mode" value="skip">
            <button type="submit" class="btn btn-primary">跳过安装，保留数据</button>
        </form>
    </div>

    <div class="card" style="margin-bottom:6px">
        <div class="meta-row" style="display:flex;gap:10px;align-items:center">
            <span class="badge danger">选项二</span>
            <strong style="font-size:13.5px">强制重装（清空既有业务数据）</strong>
        </div>
        <p style="margin-top:10px;font-size:13px;color:var(--ink-300)">
            将先导出全部既有表数据为 SQL 备份至 <?= e($backupTip) ?>，随后删除本项目定义的数据表并重新建表，
            并把 id=1 重置为默认账号 admin / 123456。此操作不可撤销，请谨慎选择。
        </p>
        <form method="post" action="<?= e($installUrl . '/index.php?step=3') ?>" style="margin-top:14px" autocomplete="off">
            <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="conflict">
            <input type="hidden" name="mode" value="force">
            <div class="field" style="max-width:320px">
                <label for="confirm">输入 REINSTALL 确认重装</label>
                <input class="input" type="text" id="confirm" name="confirm" placeholder="REINSTALL" required>
            </div>
            <button type="submit" class="btn btn-danger" style="margin-top:12px">强制重装并重置数据</button>
        </form>
    </div>
</div>
<?php
$body = ob_get_clean();
require __DIR__ . '/layout.php';
