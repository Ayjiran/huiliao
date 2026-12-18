<?php

/**
 * 配置读取器
 *
 * 负责加载 config/config.php（安装向导生成），提供点号路径读取。
 * 配置文件缺失或格式错误时给出友好异常，绝不输出堆栈给最终用户。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Config
{
    /** @var array<string,mixed>|null */
    private static ?array $items = null;

    private static string $loadedPath = '';

    /**
     * 配置文件绝对路径
     */
    public static function path(): string
    {
        return ROOT_DIR . '/config/config.php';
    }

    /**
     * 配置文件是否存在
     */
    public static function exists(): bool
    {
        return is_file(self::path());
    }

    /**
     * 加载配置，返回是否成功
     */
    public static function load(?string $path = null): bool
    {
        $path = $path ?? self::path();

        if (!is_file($path) || !is_readable($path)) {
            return false;
        }

        /** @var mixed $data */
        $data = require $path;

        if (!is_array($data)) {
            return false;
        }

        self::$items = $data;
        self::$loadedPath = $path;

        return true;
    }

    /**
     * 直接注入配置数组（安装流程使用）
     *
     * @param array<string,mixed> $data
     */
    public static function inject(array $data): void
    {
        self::$items = $data;
    }

    public static function loadedPath(): string
    {
        return self::$loadedPath;
    }

    /**
     * 点号路径读取，如 Config::get('db.host')
     *
     * @param mixed $default
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        if (self::$items === null) {
            self::load();
        }

        $cursor = self::$items ?? [];

        foreach (explode('.', $key) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }

        return $cursor;
    }

    /**
     * @return array<string,mixed>
     */
    public static function all(): array
    {
        if (self::$items === null) {
            self::load();
        }

        return self::$items ?? [];
    }

    /**
     * 写入配置（与现有配置深合并后整体落盘，原子替换避免写坏文件）
     *
     * @param array<string,mixed> $overrides 形如 ['notify' => ['mail' => '...']]
     */
    public static function save(array $overrides): void
    {
        if (self::$items === null) {
            self::load();
        }

        $data = self::merge(self::$items ?? [], $overrides);

        $php = "<?php\n\n"
            . "/**\n"
            . " * 幻隐 IM 管理后台 · 运行配置\n"
            . " *\n"
            . " * 本文件由后台自动生成，请勿手工修改。\n"
            . " * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn\n"
            . " */\n\n"
            . "declare(strict_types=1);\n\n"
            . "// 防止通过浏览器直接访问配置文件（部分环境不读取 .htaccess，此处做运行时兜底）。\n"
            . "defined('HYIM_BOOTSTRAPPED') || exit('Access denied.');\n\n"
            . 'return ' . var_export($data, true) . ";\n";

        $path = self::path();
        $dir = dirname($path);

        if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new \RuntimeException('配置目录创建失败：' . $dir);
        }

        $tmp = $path . '.tmp' . bin2hex(random_bytes(4));

        if (file_put_contents($tmp, $php, LOCK_EX) === false) {
            @unlink($tmp);

            throw new \RuntimeException('配置文件写入失败，请检查 config/ 目录权限。');
        }

        @chmod($tmp, 0640);

        if (!@rename($tmp, $path)) {
            @unlink($tmp);

            throw new \RuntimeException('配置文件保存失败（重命名被拒绝）。');
        }

        self::$items = $data;
        self::$loadedPath = $path;
    }

    /**
     * 递归合并数组（后者覆盖前者的同名标量键）
     *
     * @param array<string,mixed> $base
     * @param array<string,mixed> $overrides
     * @return array<string,mixed>
     */
    private static function merge(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (is_array($value) && isset($base[$key]) && is_array($base[$key])) {
                $base[$key] = self::merge($base[$key], $value);

                continue;
            }

            $base[$key] = $value;
        }

        return $base;
    }

    /**
     * 数据库连接参数（带默认值兜底）
     *
     * @return array{host:string,port:int,name:string,user:string,pass:string,charset:string,prefix:string}
     */
    public static function db(): array
    {
        return [
            'host'    => (string) self::get('db.host', '127.0.0.1'),
            'port'    => (int) self::get('db.port', 3306),
            'name'    => (string) self::get('db.name', ''),
            'user'    => (string) self::get('db.user', ''),
            'pass'    => (string) self::get('db.pass', ''),
            'charset' => (string) self::get('db.charset', 'utf8mb4'),
            'prefix'  => (string) self::get('db.prefix', ''),
        ];
    }
}