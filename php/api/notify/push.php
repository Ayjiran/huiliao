<?php

/**
 * 通知接口 · 新消息推送（供 Go 服务调用）
 *
 * 请求方式：POST（JSON）
 * 参数：
 *  - to_user_id   接收人用户 ID（必填）
 *  - kind         chat / group_chat（默认 chat）
 *  - from_id      发送人 ID
 *  - from_name    发送人昵称
 *  - content      消息内容
 *  - group_id     群聊 ID（群消息时）
 *  - group_name   群聊名称（群消息时）
 *  - secret       可选，与配置 notify.push_secret 一致时放行（未配置则不校验）
 *
 * 响应：{"code":0,"msg":"ok","data":{"push":"ok","mail":"ok"}}
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

use App\Core\Config;
use App\Core\Request;
use App\Support\Notifier;

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

/**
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

if ($payload === []) {
    $payload = $_POST;
}

$toUserId = (int) ($payload['to_user_id'] ?? 0);

if ($toUserId <= 0) {
    $respond(400, 'to_user_id 不能为空。');
}

$secret = (string) Config::get('notify.push_secret', '');

if ($secret !== '') {
    $given = (string) ($payload['secret'] ?? ($_SERVER['HTTP_X_NOTIFY_SECRET'] ?? ''));

    if (!hash_equals($secret, $given)) {
        $respond(403, '通知接口密钥校验失败。');
    }
}

$kind = (string) ($payload['kind'] ?? 'chat');
$kind = in_array($kind, ['chat', 'group_chat', 'group_card'], true) ? $kind : 'chat';

$result = Notifier::message($toUserId, [
    'kind'       => $kind,
    'from_id'    => (int) ($payload['from_id'] ?? 0),
    'from_name'  => (string) ($payload['from_name'] ?? ''),
    'content'    => (string) ($payload['content'] ?? ''),
    'group_id'   => (int) ($payload['group_id'] ?? 0),
    'group_name' => (string) ($payload['group_name'] ?? ''),
]);

$respond(0, 'ok', $result);