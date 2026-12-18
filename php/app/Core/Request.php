<?php

/**
 * 请求参数访问器（统一过滤入口）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function method(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public static function isPost(): bool
    {
        return self::method() === 'POST';
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = '')
    {
        return $_GET[$key] ?? $default;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function post(string $key, $default = '')
    {
        return $_POST[$key] ?? $default;
    }

    /**
     * 合并读取（POST 优先）
     *
     * @param mixed $default
     * @return mixed
     */
    public static function input(string $key, $default = '')
    {
        if (array_key_exists($key, $_POST)) {
            return $_POST[$key];
        }

        return $_GET[$key] ?? $default;
    }

    /**
     * 读取字符串参数（去除首尾空白并限制长度）
     */
    public static function str(string $key, string $default = '', int $maxLength = 0, bool $fromPost = false): string
    {
        $value = $fromPost ? self::post($key, $default) : self::input($key, $default);

        if (!is_string($value)) {
            $value = is_scalar($value) ? (string) $value : $default;
        }

        $value = trim($value);

        if ($maxLength > 0) {
            $value = mb_substr($value, 0, $maxLength);
        }

        return $value;
    }

    /**
     * 读取整数参数
     */
    public static function int(string $key, int $default = 0, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX, bool $fromPost = false): int
    {
        $value = $fromPost ? self::post($key, $default) : self::input($key, $default);

        if (is_array($value)) {
            return $default;
        }

        $value = is_numeric($value) ? (int) $value : $default;

        if ($value < $min) {
            return $min;
        }

        if ($value > $max) {
            return $max;
        }

        return $value;
    }

    public static function bool(string $key, bool $fromPost = false): bool
    {
        $value = $fromPost ? self::post($key, '') : self::input($key, '');

        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'on', 'true', 'yes', 'checked'], true);
    }

    public static function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');

        if ($ip === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }

        return mb_substr($ip, 0, 64);
    }

    public static function isAjax(): bool
    {
        return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    /**
     * 构造当前 URI 的查询串（可覆盖部分参数、自动剔除空值）
     *
     * @param array<string,mixed> $overrides
     */
    public static function buildQuery(array $overrides = [], array $drop = []): string
    {
        $query = $_GET;

        foreach ($drop as $key) {
            unset($query[$key]);
        }

        foreach ($overrides as $key => $value) {
            if ($value === null || $value === '') {
                unset($query[$key]);

                continue;
            }

            $query[$key] = $value;
        }

        return http_build_query($query);
    }

    public static function redirect(string $url, int $code = 302): void
    {
        if (!headers_sent()) {
            header('Location: ' . $url, true, $code);
        }

        exit;
    }

    /**
     * 仅允许站内相对重定向，防止开放重定向
     */
    public static function safeReturnUrl(string $candidate, ?string $fallback = null): string
    {
        $fallback = $fallback ?? url('index.php');

        if ($candidate === '') {
            return $fallback;
        }

        if (strpos($candidate, '//') === 0 || preg_match('#^[a-zA-Z][a-zA-Z0-9+.\-]*:#', $candidate) === 1) {
            return $fallback;
        }

        if (strpos($candidate, 'index.php') === false) {
            return $fallback;
        }

        return $candidate;
    }
}
