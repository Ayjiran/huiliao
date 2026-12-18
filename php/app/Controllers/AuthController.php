<?php

/**
 * 登录 / 退出
 *
 * 登录规则：仅 users 表 id = 1 的超级管理员可进入后台。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Request;

final class AuthController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 600;

    public function login(): void
    {
        if (Auth::check()) {
            Request::redirect(route_url('dashboard'));
        }

        $error = '';
        $account = '';

        if (Request::isPost()) {
            Csrf::mustVerify();

            $account = Request::str('account', '', 64, true);
            $password = (string) Request::post('password', '');

            if ($this->isLocked()) {
                $error = '登录尝试过于频繁，请 ' . $this->remainingLockMinutes() . ' 分钟后重试。';
            } else {
                $result = Auth::attempt($account, $password);

                if ($result['ok']) {
                    $this->clearAttempts();

                    $redirect = Request::str('redirect', '');
                    $target = $redirect !== ''
                        ? Request::safeReturnUrl($redirect, route_url('dashboard'))
                        : route_url('dashboard');

                    Flash::success('欢迎回来，' . Auth::displayName() . '。');
                    Request::redirect($target);
                }

                $error = $result['message'];
                $this->recordAttempt();
            }
        }

        $this->view('auth/login', [
            'error'   => $error,
            'account' => $account,
            'locked'  => $this->isLocked(),
        ], 'layouts/guest');
    }

    public function logout(): void
    {
        $this->requirePost();

        Auth::logout();
        Flash::success('已安全退出登录。');

        Request::redirect(route_url('auth.login'));
    }

    private function attemptState(): array
    {
        $state = $_SESSION['_login_attempts'] ?? ['count' => 0, 'at' => 0];

        return is_array($state) ? $state + ['count' => 0, 'at' => 0] : ['count' => 0, 'at' => 0];
    }

    private function isLocked(): bool
    {
        $state = $this->attemptState();

        if ((int) $state['count'] < self::MAX_ATTEMPTS) {
            return false;
        }

        return (time() - (int) $state['at']) < self::LOCK_SECONDS;
    }

    private function remainingLockMinutes(): int
    {
        $state = $this->attemptState();
        $remain = self::LOCK_SECONDS - (time() - (int) $state['at']);

        return max(1, (int) ceil($remain / 60));
    }

    private function recordAttempt(): void
    {
        $state = $this->attemptState();
        $count = (int) $state['count'];

        if ($count >= self::MAX_ATTEMPTS && (time() - (int) $state['at']) >= self::LOCK_SECONDS) {
            $count = 0;
        }

        $_SESSION['_login_attempts'] = [
            'count' => $count + 1,
            'at'    => time(),
        ];
    }

    private function clearAttempts(): void
    {
        unset($_SESSION['_login_attempts']);
    }
}
