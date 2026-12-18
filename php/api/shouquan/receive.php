<?php

/**
 * 授权接口 · 接收服务商网址（供 main.go 启动时提交）
 *
 * 请求方式：POST
 * 参数：
 *  - website  当前服务商网址（域名或完整地址，必填）
 *  - days     可选，首次登记授权天数（默认 3 天）
 *
 * 响应：{"code":0,"msg":"...","data":{"website":"...","created":true,"authorized_at":"..."}}
 * 已存在的网址不会重复写入，直接返回已有授权信息。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Request;
use App\Core\Shouquan;

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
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

if (!Request::isPost()) {
    $respond(405, '仅支持 POST 请求。');
}

$raw = (string) file_get_contents('php://input');
$payload = [];

if ($raw !== '') {
    $decoded = json_decode($raw, true);

    if (is_array($decoded)) {
        $payload = $decoded;
    }
}

$website = '';

if (isset($payload['website']) && is_scalar($payload['website'])) {
    $website = (string) $payload['website'];
} else {
    $website = Request::str('website', '', 255, true);
}

$days = Shouquan::DEFAULT_DAYS;

if (isset($payload['days']) && is_numeric($payload['days'])) {
    $days = (int) $payload['days'];
} elseif (Request::post('days', '') !== '') {
    $days = Request::int('days', Shouquan::DEFAULT_DAYS, 1, 3650, true);
}

$website = Shouquan::normalizeWebsite($website);

if ($website === '') {
    $respond(400, '网址不能为空。');
}

if (filter_var('http://' . $website, FILTER_VALIDATE_URL) === false) {
    $respond(400, '网址格式不正确。');
}

try {
    $result = Shouquan::register($website, $days);
    $row = $result['row'];

    $respond(0, $result['created'] ? '网址已登记并授权。' : '该网址已登记，无需重复提交。', [
        'website'       => $website,
        'created'       => $result['created'],
        'authorized'    => Shouquan::isAuthorized($row),
        'authorized_at' => (string) ($row['authorized_at'] ?? ''),
    ]);
} catch (Throwable $e) {
    $respond(500, '登记失败：' . $e->getMessage());
}