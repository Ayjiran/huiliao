<?php

/**
 * 入口控制器（后台）
 *
 * 流程：
 *  1. 未检测到 install/install.lock → 跳转安装向导 install/index.php
 *  2. 已安装 → 未登录跳转登录页，已登录进入后台对应模块
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';

use App\Controllers\AuditController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\MessageController;
use App\Controllers\MomentController;
use App\Controllers\ReportController;
use App\Controllers\UserController;
use App\Core\Auth;
use App\Core\Config;
use App\Core\Request;
use App\Core\View;

/* ------------------------------------------------------------------ */
/* 1. 安装状态检查                                                      */
/* ------------------------------------------------------------------ */

$lockFile = __DIR__ . '/install/install.lock';

if (!is_file($lockFile) || !Config::exists()) {
    Request::redirect(url('install/index.php'));
}

/* ------------------------------------------------------------------ */
/* 2. 路由表：route => [控制器, 方法, 是否需要登录]                       */
/* ------------------------------------------------------------------ */

$routes = [
    'auth.login'       => [AuthController::class, 'login', false],
    'auth.logout'      => [AuthController::class, 'logout', true],

    'dashboard'        => [DashboardController::class, 'index', true],

    'users.index'      => [UserController::class, 'index', true],
    'users.edit'       => [UserController::class, 'edit', true],
    'users.update'     => [UserController::class, 'update', true],
    'users.ban'        => [UserController::class, 'ban', true],
    'users.unban'      => [UserController::class, 'unban', true],
    'users.mute'       => [UserController::class, 'mute', true],
    'users.unmute'     => [UserController::class, 'unmute', true],

    'messages.index'   => [MessageController::class, 'index', true],
    'messages.recall'  => [MessageController::class, 'recall', true],
    'messages.delete'  => [MessageController::class, 'delete', true],

    'moments.index'    => [MomentController::class, 'index', true],
    'moments.show'     => [MomentController::class, 'show', true],
    'moments.hide'     => [MomentController::class, 'hide', true],
    'moments.restore'  => [MomentController::class, 'restore', true],
    'moments.delete'   => [MomentController::class, 'delete', true],

    'reports.index'    => [ReportController::class, 'index', true],
    'reports.process'  => [ReportController::class, 'process', true],
    'reports.reject'   => [ReportController::class, 'reject', true],
    'reports.ban'      => [ReportController::class, 'ban', true],

    'audit.index'      => [AuditController::class, 'index', true],
];

$route = Request::str('route', '', 64);

if ($route === '') {
    $route = Auth::check() ? 'dashboard' : 'auth.login';
}

if (!isset($routes[$route])) {
    http_response_code(404);
    View::render('errors/404', [
        'brand'       => brand(),
        'route'       => $route,
        'isLoggedIn'  => Auth::check(),
        'csrfToken'   => App\Core\Csrf::token(),
        'admin'       => Auth::user(),
    ], Auth::check() ? 'layouts/app' : 'layouts/guest');

    return;
}

[$controllerClass, $action, $needAuth] = $routes[$route];

if ($needAuth) {
    Auth::requireLogin();
}

/* ------------------------------------------------------------------ */
/* 3. 分发                                                             */
/* ------------------------------------------------------------------ */

try {
    $controller = new $controllerClass();

    if (!method_exists($controller, $action)) {
        throw new RuntimeException('控制器方法不存在：' . $controllerClass . '::' . $action);
    }

    $controller->{$action}();
} catch (PDOException $e) {
    http_response_code(500);
    View::render('errors/database', [
        'brand'    => brand(),
        'message'  => App\Core\Database::friendlyError($e),
        'admin'    => Auth::user(),
        'csrfToken' => App\Core\Csrf::token(),
    ], Auth::check() ? 'layouts/app' : 'layouts/guest');
} catch (RuntimeException $e) {
    // 业务校验类异常（CSRF 过期、受保护账号、参数缺失等）统一转为可读提示，
    // 不暴露技术堆栈，同时避免用 500 错误页打断操作流程。
    App\Core\ErrorHandler::writeLog($e);
    App\Core\Flash::error($e->getMessage());

    $fallback = Auth::check() ? route_url('dashboard') : route_url('auth.login');
    Request::redirect($fallback);
}