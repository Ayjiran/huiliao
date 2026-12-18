<?php

/**
 * 幻隐 IM 管理后台 · 运行配置
 *
 * 本文件由后台自动生成，请勿手工修改。
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

// 防止通过浏览器直接访问配置文件（部分环境不读取 .htaccess，此处做运行时兜底）。
defined('HYIM_BOOTSTRAPPED') || exit('Access denied.');

return array (
  'app' => 
  array (
    'name' => '幻隐 IM 管理后台',
    'brand' => '长春幻隐网络科技有限公司',
    'site' => 'https://www.ayjrw.cn',
    'download' => 'https://im.ayjrw.cn/app.php',
    'product' => '幻隐即时通讯',
    'timezone' => 'Asia/Shanghai',
    'debug' => false,
    'super_admin_id' => 1,
    'session_name' => 'HYIM_ADMIN_SID',
    'session_lifetime' => 43200,
    'idle_timeout' => 1800,
  ),
  'db' => 
  array (
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'huiliao',
    'user' => 'huiliao',
    'pass' => 'huiliao',
    'charset' => 'utf8mb4',
    'prefix' => '',
  ),
  'notify' => 
  array (
    'mail' => 
    array (
      'host' => 'smtp.163.com',
      'port' => 465,
      'secure' => 'ssl',
      'username' => 'huanyinfxin@163.com',
      'password' => 'RTCyNc9V2Q8q29kv',
      'from_name' => '绘聊 - 幻隐网络科技',
    ),
    'apns' => 
    array (
      'bundle_id' => 'com.huanyin.huiliao',
      'env' => 'development',
    ),
    'push_secret' => '',
  ),
);