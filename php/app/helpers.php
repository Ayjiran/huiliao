<?php

/**
 * 全局辅助函数
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Request;

if (!function_exists('e')) {
    /**
     * HTML 转义输出（防 XSS）
     *
     * @param mixed $value
     */
    function e($value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value) || is_object($value)) {
            $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return htmlspecialchars($json === false ? '' : $json, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('base_url')) {
    /**
     * 当前应用的基础 URL（自动适配子目录部署）
     */
    function base_url(): string
    {
        if (defined('BASE_URL')) {
            return (string) BASE_URL;
        }

        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = rtrim(dirname($script), '/');

        return $dir === '.' || $dir === '/' ? '' : $dir;
    }
}

if (!function_exists('url')) {
    /**
     * 生成应用内链接
     */
    function url(string $path = ''): string
    {
        $base = base_url();

        if ($path === '') {
            return $base === '' ? '/' : $base . '/';
        }

        if (preg_match('#^(https?:)?//#i', $path) === 1 || strpos($path, 'mailto:') === 0) {
            return $path;
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('route_url')) {
    /**
     * 构造带 route 参数的链接
     *
     * @param array<string,mixed> $params
     */
    function route_url(string $route, array $params = []): string
    {
        $params = array_merge(['route' => $route], $params);
        $query = http_build_query($params);

        return url('index.php') . '?' . $query;
    }
}

if (!function_exists('asset')) {
    /**
     * 静态资源链接
     */
    function asset(string $path): string
    {
        $assetBase = defined('ASSET_URL') ? (string) ASSET_URL : base_url() . '/assets';

        return $assetBase . '/' . ltrim($path, '/');
    }
}

if (!function_exists('brand')) {
    /**
     * 品牌信息（公司名 / 官网 / 产品名）
     *
     * @return array{company:string,site:string,app_name:string,product:string}
     */
    function brand(): array
    {
        return [
            'company'  => (string) Config::get('app.brand', '长春幻隐网络科技有限公司'),
            'site'     => (string) Config::get('app.site', 'https://www.ayjrw.cn'),
            'app_name' => (string) Config::get('app.name', '幻隐 IM 管理后台'),
            'product'  => (string) Config::get('app.product', '幻隐即时通讯'),
        ];
    }
}

if (!function_exists('download_url')) {
    /**
     * APP 客户端下载地址（所有下载入口统一跳转到此地址）
     */
    function download_url(): string
    {
        return (string) Config::get('app.download', 'https://im.ayjrw.cn/app.php');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('fmt_dt')) {
    /**
     * 时间格式化（数据库为 DATETIME(3)，可能带毫秒）
     */
    function fmt_dt(?string $value, string $format = 'Y-m-d H:i'): string
    {
        if ($value === null || $value === '' || strpos($value, '0000-00-00') === 0) {
            return '—';
        }

        $ts = strtotime($value);

        if ($ts === false) {
            return e($value);
        }

        return date($format, $ts);
    }
}

if (!function_exists('fmt_ago')) {
    /**
     * 相对时间（如 3 分钟前）
     */
    function fmt_ago(?string $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        $ts = strtotime($value);

        if ($ts === false) {
            return e($value);
        }

        $diff = time() - $ts;

        if ($diff < 0) {
            return date('Y-m-d H:i', $ts);
        }

        if ($diff < 60) {
            return '刚刚';
        }

        if ($diff < 3600) {
            return (int) floor($diff / 60) . ' 分钟前';
        }

        if ($diff < 86400) {
            return (int) floor($diff / 3600) . ' 小时前';
        }

        if ($diff < 2592000) {
            return (int) floor($diff / 86400) . ' 天前';
        }

        return date('Y-m-d', $ts);
    }
}

if (!function_exists('cut')) {
    /**
     * 文本截断（保留 UTF-8 安全）
     */
    function cut(?string $value, int $length = 40, string $suffix = '…'): string
    {
        $value = (string) $value;

        if (mb_strlen($value, 'UTF-8') <= $length) {
            return $value;
        }

        return mb_substr($value, 0, $length, 'UTF-8') . $suffix;
    }
}

if (!function_exists('num')) {
    /**
     * 数字千分位
     *
     * @param mixed $value
     */
    function num($value): string
    {
        return number_format((float) $value);
    }
}

if (!function_exists('selected')) {
    /**
     * @param mixed $a
     * @param mixed $b
     */
    function selected($a, $b): string
    {
        return (string) $a === (string) $b ? ' selected' : '';
    }
}

if (!function_exists('checked')) {
    /**
     * @param mixed $value
     */
    function checked($value, bool $compare = true): string
    {
        return ((bool) $value) === $compare ? ' checked' : '';
    }
}

if (!function_exists('nav_active')) {
    /**
     * 侧边栏高亮
     */
    function nav_active(string $current, string $target): string
    {
        return $current === $target ? ' is-active' : '';
    }
}

if (!function_exists('query_string')) {
    /**
     * 当前查询串（保留筛选条件，用于分页与排序）
     *
     * @param array<string,mixed> $overrides
     * @param array<int,string>   $drop
     */
    function query_string(array $overrides = [], array $drop = ['page']): string
    {
        return Request::buildQuery($overrides, $drop);
    }
}

if (!function_exists('duration_text')) {
    /**
     * 封禁/禁言时长文案
     *
     * @param array<string,mixed>|null $record
     */
    function duration_text(?array $record): string
    {
        if ($record === null) {
            return '—';
        }

        $days = (int) ($record['duration_days'] ?? 0);

        if ($days <= 0) {
            return '永久';
        }

        $expires = (string) ($record['expires_at'] ?? '');

        if ($expires === '') {
            return $days . ' 天';
        }

        return $days . ' 天（至 ' . fmt_dt($expires) . '）';
    }
}