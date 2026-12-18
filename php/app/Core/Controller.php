<?php

/**
 * 控制器基类
 *
 * 统一提供：视图渲染、跳转与提示、仅 POST 保护、CSRF 校验、共享视图数据。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

abstract class Controller
{
    /**
     * 写操作统一入口：校验请求方法 + CSRF
     */
    protected function requirePost(): void
    {
        if (!Request::isPost()) {
            throw new \RuntimeException('请通过后台页面的操作按钮执行该动作（不支持的请求方式）。');
        }

        Csrf::mustVerify();
    }

    /**
     * 视图渲染
     *
     * @param array<string,mixed> $data
     */
    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): void
    {
        View::render($view, array_merge($this->shared(), $data), $layout);
    }

    /**
     * 跳转并写入提示
     */
    protected function redirect(string $url, ?string $message = null, string $type = 'ok'): void
    {
        if ($message !== null && $message !== '') {
            Flash::set($type, $message);
        }

        Request::redirect($url);
    }

    /**
     * 操作完成后返回列表页（保留原有筛选条件）
     */
    protected function backToList(string $fallbackRoute, ?string $message = null, string $type = 'ok'): void
    {
        $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $target = $referer !== '' ? Request::safeReturnUrl($referer, route_url($fallbackRoute)) : route_url($fallbackRoute);

        $this->redirect($target, $message, $type);
    }

    /**
     * 视图共享数据
     *
     * @return array<string,mixed>
     */
    protected function shared(): array
    {
        return [
            'brand'          => brand(),
            'admin'          => Auth::user(),
            'adminId'        => Auth::id(),
            'adminName'      => Auth::displayName(),
            'currentRoute'   => (string) Request::get('route', ''),
            'flashMessages'  => Flash::pull(),
            'csrfToken'      => Csrf::token(),
            'superAdminId'   => Auth::superAdminId(),
            'pendingReports' => $this->pendingReportCount(),
        ];
    }

    private function pendingReportCount(): int
    {
        try {
            return (int) (Database::value(
                'SELECT COUNT(*) FROM `reports` r
                   LEFT JOIN `admin_report_handles` h ON h.`report_id` = r.`id`
                  WHERE h.`id` IS NULL'
            ) ?? 0);
        } catch (Throwable $e) {
            return 0;
        }
    }

    /**
     * 受保护的超级管理员账号（id=1）不可被封号/禁言/降权
     */
    protected function assertNotSuperAdmin(int $userId, string $action = '操作'): void
    {
        if ($userId === Auth::superAdminId()) {
            throw new \RuntimeException('ID 为 ' . $userId . ' 的超级管理员账号受系统保护，不能执行「' . $action . '」。');
        }
    }

    /**
     * 校验用户存在
     *
     * @return array<string,mixed>
     */
    protected function findUser(int $userId): array
    {
        $user = Database::fetch('SELECT * FROM `users` WHERE `id` = :id LIMIT 1', ['id' => $userId]);

        if ($user === null) {
            throw new \RuntimeException('目标用户不存在或已被删除，请刷新列表后重试。');
        }

        return $user;
    }

    /**
     * 统一的时长选项（天）
     *
     * @return array<int,string>
     */
    protected function durationOptions(): array
    {
        return [
            0  => '永久',
            1  => '1 天',
            3  => '3 天',
            7  => '7 天',
            30 => '30 天',
            90 => '90 天',
            365 => '1 年',
        ];
    }
}
