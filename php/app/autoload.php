<?php

/**
 * 轻量自动加载器（PSR-4 风格，无 Composer 依赖）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

if (!defined('APP_DIR')) {
    define('APP_DIR', __DIR__);
}

if (!defined('ROOT_DIR')) {
    define('ROOT_DIR', dirname(__DIR__));
}

spl_autoload_register(static function (string $class): void {
    $prefixes = [
        'App\\Core\\'        => APP_DIR . '/Core/',
        'App\\Controllers\\' => APP_DIR . '/Controllers/',
        'App\\Support\\'     => APP_DIR . '/Support/',
        'App\\Install\\'     => ROOT_DIR . '/install/lib/',
    ];

    foreach ($prefixes as $prefix => $dir) {
        $len = strlen($prefix);
        if (strncmp($class, $prefix, $len) !== 0) {
            continue;
        }

        $relative = substr($class, $len);
        $file = $dir . str_replace('\\', '/', $relative) . '.php';

        if (is_file($file)) {
            require $file;
        }

        return;
    }
});
