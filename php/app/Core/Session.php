<?php

/**
 * 安全会话封装
 *
 * 安全策略：
 *  - HttpOnly + SameSite=Lax + 可选 Secure Cookie
 *  - use_strict_mode 防会话固定（配合登录后 session_regenerate_id）
 *  - 客户端指纹校验（User-Agent）防会话劫持
 *  - 空闲超时 + 绝对超时双重限制
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Session
{
    private static bool $started = false;

    public static function start(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;

            return;
        }

        $name = (string) Config::get('app.session_name', 'HYIM_ADMIN_SID');
        $lifetime = (int) Config::get('app.session_lifetime', 43200);

        if (!preg_match('/^[A-Za-z0-9_]{3,64}$/', $name)) {
            $name = 'HYIM_ADMIN_SID';
        }

        session_name($name);

        $https = self::isHttps();

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $lifetime);

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!@session_start()) {
            throw new \RuntimeException('会话初始化失败，请检查 PHP 会话目录是否可写。');
        }

        self::$started = true;

        self::guardFingerprint();
        self::guardTimeout();
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
            return true;
        }

        if ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443') {
            return true;
        }

        return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    private static function fingerprint(): string
    {
        return hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));
    }

    /**
     * 指纹不一致时作废旧会话，防止 Cookie 被盗用
     */
    private static function guardFingerprint(): void
    {
        $current = self::fingerprint();
        $stored = $_SESSION['_fp'] ?? null;

        if ($stored === null) {
            $_SESSION['_fp'] = $current;

            return;
        }

        if (!is_string($stored) || !hash_equals($stored, $current)) {
            self::destroy(true);
        }
    }

    /**
     * 空闲超时与绝对超时检查
     */
    private static function guardTimeout(): void
    {
        if (empty($_SESSION['admin_id'])) {
            return;
        }

        $idle = (int) Config::get('app.idle_timeout', 1800);
        $absolute = (int) Config::get('app.session_lifetime', 43200);
        $now = time();

        $last = (int) ($_SESSION['_last_active'] ?? $now);
        $start = (int) ($_SESSION['_login_at'] ?? $now);

        if (($idle > 0 && ($now - $last) > $idle) || ($absolute > 0 && ($now - $start) > $absolute)) {
            self::destroy(true);
            Flash::set('warn', '登录状态已过期，请重新登录。');

            return;
        }

        $_SESSION['_last_active'] = $now;
    }

    /**
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        return $_SESSION[$key] ?? $default;
    }

    /**
     * @param mixed $value
     */
    public static function set(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * 销毁会话
     */
    public static function destroy(bool $keepFlash = false): void
    {
        $flash = $keepFlash ? ($_SESSION['_flash'] ?? null) : null;

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) $params['secure'],
                'httponly' => (bool) $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        self::$started = false;

        // 重建新会话以承载后续提示信息
        if ($keepFlash && $flash !== null) {
            self::start();
            $_SESSION['_flash'] = $flash;
        }
    }
}
