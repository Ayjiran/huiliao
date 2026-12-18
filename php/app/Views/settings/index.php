<?php

/**
 * 系统设置 · 消息通知邮箱 / SMTP / APNs
 *
 * 数据：mail / apns / mailReady / apnsReady / secret / users / pushTest
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var array<string,mixed> $mail */
/** @var array<string,mixed> $apns */
/** @var bool $mailReady */
/** @var bool $apnsReady */
/** @var string $secret */
/** @var array<int,array{id:int,account:string,nickname:string,device_token:string}> $users */
/** @var array<string,mixed>|null $pushTest */

$secureOptions = [
    'ssl'  => 'SSL（常用，端口 465）',
    'tls'  => 'STARTTLS（常用，端口 587）',
    'none' => '不加密（端口 25）',
];

$envOptions = [
    'development' => 'development（开发环境 / Xcode 直连）',
    'production'  => 'production（TestFlight / App Store）',
];
?>
<div class="page-head">
    <div>
        <h2>通知与推送</h2>
        <div class="desc">配置新消息的邮件提醒与苹果系统推送，保存后立即生效。</div>
    </div>
    <div class="spacer"></div>
    <div class="btn-row">
        <span class="badge <?= $mailReady ? 'ok' : 'muted' ?>">邮件 <?= $mailReady ? '已配置' : '未配置' ?></span>
        <span class="badge <?= $apnsReady ? 'ok' : 'muted' ?>">APNs <?= $apnsReady ? '已配置' : '未配置' ?></span>
    </div>
</div>

<div class="grid cols-2">
    <section class="card">
        <div class="card-head">
            <h3>邮件通知（SMTP）</h3>
            <span class="spacer"></span>
            <span class="small muted">接收方开启「邮箱接收新消息推送」后生效</span>
        </div>

        <form method="post" action="<?= e(route_url('settings.save')) ?>" data-once>
            <?= csrf_field() ?>

            <div class="form-grid">
                <div class="field">
                    <label>通知邮箱<span class="req">*</span></label>
                    <input class="input" type="email" name="mail_username" value="<?= e($mail['username']) ?>" placeholder="例如 notify@qq.com" maxlength="128" autocomplete="off">
                    <div class="hint">作为发件人邮箱，需与下方授权码对应。</div>
                </div>

                <div class="field">
                    <label>邮箱授权码<span class="req">*</span></label>
                    <input class="input" type="password" name="mail_password" value="<?= e($mail['password']) ?>" placeholder="SMTP 授权码（非登录密码）" maxlength="128" autocomplete="new-password">
                    <div class="hint">QQ 邮箱 / 163 邮箱需在网页端开启 SMTP 服务后生成授权码。</div>
                </div>

                <div class="field">
                    <label>SMTP 服务器</label>
                    <input class="input" type="text" name="smtp_host" value="<?= e($mail['host']) ?>" placeholder="例如 smtp.qq.com" maxlength="128" autocomplete="off">
                </div>

                <div class="field">
                    <label>SMTP 端口</label>
                    <input class="input" type="number" name="smtp_port" value="<?= (int) $mail['port'] ?>" min="1" max="65535" placeholder="465">
                </div>

                <div class="field">
                    <label>加密方式</label>
                    <select class="select" name="smtp_secure">
                        <?php foreach ($secureOptions as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= selected($mail['secure'], $value) ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label>发件人显示名</label>
                    <input class="input" type="text" name="mail_from_name" value="<?= e($mail['from_name']) ?>" placeholder="例如 幻隐即时通讯" maxlength="64" autocomplete="off">
                </div>
            </div>

            <div class="field">
                <label>苹果推送 Bundle ID</label>
                <input class="input" type="text" name="apns_bundle_id" value="<?= e($apns['bundle_id']) ?>" maxlength="128" autocomplete="off">
                <div class="hint">需与 iOS 工程中的 Bundle Identifier 一致，当前默认 com.huanyin.huiliao。</div>
            </div>

            <div class="field">
                <label>推送环境</label>
                <select class="select" name="apns_env">
                    <?php foreach ($envOptions as $value => $label): ?>
                        <option value="<?= e($value) ?>"<?= selected($apns['env'], $value) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">Xcode 直接运行时选 development；上架或 TestFlight 选 production。</div>
            </div>

            <div class="field">
                <label>通知接口密钥</label>
                <input class="input" type="text" name="notify_secret" value="<?= e($secret) ?>" maxlength="64" placeholder="可选，留空则不校验" autocomplete="off">
                <div class="hint">填写后需在 Go 服务设置同名环境变量 IM_NOTIFY_SECRET，否则通知接口将拒绝请求。</div>
            </div>

            <div class="btn-row mt-16">
                <button type="submit" class="btn btn-primary">保存设置</button>
            </div>
        </form>
    </section>

    <section class="card">
        <div class="card-head">
            <h3>苹果推送（APNs）</h3>
            <span class="spacer"></span>
            <span class="badge <?= $apns['key_exists'] ? 'ok' : 'danger' ?>"><?= $apns['key_exists'] ? '私钥已就位' : '缺少私钥文件' ?></span>
        </div>

        <div class="kv">
            <div class="k">私钥文件</div>
            <div class="v"><span class="num"><?= e($apns['key_path']) ?></span></div>

            <div class="k">Key ID</div>
            <div class="v"><span class="num"><?= e($apns['key_id']) ?></span></div>

            <div class="k">Team ID</div>
            <div class="v"><span class="num"><?= e($apns['team_id']) ?></span></div>

            <div class="k">Bundle ID</div>
            <div class="v"><span class="num"><?= e($apns['bundle_id']) ?></span></div>

            <div class="k">推送环境</div>
            <div class="v"><?= e($apns['env']) ?></div>
        </div>

        <?php if (!$apns['key_exists']): ?>
            <div class="alert danger">未找到 AuthKey_*.p8 私钥文件，请上传到站点根目录（与 index.php 同级）。</div>
        <?php endif; ?>

        <div class="alert info">
            推送链路：客户端登录后上报 APNs 设备令牌 → Go 服务收到消息后调用
            <span class="num">api/notify/push.php</span> → 苹果推送服务器投递系统通知。
            邮件为可选叠加层，仅在接收方开启「邮箱接收新消息推送」时发送。
        </div>

        <form method="post" action="<?= e(route_url('settings.testMail')) ?>" data-once>
            <?= csrf_field() ?>
            <div class="field">
                <label>测试邮件收件人</label>
                <input class="input" type="email" name="to" value="<?= e($mail['username']) ?>" placeholder="留空则发送到通知邮箱" maxlength="128" autocomplete="off">
                <div class="hint">点击下方按钮将使用当前已保存的 SMTP 参数发送一封测试邮件。</div>
            </div>
            <div class="btn-row mt-16">
                <button type="submit" class="btn btn-sm">发送测试邮件</button>
            </div>
        </form>

        <div class="hr mt-24"></div>

        <h3 class="mt-24">测试苹果推送</h3>
        <div class="small muted mt-8">选择一个已登录过 iOS 客户端的账号，向它的设备令牌发送一条真实系统通知。</div>

        <form method="post" action="<?= e(route_url('settings.testPush')) ?>" data-once class="mt-16">
            <?= csrf_field() ?>
            <div class="field">
                <label>接收账号<span class="req">*</span></label>
                <select class="select" name="user_id" required>
                    <option value="0">请选择接收账号</option>
                    <?php foreach ($users as $user): ?>
                        <?php
                        $hasToken = $user['device_token'] !== '';
                        $label = '#' . $user['id'] . ' · ' . ($user['nickname'] !== '' ? $user['nickname'] : $user['account'])
                            . '（' . $user['account'] . '）'
                            . ($hasToken ? ' · 已绑定令牌' : ' · 未绑定令牌');
                        ?>
                        <option value="<?= (int) $user['id'] ?>"><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="hint">
                    共 <?= count($users) ?> 个账号，仅已绑定令牌的账号能收到推送。
                    账号需先在 iOS 设备上登录一次，App 才会把设备令牌写入 users 表。
                </div>
            </div>

            <div class="field">
                <label>通知标题</label>
                <input class="input" type="text" name="title" value="幻隐即时通讯 · 推送测试" maxlength="64" autocomplete="off">
            </div>

            <div class="field">
                <label>通知内容</label>
                <input class="input" type="text" name="body" value="" placeholder="留空则使用默认测试文案" maxlength="200" autocomplete="off">
            </div>

            <div class="btn-row mt-16">
                <button type="submit" class="btn btn-primary btn-sm">发送测试推送</button>
            </div>
        </form>

        <?php if (is_array($pushTest)): ?>
            <div id="push-test-result" class="mt-24">
                <h3>最近一次推送结果</h3>

                <div class="alert <?= !empty($pushTest['ok']) ? 'ok' : 'danger' ?> mt-16">
                    <span class="ico">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16.2v.2"/></svg>
                    </span>
                    <div>
                        接收账号：<strong><?= e((string) ($pushTest['target']['nickname'] ?? '') ?: (string) ($pushTest['target']['account'] ?? '')) ?></strong>
                        （ID <?= (int) ($pushTest['target']['id'] ?? 0) ?>）<br>
                        苹果返回状态码：<span class="num"><?= (int) ($pushTest['status'] ?? 0) ?></span>
                        · 结果：<?= !empty($pushTest['ok']) ? '推送成功（HTTP 200）' : '推送失败' ?>
                        <?php if (!empty($pushTest['reason'])): ?>
                            <br>失败原因：<span class="num"><?= e((string) $pushTest['reason']) ?></span>
                        <?php endif; ?>
                        <br>发送时间：<?= e((string) ($pushTest['time'] ?? '')) ?>
                    </div>
                </div>

                <div class="kv">
                    <div class="k">请求地址</div>
                    <div class="v"><span class="num"><?= e((string) ($pushTest['request']['host'] ?? '')) ?><?= e((string) ($pushTest['request']['path'] ?? '')) ?></span></div>

                    <div class="k">推送环境</div>
                    <div class="v"><span class="num"><?= e((string) ($pushTest['request']['env'] ?? '')) ?></span></div>

                    <div class="k">apns-topic</div>
                    <div class="v"><span class="num"><?= e((string) ($pushTest['request']['apns-topic'] ?? '')) ?></span></div>
                </div>

                <div class="field mt-16">
                    <label>苹果返回原始 JSON</label>
                    <pre class="mono json-box"><?php
                        $rawBody = (string) ($pushTest['body'] ?? '');
                        if ($rawBody === '') {
                            echo '（苹果返回 200 且无响应体，表示投递成功）';
                        } else {
                            $pretty = json_decode($rawBody, true);
                            echo e($pretty !== null
                                ? (string) json_encode($pretty, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                                : $rawBody);
                        }
                    ?></pre>
                </div>

                <div class="field">
                    <label>本次请求体（客户端提交给苹果的内容）</label>
                    <pre class="mono json-box"><?= e((string) json_encode($pushTest['request']['payload'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>