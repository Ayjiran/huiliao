<?php

/**
 * APNs 推送（HTTP/2 + JWT ES256）
 *
 * 使用后端根目录的 AuthKey_*.p8 私钥签发 Token，向苹果推送服务投递系统通知。
 * 配置项（config/config.php）：
 *  - notify.apns.key_path   私钥路径，默认 ROOT_DIR/AuthKey_GU2A9NWQC6.p8
 *  - notify.apns.key_id     私钥 ID（文件名中的 8 位字符）
 *  - notify.apns.team_id    开发者团队 ID
 *  - notify.apns.bundle_id  App Bundle ID，默认 com.huanyin.huiliao
 *  - notify.apns.env        development / production
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Support;

use App\Core\Config;

final class Apns
{
    private const DEVICE_HOST = 'https://api.development.push.apple.com';
    private const PROD_HOST  = 'https://api.push.apple.com';

    /** JWT 缓存（苹果要求 20~60 分钟刷新一次） */
    private static ?string $token = null;
    private static int $tokenExpireAt = 0;

    /**
     * @return array{key_path:string,key_id:string,team_id:string,bundle_id:string,env:string}
     */
    public static function settings(): array
    {
        return [
            'key_path'  => (string) Config::get('notify.apns.key_path', ROOT_DIR . '/AuthKey_GU2A9NWQC6.p8'),
            'key_id'    => (string) Config::get('notify.apns.key_id', 'GU2A9NWQC6'),
            'team_id'   => (string) Config::get('notify.apns.team_id', 'D46KD68937'),
            'bundle_id' => (string) Config::get('notify.apns.bundle_id', 'com.huanyin.huiliao'),
            'env'       => (string) Config::get('notify.apns.env', 'development'),
        ];
    }

    public static function isConfigured(): bool
    {
        $cfg = self::settings();

        return is_file($cfg['key_path'])
            && $cfg['key_id'] !== ''
            && $cfg['team_id'] !== ''
            && $cfg['bundle_id'] !== '';
    }

    /**
     * 发送一条通知
     *
     * @param array<string,mixed> $extra 附加业务字段（客户端可读取，如 peer_id / kind）
     * @return array{ok:bool,status:int,reason:string,body:string}
     */
    public static function send(string $deviceToken, string $title, string $body, array $extra = [], int $badge = 0): array
    {
        $deviceToken = preg_replace('/[^0-9a-zA-Z]/', '', $deviceToken) ?? '';

        if ($deviceToken === '') {
            return ['ok' => false, 'status' => 0, 'reason' => 'device_token 为空', 'body' => ''];
        }

        if (!self::isConfigured()) {
            return ['ok' => false, 'status' => 0, 'reason' => 'APNs 私钥或配置缺失', 'body' => ''];
        }

        if (!function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'reason' => '服务器缺少 curl 扩展', 'body' => ''];
        }

        try {
            $jwt = self::token();
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'reason' => 'JWT 签发失败：' . $e->getMessage(), 'body' => ''];
        }

        $cfg = self::settings();
        $host = $cfg['env'] === 'production' ? self::PROD_HOST : self::DEVICE_HOST;

        $payload = [
            'aps' => [
                'alert' => ['title' => $title, 'body' => $body],
                'sound' => 'default',
                'badge' => max(0, $badge),
                'mutable-content' => 1,
            ],
        ];

        if ($extra !== []) {
            $payload = array_merge($payload, $extra);
        }

        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($json === false) {
            return ['ok' => false, 'status' => 0, 'reason' => '通知内容编码失败', 'body' => ''];
        }

        $headers = [
            'authorization: bearer ' . $jwt,
            'apns-topic: ' . $cfg['bundle_id'],
            'apns-push-type: alert',
            'apns-priority: 10',
            'apns-expiration: 0',
            'content-type: application/json',
            'content-length: ' . strlen($json),
        ];

        $ch = curl_init($host . '/3/device/' . $deviceToken);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $json,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_2_0,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 6,
        ]);

        $response = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        $responseBody = is_string($response) ? $response : '';

        if ($status === 200) {
            return ['ok' => true, 'status' => 200, 'reason' => '', 'body' => $responseBody];
        }

        $reason = $error !== '' ? $error : (string) $responseBody;

        return ['ok' => false, 'status' => $status, 'reason' => $reason === '' ? '未知错误' : $reason, 'body' => $responseBody];
    }

    /**
     * 生成（或复用）JWT
     */
    private static function token(): string
    {
        if (self::$token !== null && time() < self::$tokenExpireAt) {
            return self::$token;
        }

        $cfg = self::settings();
        $key = @file_get_contents($cfg['key_path']);

        if (!is_string($key) || $key === '') {
            throw new \RuntimeException('无法读取 APNs 私钥文件：' . $cfg['key_path']);
        }

        $header = ['alg' => 'ES256', 'kid' => $cfg['key_id']];
        $claims = ['iss' => $cfg['team_id'], 'iat' => time()];

        $segments = self::b64(json_encode($header, JSON_UNESCAPED_SLASHES))
            . '.' . self::b64(json_encode($claims, JSON_UNESCAPED_SLASHES));

        $privateKey = openssl_pkey_get_private($key);

        if ($privateKey === false) {
            throw new \RuntimeException('APNs 私钥格式无效');
        }

        $derSignature = '';

        if (!openssl_sign($segments, $derSignature, $privateKey, OPENSSL_ALGO_SHA256)) {
            throw new \RuntimeException('签名失败');
        }

        $raw = self::derToRaw($derSignature);

        self::$token = $segments . '.' . self::b64($raw);
        self::$tokenExpireAt = time() + 3000;

        return self::$token;
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * DER 编码的 ECDSA 签名转成 JWT 需要的 r||s 定长 64 字节
     */
    private static function derToRaw(string $der): string
    {
        $offset = 0;
        $length = strlen($der);

        if ($length < 8 || $der[$offset] !== "\x30") {
            throw new \RuntimeException('签名格式异常');
        }

        $offset++;

        $seqLen = ord($der[$offset++]);

        if ($seqLen > 0x80) {
            $numBytes = $seqLen - 0x80;
            $seqLen = 0;

            for ($i = 0; $i < $numBytes; $i++) {
                $seqLen = ($seqLen << 8) | ord($der[$offset++]);
            }
        }

        if ($der[$offset] !== "\x02") {
            throw new \RuntimeException('签名格式异常（r）');
        }

        $offset++;
        $rLen = ord($der[$offset++]);
        $r = substr($der, $offset, $rLen);
        $offset += $rLen;

        if ($der[$offset] !== "\x02") {
            throw new \RuntimeException('签名格式异常（s）');
        }

        $offset++;
        $sLen = ord($der[$offset++]);
        $s = substr($der, $offset, $sLen);

        return str_pad(ltrim($r, "\x00"), 32, "\x00", STR_PAD_LEFT)
            . str_pad(ltrim($s, "\x00"), 32, "\x00", STR_PAD_LEFT);
    }
}