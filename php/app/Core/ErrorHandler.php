<?php

/**
 * 统一错误与异常处理
 *
 * 目标：数据库连接失败、文件权限不足、SQL 异常等任何情况都给出友好提示，
 * 绝不把白屏、500 页面或原始堆栈暴露给使用者。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use PDOException;
use Throwable;

final class ErrorHandler
{
    private static bool $registered = false;

    private static bool $rendering = false;

    /** @var array<string,mixed> */
    private static array $context = [
        'brand'   => '长春幻隐网络科技有限公司',
        'site'    => 'https://www.ayjrw.cn',
        'product' => '幻隐 IM 管理后台',
    ];

    public static function register(): void
    {
        if (self::$registered) {
            return;
        }

        self::$registered = true;

        error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
        ini_set('display_errors', '0');
        ini_set('log_errors', '1');

        set_error_handler(static function (int $severity, string $message, string $file = '', int $line = 0): bool {
            if ((error_reporting() & $severity) === 0) {
                return false;
            }

            if (($severity & (E_DEPRECATED | E_USER_DEPRECATED)) !== 0) {
                return true;
            }

            throw new \ErrorException($message, 0, $severity, $file, $line);
        });

        set_exception_handler(static function (Throwable $e): void {
            self::render($e);
        });

        register_shutdown_function(static function (): void {
            $error = error_get_last();

            if ($error === null) {
                return;
            }

            $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];

            if (!in_array($error['type'], $fatal, true)) {
                return;
            }

            self::render(new \ErrorException(
                $error['message'],
                0,
                $error['type'],
                $error['file'],
                $error['line']
            ));
        });
    }

    /**
     * 在无法渲染视图时使用的兜底页面
     */
    public static function render(Throwable $e): void
    {
        if (self::$rendering) {
            return;
        }

        self::$rendering = true;

        self::writeLog($e);

        if (!headers_sent()) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
        }

        $title = '系统提示';
        $message = '系统处理请求时遇到问题，请稍后重试。';

        if ($e instanceof PDOException) {
            $message = Database::friendlyError($e);
        } elseif ($e instanceof \RuntimeException && $e->getMessage() !== '') {
            $message = $e->getMessage();
        }

        $brand = self::$context['brand'];
        $site = self::$context['site'];
        $product = self::$context['product'];

        // 视图可用时优先使用统一模板
        $view = APP_DIR . '/Views/errors/fatal.php';

        if (is_file($view)) {
            try {
                extract([
                    'title'    => $title,
                    'message'  => $message,
                    'brand'    => $brand,
                    'site'     => $site,
                    'product'  => $product,
                    'debug'    => (bool) Config::get('app.debug', false) ? $e->getMessage() : '',
                ], EXTR_SKIP);

                require $view;

                return;
            } catch (Throwable $inner) {
                self::writeLog($inner);
            }
        }

        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeBrand = htmlspecialchars($brand, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeSite = htmlspecialchars($site, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeProduct = htmlspecialchars($product, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        echo '<!DOCTYPE html><html lang="zh-CN"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<title>' . $safeProduct . ' · 系统提示</title>'
            . '<style>body{margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;'
            . 'background:#f4f6fb;font-family:-apple-system,"PingFang SC","Microsoft YaHei",sans-serif;color:#1d2735}'
            . '.box{width:min(560px,92vw);background:#fff;border:1px solid #e6eaf2;border-radius:20px;'
            . 'padding:34px 32px;box-shadow:0 18px 48px rgba(20,27,38,.1)}'
            . 'h1{font-size:19px;margin:0 0 10px}p{color:#5c6a7e;font-size:14px;line-height:1.9;margin:0 0 8px}'
            . '.foot{margin-top:22px;padding-top:14px;border-top:1px dashed #d6dde9;color:#9aa5b4;font-size:12px}'
            . 'a{color:#1f54e0;text-decoration:none}</style></head><body><div class="box">'
            . '<h1>暂时无法完成请求</h1><p>' . $safeMessage . '</p>'
            . '<p style="color:#9aa5b4;font-size:12.5px">如问题持续出现，请检查数据库配置、config 目录写入权限，或联系系统管理员。</p>'
            . '<div class="foot">' . $safeProduct . ' · ' . $safeBrand
            . ' · <a href="' . $safeSite . '" target="_blank" rel="noopener">' . $safeSite . '</a></div>'
            . '</div></body></html>';
    }

    public static function writeLog(Throwable $e): void
    {
        $dir = ROOT_DIR . '/storage/logs';

        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        if (!is_dir($dir) || !is_writable($dir)) {
            error_log(sprintf('[hyim] %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));

            return;
        }

        $line = sprintf(
            "[%s] %s: %s in %s:%d\n%s\n",
            date('Y-m-d H:i:s'),
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            $e->getTraceAsString()
        );

        @file_put_contents($dir . '/app-' . date('Ymd') . '.log', $line, FILE_APPEND | LOCK_EX);
    }
}
