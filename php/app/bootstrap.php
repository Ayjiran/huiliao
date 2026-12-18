<?php

/**
 * 应用启动引导
 *
 * 职责：常量定义、自动加载、错误处理、配置加载、会话启动、安全响应头。
 * 任何缺失（配置文件 / 数据库）都通过友好提示或安装引导处理，不产生白屏。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

use App\Core\Config;
use App\Core\ErrorHandler;
use App\Core\Session;

if (defined('HYIM_BOOTSTRAPPED')) {
    return;
}

define('HYIM_BOOTSTRAPPED', true);

require_once __DIR__ . '/autoload.php';

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__));
}

require_once __DIR__ . '/helpers.php';

if (!defined('BASE_URL')) {
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $dir = rtrim(dirname($script), '/');
    define('BASE_URL', $dir === '.' || $dir === '/' ? '' : $dir);
}

if (!defined('ASSET_URL')) {
    define('ASSET_URL', BASE_URL . '/assets');
}

ErrorHandler::register();

// 配置加载（安装阶段可能尚不存在）
Config::load();

date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Shanghai'));

// 安全响应头
if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('X-XSS-Protection: 1; mode=block');
}

Session::start();
