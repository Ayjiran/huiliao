<?php
/**
 * 第 1 步：聊天软件免责声明 + 环境自检
 *
 * @var array{company:string,site:string,app_name:string,product:string} $brand
 * @var array<int, array{label:string,ok:bool,required:bool,detail:string}> $requirements
 * @var bool $failed
 * @var array<string, string> $errors
 * @var string $consent
 * @var string $installUrl
 * @var string $csrfToken
 */

$title = '免责声明与环境检测';
$stepNo = 1;
$failed = (bool) ($failed ?? false);
$errors = $errors ?? [];
$consent = (string) ($consent ?? '');

ob_start();
?>
<div class="head">
    <h1>《聊天软件免责声明》</h1>
    <p>请先阅读并确认以下条款，勾选同意后方可进行环境检测与安装部署。</p>
</div>

<div class="body">
    <?php if ($errors !== []): ?>
        <div class="alert" role="alert">
            <?php foreach ($errors as $error): ?>
                <div><?= e((string) $error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="notice-box">
        <h4><?= e($brand['company']) ?> · <?= e($brand['product']) ?> 免责声明</h4>
        <p>本系统为即时通讯服务端管理后台，仅供合法合规的内部沟通、社群运营与客户服务等场景使用。安装、部署与使用本系统即表示您已充分理解并接受本声明全部条款。</p>

        <h5>一、合法合规使用</h5>
        <p>您承诺依照《中华人民共和国网络安全法》《数据安全法》《个人信息保护法》及相关法律法规运营本系统，不利用本系统从事任何违法违规活动，包括但不限于传播违法信息、实施诈骗、侵犯他人隐私或知识产权。</p>

        <h5>二、内容管理责任</h5>
        <p>您作为系统运营者，对平台内用户发布的消息、说说、图片等内容负有管理责任，应建立必要的审核与举报处置机制。本系统提供的撤回、屏蔽、封禁等功能仅为管理辅助工具，不替代运营者的法定管理义务。</p>

        <h5>三、数据与隐私</h5>
        <p>系统数据（含用户资料、聊天记录、说说与举报信息）存储于您自行提供的数据库与服务器中，数据的备份、加密、留存期限及访问权限由您自行负责。请勿在未取得用户同意的情况下收集与服务无关的个人信息。</p>

        <h5>四、账号与安全</h5>
        <p>安装完成后系统会初始化 id=1 的超级管理员账号（默认账号 admin、密码 123456）。您应在首次登录后立即修改密码，并妥善保管数据库与服务器访问凭据。因凭据泄露、弱口令或服务器被入侵造成的损失由运营者自行承担。</p>

        <h5>五、免责范围</h5>
        <p>本系统按“现状”提供，<?= e($brand['company']) ?> 不对因使用或无法使用本系统导致的间接损失、数据丢失、业务中断承担责任；亦不对用户自行修改源码、数据库结构或部署环境引发的故障承担责任。</p>

        <h5>六、技术支持与授权</h5>
        <p>如需技术支持、二次开发或商业授权，请通过官网 <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener noreferrer"><?= e($brand['site']) ?></a> 与我们联系。未经授权，不得移除系统内的品牌标识与版权信息。</p>

        <h5>七、条款变更</h5>
        <p>我们可能根据法律法规与产品迭代更新本声明，更新后的条款自发布之日起生效。继续使用本系统即视为接受更新后的条款。</p>

        <p class="sign"><?= e($brand['company']) ?> · <a href="<?= e($brand['site']) ?>" target="_blank" rel="noopener noreferrer"><?= e($brand['site']) ?></a></p>
    </div>

    <h4 style="margin:26px 0 12px;font-size:14.5px">运行环境自检</h4>
    <div class="check-list">
        <?php foreach ($requirements as $item): ?>
            <div class="check-item <?= $item['ok'] ? 'pass' : ($item['required'] ? 'fail' : 'warn') ?>">
                <span class="s-ico"><?= $item['ok'] ? '✓' : ($item['required'] ? '✕' : '!') ?></span>
                <span class="name"><?= e($item['label']) ?><?= $item['required'] ? '' : '（建议）' ?></span>
                <span class="val"><?= e($item['detail']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if ($failed): ?>
        <div class="alert" style="margin-top:14px">
            存在未通过的必须项，请按提示修复后刷新本页重新检测；环境未就绪时不允许继续安装。
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e($installUrl . '/index.php?step=1') ?>" style="margin-top:18px">
        <input type="hidden" name="_csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="consent">

        <div class="consent-bar">
            <label class="checkline">
                <input type="checkbox" name="agree" value="1" <?= $consent !== '' ? 'checked' : '' ?> <?= $failed ? '' : '' ?>>
                <span>我已阅读并同意上述《聊天软件免责声明》，承诺依法合规运营本系统，并自行承担数据与内容管理责任。</span>
            </label>
        </div>

        <div class="foot" style="padding:18px 0 0;display:flex;gap:12px;align-items:center">
            <a class="btn btn-ghost" href="<?= e($brand['site']) ?>" target="_blank" rel="noopener noreferrer">访问官网</a>
            <span class="spacer" style="flex:1"></span>
            <button type="submit" class="btn btn-primary" <?= $failed ? 'disabled' : '' ?>>同意并继续</button>
        </div>
    </form>
</div>
<?php
$body = ob_get_clean();
require __DIR__ . '/layout.php';