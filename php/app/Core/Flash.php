<?php

/**
 * 一次性会话提示（操作结果反馈）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Flash
{
    private const KEY = '_flash';

    public static function set(string $type, string $message): void
    {
        $messages = $_SESSION[self::KEY] ?? [];

        if (!is_array($messages)) {
            $messages = [];
        }

        $messages[] = ['type' => $type, 'message' => $message];
        $_SESSION[self::KEY] = $messages;
    }

    public static function success(string $message): void
    {
        self::set('ok', $message);
    }

    public static function error(string $message): void
    {
        self::set('danger', $message);
    }

    public static function warning(string $message): void
    {
        self::set('warn', $message);
    }

    public static function info(string $message): void
    {
        self::set('info', $message);
    }

    /**
     * 取出并清空
     *
     * @return array<int,array{type:string,message:string}>
     */
    public static function pull(): array
    {
        $messages = $_SESSION[self::KEY] ?? [];
        unset($_SESSION[self::KEY]);

        if (!is_array($messages)) {
            return [];
        }

        $allowed = ['ok', 'danger', 'warn', 'info'];
        $result = [];

        foreach ($messages as $item) {
            if (!is_array($item) || !isset($item['message'])) {
                continue;
            }

            $type = (string) ($item['type'] ?? 'info');
            $result[] = [
                'type'    => in_array($type, $allowed, true) ? $type : 'info',
                'message' => (string) $item['message'],
            ];
        }

        return $result;
    }
}
