<?php

/**
 * 系统设置
 *
 * 配置项落盘到 config/config.php 的 notify 段：
 *  - mail.*   通知邮箱 / 授权码 / SMTP 服务器 / SMTP 端口
 *  - apns.*   苹果推送私钥、Team ID、Bundle ID、环境
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Audit;
use App\Core\Config;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Core\Session;
use App\Support\Apns;
use App\Support\Mailer;
use Throwable;

final class SettingsController extends Controller
{
    public function index(): void
    {
        $mail = Mailer::settings();
        $apns = Apns::settings();

        $pushTest = Session::get('settings_push_test');
        Session::forget('settings_push_test');

        $this->view('settings/index', [
            'pageTitle'    => '系统设置',
            'pageSubtitle' => '消息通知邮箱与苹果推送（APNs）参数',
            'mail'         => [
                'host'      => $mail['host'],
                'port'      => $mail['port'],
                'secure'    => $mail['secure'],
                'username'  => $mail['username'],
                'password'  => $mail['password'],
                'from_name' => $mail['from_name'],
            ],
            'apns'         => [
                'key_path'  => $apns['key_path'],
                'key_id'    => $apns['key_id'],
                'team_id'   => $apns['team_id'],
                'bundle_id' => $apns['bundle_id'],
                'env'       => $apns['env'],
                'key_exists' => is_file($apns['key_path']),
            ],
            'mailReady'    => Mailer::isConfigured(),
            'apnsReady'    => Apns::isConfigured(),
            'secret'       => (string) Config::get('notify.push_secret', ''),
            'users'        => $this->pushTargets(),
            'pushTest'     => is_array($pushTest) ? $pushTest : null,
        ]);
    }

    /**
     * 推送测试可选账号列表（含设备令牌绑定状态）
     *
     * @return array<int,array{id:int,account:string,nickname:string,device_token:string}>
     */
    private function pushTargets(): array
    {
        try {
            $rows = Database::fetchAll(
                'SELECT `id`, `account`, `nickname`, `device_token` FROM `users` ORDER BY `id` DESC LIMIT 2000'
            );
        } catch (Throwable $e) {
            // 老库可能还没有 device_token 列
            $rows = Database::fetchAll('SELECT `id`, `account`, `nickname` FROM `users` ORDER BY `id` DESC LIMIT 2000');

            foreach ($rows as $index => $row) {
                $rows[$index]['device_token'] = '';
            }
        }

        $result = [];

        foreach ($rows as $row) {
            $result[] = [
                'id'           => (int) ($row['id'] ?? 0),
                'account'      => (string) ($row['account'] ?? ''),
                'nickname'     => (string) ($row['nickname'] ?? ''),
                'device_token' => (string) ($row['device_token'] ?? ''),
            ];
        }

        return $result;
    }

    public function save(): void
    {
        $this->requirePost();

        $host = Request::str('smtp_host', '', 128, true);
        $port = Request::int('smtp_port', 465, 1, 65535, true);
        $secure = Request::str('smtp_secure', 'ssl', 8, true);
        $username = Request::str('mail_username', '', 128, true);
        $password = Request::str('mail_password', '', 128, true);
        $fromName = Request::str('mail_from_name', '', 64, true);
        $bundleId = Request::str('apns_bundle_id', 'com.huanyin.huiliao', 128, true);
        $env = Request::str('apns_env', 'development', 16, true);
        $secret = Request::str('notify_secret', '', 64, true);

        if ($host !== '' && filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            $this->redirect(route_url('settings.index'), 'SMTP 服务器地址格式不正确。', 'danger');
        }

        if ($username !== '' && filter_var($username, FILTER_VALIDATE_EMAIL) === false) {
            $this->redirect(route_url('settings.index'), '通知邮箱格式不正确。', 'danger');
        }

        if (!in_array($secure, ['ssl', 'tls', 'none'], true)) {
            $secure = 'ssl';
        }

        if (!in_array($env, ['development', 'production'], true)) {
            $env = 'development';
        }

        try {
            Config::save([
                'notify' => [
                    'mail' => [
                        'host'      => $host,
                        'port'      => $port,
                        'secure'    => $secure,
                        'username'  => $username,
                        'password'  => $password,
                        'from_name' => $fromName,
                    ],
                    'apns' => [
                        'bundle_id' => $bundleId !== '' ? $bundleId : 'com.huanyin.huiliao',
                        'env'       => $env,
                    ],
                    'push_secret' => $secret,
                ],
            ]);
        } catch (\Throwable $e) {
            $this->redirect(route_url('settings.index'), '保存失败：' . $e->getMessage(), 'danger');
        }

        Audit::log('settings_save', '保存系统设置', 'config', 0, [
            'smtp_host' => $host,
            'smtp_port' => $port,
            'smtp_secure' => $secure,
            'mail_username' => $username,
            'apns_bundle_id' => $bundleId,
            'apns_env' => $env,
            'notify_secret' => $secret !== '' ? '已设置' : '未设置',
        ]);

        $this->redirect(route_url('settings.index'), '系统设置已保存。');
    }

    /**
     * 发送测试邮件，验证 SMTP 参数是否可用
     */
    public function testMail(): void
    {
        $this->requirePost();

        $to = Request::str('to', '', 128, true);

        if ($to === '') {
            $to = Mailer::settings()['username'];
        }

        $result = Mailer::send($to, '【幻隐即时通讯】邮件通知测试', "这是一封来自幻隐即时通讯后台的测试邮件。\n\n发送时间：" . date('Y-m-d H:i:s'));

        Audit::log('settings_test_mail', '测试邮件通知', 'config', 0, [
            'to' => $to,
            'ok' => $result['ok'],
            'reason' => $result['reason'],
        ]);

        if (!$result['ok']) {
            $this->redirect(route_url('settings.index'), '测试邮件发送失败：' . $result['reason'], 'danger');
        }

        $this->redirect(route_url('settings.index'), '测试邮件已发送到 ' . $to . '，请查收。');
    }

    /**
     * 向指定账号发送一条苹果推送测试，并回显苹果返回的原始 JSON
     */
    public function testPush(): void
    {
        $this->requirePost();

        $userId = Request::int('user_id', 0, 0, PHP_INT_MAX, true);
        $title = Request::str('title', '幻隐即时通讯 · 推送测试', 64, true);
        $body = Request::str('body', '', 200, true);

        if ($title === '') {
            $title = '幻隐即时通讯 · 推送测试';
        }

        if ($body === '') {
            $body = '这是一条来自后台的苹果推送测试消息，收到即代表推送链路正常。';
        }

        if ($userId <= 0) {
            $this->redirect(route_url('settings.index'), '请选择一个接收账号后再发送测试推送。', 'danger');
        }

        try {
            $user = Database::fetch(
                'SELECT `id`, `account`, `nickname`, `device_token` FROM `users` WHERE `id` = :id LIMIT 1',
                ['id' => $userId]
            );
        } catch (Throwable $e) {
            $user = Database::fetch(
                'SELECT `id`, `account`, `nickname` FROM `users` WHERE `id` = :id LIMIT 1',
                ['id' => $userId]
            );

            if (is_array($user)) {
                $user['device_token'] = '';
            }
        }

        if ($user === null) {
            $this->redirect(route_url('settings.index'), '接收账号不存在，请刷新后重试。', 'danger');
        }

        $deviceToken = trim((string) ($user['device_token'] ?? ''));

        if ($deviceToken === '') {
            $this->redirect(
                route_url('settings.index'),
                '账号「' . ($user['nickname'] ?: $user['account']) . '」尚未绑定 APNs 设备令牌，请先在该账号的 iOS 设备上登录一次。',
                'danger'
            );
        }

        $cfg = Apns::settings();
        $host = $cfg['env'] === 'production' ? 'https://api.push.apple.com' : 'https://api.development.push.apple.com';

        $result = Apns::send($deviceToken, $title, $body, [
            'kind'      => 'test',
            'test'      => 1,
            'to_user_id' => $userId,
        ]);

        $responseBody = (string) ($result['body'] ?? '');
        $decoded = null;

        if ($responseBody !== '') {
            $decoded = json_decode($responseBody, true);
        }

        $payload = [
            'ok'      => (bool) $result['ok'],
            'status'  => (int) $result['status'],
            'reason'  => (string) $result['reason'],
            'body'    => $responseBody,
            'decoded' => $decoded,
            'request' => [
                'host'       => $host,
                'method'     => 'POST',
                'path'       => '/3/device/' . $deviceToken,
                'apns-topic' => $cfg['bundle_id'],
                'env'        => $cfg['env'],
                'payload'    => [
                    'aps' => [
                        'alert' => ['title' => $title, 'body' => $body],
                        'sound' => 'default',
                    ],
                    'kind' => 'test',
                ],
            ],
            'target'  => [
                'id'       => (int) $user['id'],
                'account'  => (string) $user['account'],
                'nickname' => (string) $user['nickname'],
            ],
            'time'    => date('Y-m-d H:i:s'),
        ];

        Session::set('settings_push_test', $payload);

        Audit::log('settings_test_push', '测试苹果推送', 'user', (int) $user['id'], [
            'account'  => (string) $user['account'],
            'ok'       => (bool) $result['ok'],
            'status'   => (int) $result['status'],
            'reason'   => (string) $result['reason'],
            'env'      => $cfg['env'],
        ]);

        $this->redirect(
            route_url('settings.index') . '#push-test-result',
            $result['ok'] ? '测试推送已提交给苹果服务器，请查看返回 JSON。' : '测试推送失败，请查看返回 JSON。',
            $result['ok'] ? 'ok' : 'danger'
        );
    }
}