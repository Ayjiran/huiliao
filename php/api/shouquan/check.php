<?php

/**
 * 授权接口 · 读取授权状态（供客户端登录前校验）
 *
 * 请求方式：GET / POST
 * 参数：
 *  - website  当前服务商网址（域名或完整地址，必填）
 *
 * 响应：{"code":0,"msg":"...","data":{"website":"...","authorized":true,"authorized_at":"...","expires_in":3}}
 * authorized = false 表示未登记或授权已过期。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Request;
use App\Core\Shouquan;

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

/**
 * 统一 JSON 输出
 *
 * @param array<string,mixed> $data
 */
$respond = static function (int $code, string $msg, array $data = []): void {
    echo json_encode(
        ['code' => $code, 'msg' => $msg, 'data' => $data],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
};

$website = Request::str('website', '', 255);

if ($website === '' && Request::isPost()) {
    $raw = (string) file_get_contents('php://input');
    $decoded = $raw === '' ? null : json_decode($raw, true);

    if (is_array($decoded) && isset($decoded['website']) && is_scalar($decoded['website'])) {
        $website = (string) $decoded['website'];
    }
}

$website = Shouquan::normalizeWebsite($website);

if ($website === '') {
    $respond(400, '网址不能为空。');
}

try {
    $status = Shouquan::status($website);

    $respond(0, $status['authorized'] ? '授权有效。' : '该网址暂未授权或授权已过期。', [
        'website'       => $status['website'],
        'authorized'    => $status['authorized'],
        'authorized_at' => $status['authorized_at'],
        'expires_in'    => $status['expires_in'],
    ]);
} catch (Throwable $e) {
    $respond(500, '读取失败：' . $e->getMessage());
}