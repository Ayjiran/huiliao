<?php

/**
 * 管理员鉴权
 *
 * 登录规则：仅允许 users 表中 id = 1（超级管理员）登录，
 * 与 Go 服务 main.go 的账号体系共用同一张 users 表。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const SESSION_KEY = 'admin_id';

    /** @var array<string,mixed>|null */
    private static ?array $cache = null;

    public static function superAdminId(): int
    {
        return (int) Config::get('app.super_admin_id', 1);
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    /**
     * 当前登录管理员（存在则从数据库刷新，保证状态及时生效）
     *
     * @return array<string,mixed>|null
     */
    public static function user(): ?array
    {
        $id = (int) ($_SESSION[self::SESSION_KEY] ?? 0);

        if ($id <= 0) {
            return null;
        }

        if (self::$cache !== null && (int) self::$cache['id'] === $id) {
            return self::$cache;
        }

        $user = Database::fetch(
            'SELECT `id`, `account`, `avatar`, `nickname`, `email`, `banned`, `cancelled`, `created_at`
               FROM `users` WHERE `id` = :id LIMIT 1',
            ['id' => $id]
        );

        if ($user === null) {
            self::logout();

            return null;
        }

        if ((int) $user['id'] !== self::superAdminId() || (int) $user['cancelled'] === 1) {
            self::logout();

            return null;
        }

        if (Moderation::isBanned((int) $user['id'])) {
            self::logout();

            return null;
        }

        self::$cache = $user;

        return $user;
    }

    public static function id(): int
    {
        $user = self::user();

        return $user === null ? 0 : (int) $user['id'];
    }

    public static function account(): string
    {
        $user = self::user();

        return $user === null ? '' : (string) $user['account'];
    }

    public static function displayName(): string
    {
        $user = self::user();

        if ($user === null) {
            return '管理员';
        }

        $nickname = trim((string) $user['nickname']);

        return $nickname !== '' ? $nickname : (string) $user['account'];
    }

    /**
     * 登录校验
     *
     * @return array{ok:bool,message:string}
     */
    public static function attempt(string $account, string $password): array
    {
        $account = trim($account);

        if ($account === '' || $password === '') {
            return ['ok' => false, 'message' => '请输入账号与密码。'];
        }

        $user = Database::fetch(
            'SELECT `id`, `account`, `password_hash`, `banned`, `cancelled` FROM `users` WHERE `account` = :a LIMIT 1',
            ['a' => $account]
        );

        if ($user === null) {
            return ['ok' => false, 'message' => '账号或密码不正确。'];
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return ['ok' => false, 'message' => '账号或密码不正确。'];
        }

        if ((int) $user['id'] !== self::superAdminId()) {
            return ['ok' => false, 'message' => '该账号不是超级管理员，无法登录管理后台。'];
        }

        if ((int) $user['cancelled'] === 1) {
            return ['ok' => false, 'message' => '该账号已注销，无法登录。'];
        }

        if (Moderation::isBanned((int) $user['id'])) {
            $ban = Moderation::currentBan((int) $user['id']);
            $reason = $ban !== null && $ban['reason'] !== '' ? '（原因：' . $ban['reason'] . '）' : '';

            return ['ok' => false, 'message' => '该账号已被封禁，无法登录。' . $reason];
        }

        // 密码算法升级时自动重新哈希
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            if ($newHash !== false) {
                Database::execute('UPDATE `users` SET `password_hash` = :h WHERE `id` = :id', [
                    'h'  => $newHash,
                    'id' => (int) $user['id'],
                ]);
            }
        }

        Session::regenerate();
        Csrf::rotate();

        $_SESSION[self::SESSION_KEY] = (int) $user['id'];
        $_SESSION['admin_account'] = (string) $user['account'];
        $_SESSION['_login_at'] = time();
        $_SESSION['_last_active'] = time();
        $_SESSION['_fp'] = hash('sha256', (string) ($_SERVER['HTTP_USER_AGENT'] ?? 'unknown'));

        self::$cache = null;

        Audit::log('login', '管理员登录', 'admin', (int) $user['id'], [
            'account' => (string) $user['account'],
        ]);

        return ['ok' => true, 'message' => '登录成功'];
    }

    public static function logout(): void
    {
        if (!empty($_SESSION[self::SESSION_KEY])) {
            Audit::log('logout', '管理员退出登录', 'admin', (int) $_SESSION[self::SESSION_KEY], []);
        }

        unset($_SESSION[self::SESSION_KEY], $_SESSION['admin_account'], $_SESSION['_login_at'], $_SESSION['_last_active']);
        self::$cache = null;

        Session::regenerate();
        Csrf::rotate();
    }

    /**
     * 保护后台页面：未登录跳转登录页
     */
    public static function requireLogin(): void
    {
        if (self::check()) {
            return;
        }

        $target = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $login = url('index.php');

        if ($target !== '' && strpos($target, 'route=auth.login') === false) {
            $login .= '?route=auth.login&redirect=' . rawurlencode($target);
        }

        header('Location: ' . $login, true, 302);
        exit;
    }
}
