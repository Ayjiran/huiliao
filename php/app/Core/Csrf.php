<?php

/**
 * CSRF Token 生成与校验
 *
 * 所有 POST 请求必须携带 _token 字段（或 X-CSRF-Token 头），
 * 校验失败直接终止请求，不做任何数据变更。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    private const KEY = '_csrf_token';

    public static function token(): string
    {
        $token = $_SESSION[self::KEY] ?? null;

        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $_SESSION[self::KEY] = $token;
        }

        return $token;
    }

    /**
     * 渲染 hidden input
     */
    public static function field(): string
    {
        return '<input type="hidden" name="_token" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    /**
     * 从请求中提取 token
     */
    public static function fromRequest(): string
    {
        $token = $_POST['_token'] ?? $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

        return is_string($token) ? $token : '';
    }

    public static function check(?string $token = null): bool
    {
        $expected = $_SESSION[self::KEY] ?? '';
        $token = $token ?? self::fromRequest();

        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($expected, $token);
    }

    /**
     * 强制校验，失败抛异常（由全局异常处理渲染友好页面）
     */
    public static function mustVerify(): void
    {
        if (self::check()) {
            return;
        }

        throw new \RuntimeException('页面已过期或提交来源校验未通过（CSRF），请返回刷新页面后重新提交。');
    }

    /**
     * 登录成功后轮换 token，防止旧 token 被复用
     */
    public static function rotate(): void
    {
        $_SESSION[self::KEY] = bin2hex(random_bytes(32));
    }
}
