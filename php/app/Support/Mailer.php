<?php

/**
 * SMTP 邮件发送（无第三方依赖，直接 socket 对话）
 *
 * 配置项（config/config.php 的 notify.mail 段）：
 *  - host       SMTP 服务器，如 smtp.qq.com
 *  - port       SMTP 端口，465（SSL）/ 587（STARTTLS）
 *  - secure     ssl / tls / none
 *  - username   发件邮箱
 *  - password   邮箱授权码
 *  - from_name  发件人显示名
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Support;

use App\Core\Config;

final class Mailer
{
    /**
     * @return array{host:string,port:int,secure:string,username:string,password:string,from_name:string}
     */
    public static function settings(): array
    {
        return [
            'host'      => (string) Config::get('notify.mail.host', ''),
            'port'      => (int) Config::get('notify.mail.port', 465),
            'secure'    => strtolower((string) Config::get('notify.mail.secure', 'ssl')),
            'username'  => (string) Config::get('notify.mail.username', ''),
            'password'  => (string) Config::get('notify.mail.password', ''),
            'from_name' => (string) Config::get('notify.mail.from_name', ''),
        ];
    }

    public static function isConfigured(): bool
    {
        $cfg = self::settings();

        return $cfg['host'] !== '' && $cfg['username'] !== '' && $cfg['password'] !== '';
    }

    /**
     * 发送纯文本邮件
     *
     * @return array{ok:bool,reason:string}
     */
    public static function send(string $to, string $subject, string $body): array
    {
        $to = trim($to);

        if ($to === '' || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return ['ok' => false, 'reason' => '收件邮箱无效'];
        }

        if (!self::isConfigured()) {
            return ['ok' => false, 'reason' => 'SMTP 未配置'];
        }

        $cfg = self::settings();
        $fromName = $cfg['from_name'] !== '' ? $cfg['from_name'] : $cfg['username'];

        $remote = ($cfg['secure'] === 'ssl' ? 'ssl://' : '') . $cfg['host'] . ':' . $cfg['port'];
        $context = stream_context_create([
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true],
        ]);

        $socket = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);

        if (!is_resource($socket)) {
            return ['ok' => false, 'reason' => 'SMTP 连接失败：' . $errstr];
        }

        stream_set_timeout($socket, 12);

        try {
            self::expect($socket, '220');

            $host = (string) parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST);
            $helo = $host !== '' ? $host : 'localhost';

            self::command($socket, 'EHLO ' . $helo, '250');

            if ($cfg['secure'] === 'tls') {
                self::command($socket, 'STARTTLS', '220');
                $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;

                if (!@stream_socket_enable_crypto($socket, true, $crypto)) {
                    throw new \RuntimeException('STARTTLS 握手失败');
                }

                self::command($socket, 'EHLO ' . $helo, '250');
            }

            self::command($socket, 'AUTH LOGIN', '334');
            self::command($socket, base64_encode($cfg['username']), '334');
            self::command($socket, base64_encode($cfg['password']), '235');

            self::command($socket, 'MAIL FROM:<' . $cfg['username'] . '>', '250');
            self::command($socket, 'RCPT TO:<' . $to . '>', '250');
            self::command($socket, 'DATA', '354');

            $headers = [
                'From: =?UTF-8?B?' . base64_encode($fromName) . '?= <' . $cfg['username'] . '>',
                'To: <' . $to . '>',
                'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                'Date: ' . date('r'),
                'Message-ID: <' . bin2hex(random_bytes(8)) . '@' . $helo . '>',
            ];

            $data = implode("\r\n", $headers)
                . "\r\n\r\n"
                . chunk_split(base64_encode($body), 76, "\r\n")
                . "\r\n.";

            self::command($socket, $data, '250');
            self::command($socket, 'QUIT', '221');

            fclose($socket);

            return ['ok' => true, 'reason' => ''];
        } catch (\Throwable $e) {
            @fclose($socket);

            return ['ok' => false, 'reason' => $e->getMessage()];
        }
    }

    /**
     * @param resource $socket
     */
    private static function expect($socket, string $code): string
    {
        $response = '';

        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;

            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }

        if (strncmp($response, $code, 3) !== 0) {
            throw new \RuntimeException('SMTP 响应异常：' . trim($response));
        }

        return $response;
    }

    /**
     * @param resource $socket
     */
    private static function command($socket, string $command, string $code): string
    {
        fwrite($socket, $command . "\r\n");

        return self::expect($socket, $code);
    }
}