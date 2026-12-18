<?php

/**
 * 极简视图引擎（PHP 原生模板 + 布局）
 *
 * 视图目录：app/Views
 *  - layouts/app.php   后台框架（侧边栏 + 顶栏）
 *  - layouts/guest.php 登录等独立页
 * 模板中统一使用 e() 转义输出，避免 XSS。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class View
{
    private static string $dir = '';

    private static string $extension = '.php';

    public static function dir(): string
    {
        if (self::$dir === '') {
            self::$dir = APP_DIR . '/Views';
        }

        return self::$dir;
    }

    public static function exists(string $view): bool
    {
        return is_file(self::path($view));
    }

    private static function path(string $view): string
    {
        $view = str_replace(['..', '\\'], ['', '/'], $view);

        return self::dir() . '/' . trim($view, '/') . self::$extension;
    }

    /**
     * 渲染视图并输出
     *
     * @param array<string,mixed> $data
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        echo self::capture($view, $data, $layout);
    }

    /**
     * 渲染视图并返回 HTML
     *
     * @param array<string,mixed> $data
     */
    public static function capture(string $view, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $path = self::path($view);

        if (!is_file($path)) {
            throw new \RuntimeException('视图文件缺失：' . $view . '，请检查 app/Views 目录是否完整。');
        }

        $content = self::renderFile($path, $data);

        if ($layout === null || $layout === '') {
            return $content;
        }

        $layoutPath = self::path($layout);

        if (!is_file($layoutPath)) {
            throw new \RuntimeException('布局文件缺失：' . $layout . '，请检查 app/Views/layouts 目录。');
        }

        $data['content'] = $content;

        return self::renderFile($layoutPath, $data);
    }

    /**
     * @param array<string,mixed> $data
     */
    private static function renderFile(string $file, array $data): string
    {
        $level = ob_get_level();

        ob_start();

        try {
            extract($data, EXTR_SKIP);
            require $file;
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }

            throw $e;
        }

        $html = ob_get_clean();

        return $html === false ? '' : $html;
    }
}
