<?php
/**
 * 第 2 步：数据库配置与连通性检测
 *
 * @var array<string, string> $values
 * @var array<string, string> $errors
 * @var array<string, mixed>|null $test
 * @var string $installUrl
 * @var string $csrfToken
 * @var string $consent
 */

$title = '数据库配置';
$stepNo = 2;
$errors = $errors ?? [];
$test = is_array($test ?? null) ? $test : null;
$fieldError = static function (string $key) use ($errors): string {
    return isset($errors[$key]) ? ' style="border-color:var(--danger)"' : '';
};

ob_start();
?>
<div class="head">
    <h1>数据库配置</h1>
    <p>请填写 MySQL 连接信息。提交前会先做连通性检测，检测通过后才写入配置并执行建表。</p>
</div>

<div class="body">
    <?php if ($errors !== []): ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= e((string) $error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if ($test !== null): ?>
        <div class="card" style="margin-bottom:16px">
            <div class="meta-row" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                <span class="badge <?= $test['ok'] ? 'ok' : 'danger' ?>"><?= $test['ok'] ? '连接成功' : '连接失败' ?></span>
                <strong style="font-size:13.5px"><?= e((string) $test['message']) ?></strong>
            </div>
            <?php if (!empty($test['detail'])): ?>
                <p style="margin-top:8px;font-size:12.5px;color:var(--ink-300);word-break:break-all"><?= e((string) $test['detail']) ?></p>
            <?php endif; ?>

            <?php if ($test['ok']): ?>
                <div class="detail-grid" style="margin-top:12px">
                    <div class="kv"><span>数据库</span><strong><?= e((string) $test['database']) ?></strong></div>
                    <div class="kv"><span>服务器</span><strong><?= e((string) $test['server_info']) ?></strong></div>
                    <div class="kv"><span>字符集</span><strong><?= e((string) ($test['charset'] !== '' ? $test['charset'] : '未知')) ?></strong></div>
                    <div class="kv"><span>已有表数量</span><strong><?= num(count((array) $test['tables'])) ?></strong></div>
                </div>

                <?php if ((array) $test['missing'] !== []): ?>
                    <p style="margin-top:12px;font-size:12.5px;color:var(--ink-300)">
                        待创建数据表（<?= num(count((array) $test['missing'])) ?> 张）：
                        <?= e(implode('、', (array) $test['missing'])) ?>
                    </p>
                <?php else: ?>
                    <p style="margin-top:12px;font-size:12.5px;color:var(--ok)">业务数据表结构已完整。</p>
                <?php endif; ?>

                <?php if (!empty($test['admin_exists'])): ?>
                    <div class="alert" style="margin-top:12px">
                        检测到已存在的 id=1 超级管理员「<?= e((string) $test['admin_account']) ?>」。
                        继续安装时您需要在下一步选择“跳过安装”或“强制重装”。
                    </div>
                <?php endif; ?>

                <?php if (!empty($test['counts'])): ?>
                    <p style="margin-top:10px;font-size:12.5px;color:var(--ink-300)">
                        现有数据量：
                        <?php $parts = []; ?>
                        <?php foreach ((array) $test['counts'] as $table => $count): ?>
                            <?php $parts[] = $table . ' ' . num((int) $count) . ' 条'; ?>
                        <?php endforeach; ?>
                        <?= e(implode(' · ', $parts)) ?>
                    </p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($installUrl . '/index.php?step=2') ?>" autocomplete="off">
        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">

        <div class="form-grid">
            <div class="field">
                <label for="host">数据库地址</label>
                <input class="input" type="text" id="host" name="host" value="<?= e($values['host']) ?>"
                       placeholder="127.0.0.1" required<?= $fieldError('host') ?>>
                <small style="color:var(--ink-300)">默认本机 127.0.0.1，远程填写服务器 IP 或域名。</small>
            </div>

            <div class="field">
                <label for="port">端口</label>
                <input class="input" type="number" id="port" name="port" value="<?= e($values['port']) ?>"
                       min="1" max="65535" step="1" placeholder="3306" required<?= $fieldError('port') ?>>
                <small style="color:var(--ink-300)">MySQL 默认 3306。</small>
            </div>

            <div class="field">
                <label for="name">数据库名称</label>
                <input class="input" type="text" id="name" name="name" value="<?= e($values['name']) ?>"
                       placeholder="hyim" required<?= $fieldError('name') ?>>
                <small style="color:var(--ink-300)">需提前在 MySQL 中创建，字符集建议 utf8mb4。</small>
            </div>

            <div class="field">
                <label for="user">数据库账号</label>
                <input class="input" type="text" id="user" name="user" value="<?= e($values['user']) ?>"
                       placeholder="root" required<?= $fieldError('user') ?>>
                <small style="color:var(--ink-300)">需具备该库的建表与读写权限。</small>
            </div>

            <div class="field">
                <label for="pass">数据库密码</label>
                <input class="input" type="password" id="pass" name="pass" value="<?= e($values['pass']) ?>"
                       placeholder="请输入数据库密码"<?= $fieldError('pass') ?>>
                <small style="color:var(--ink-300)">密码仅用于建立连接并写入 config/config.php，不会上传。</small>
            </div>

            <div class="field">
                <label for="prefix">表前缀（可选）</label>
                <input class="input" type="text" id="prefix" name="prefix" value="<?= e($values['prefix']) ?>"
                       placeholder="留空表示无前缀"<?= $fieldError('prefix') ?>>
                <small style="color:var(--ink-300)">如需与 Go 端共用同库，请保持留空。</small>
            </div>
        </div>

        <div class="foot" style="padding:20px 0 0;display:flex;gap:12px;align-items:center;flex-wrap:wrap">
            <a class="btn btn-ghost" href="<?= e($installUrl . '/index.php?step=1') ?>">返回上一步</a>
            <span class="spacer" style="flex:1"></span>
            <button type="submit" name="action" value="test" class="btn btn-ghost">检测连通性</button>
            <button type="submit" name="action" value="install" class="btn btn-primary">检测并开始安装</button>
        </div>
    </form>
</div>
<?php
$body = ob_get_clean();
require __DIR__ . '/layout.php';
