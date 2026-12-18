<?php

/**
 * 幻隐即时通讯 · 安装向导入口
 *
 * 流程：免责声明与环境自检 → 数据库配置与连通性检测 → 冲突处理（跳过 / 强制重装）
 *      → 建表初始化 → 完成页（进入后台 / APP 下载）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Session;
use App\Install\Installer;

require_once dirname(__DIR__) . '/app/bootstrap.php';

$installer = new Installer(dirname(__DIR__));
$brand = Installer::brand();

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/install/index.php'));
$installUrl = rtrim(dirname($scriptName), '/');
if ($installUrl === '.' || $installUrl === '') {
    $installUrl = '/install';
}
$rootUrl = rtrim(dirname($installUrl), '/');
if ($rootUrl === '/' || $rootUrl === '.') {
    $rootUrl = '';
}

$adminUrl = $rootUrl . '/index.php?route=dashboard';
$loginUrl = $rootUrl . '/index.php?route=auth.login';

$csrfToken = Csrf::token();
$errors = [];
$test = null;
$installResult = null;
$step = Request::int('step', 1, 1, 4);
$action = Request::str('action', '', 32, true);

// 会话中的安装状态
$consent = (string) Session::get('install_consent', '');
$pendingCfg = Session::get('install_cfg', []);
if (!is_array($pendingCfg)) {
    $pendingCfg = [];
}

$values = Installer::defaults();
foreach (Installer::defaults() as $key => $default) {
    $values[$key] = (string) ($pendingCfg[$key] ?? $default);
}

$installed = $installer->installed();
$finished = Session::get('install_result', null);
if (!is_array($finished)) {
    $finished = null;
}

/**
 * 渲染安装页
 */
$render = static function (string $view, array $data) use ($brand, $rootUrl, $installUrl, $csrfToken): void {
    $viewFile = __DIR__ . '/views/' . $view . '.php';
    if (!is_file($viewFile)) {
        http_response_code(500);
        echo '安装视图缺失：' . htmlspecialchars($view, ENT_QUOTES, 'UTF-8');
        return;
    }

    $payload = array_merge([
        'brand'      => $brand,
        'rootUrl'    => $rootUrl,
        'installUrl' => $installUrl,
        'csrfToken'  => $csrfToken,
        'productName' => $brand['product'],
    ], $data);

    extract($payload, EXTR_SKIP);
    require $viewFile;
};

// ---------------------------------------------------------------- POST 处理
$csrfFailed = false;

if (Request::isPost()) {
    try {
        Csrf::mustVerify();
    } catch (\RuntimeException $csrf) {
        $csrfFailed = true;
        $errors['csrf'] = '页面已过期或提交来源校验未通过，请刷新页面后重新提交。';
    }
}

if (Request::isPost() && !$csrfFailed) {
    if ($action === 'consent') {
        $agree = Request::bool('agree');
        if (!$agree) {
            $errors['agree'] = '请先阅读并勾选同意《聊天软件免责声明》，再进行环境检测与安装。';
            $step = 1;
        } else {
            Session::set('install_consent', date('c'));
            Session::set('install_consent_ip', Request::ip());
            Request::redirect($installUrl . '/index.php?step=2');
            return;
        }
    }

    if ($action === 'test' || $action === 'install') {
        if ($consent === '') {
            $errors['consent'] = '尚未同意免责声明，请返回上一步完成勾选。';
        }

        $normalized = Installer::normalize([
            'host'   => Request::str('host', '', 128, true),
            'port'   => Request::str('port', '3306', 8, true),
            'name'   => Request::str('name', '', 64, true),
            'user'   => Request::str('user', '', 64, true),
            'pass'   => (string) Request::post('pass', ''),
            'prefix' => Request::str('prefix', '', 24, true),
        ]);
        $values = $normalized['values'];
        $errors = array_merge($errors, $normalized['errors']);

        if ($errors === []) {
            $test = $installer->testConnection($values);
            if (!$test['ok']) {
                $errors['db'] = (string) $test['message'];
            } else {
                Session::set('install_cfg', $values);
                $pendingCfg = $values;
            }
        }

        if ($action === 'test') {
            $step = 2;
        } elseif ($errors === [] && is_array($test)) {
            if ($test['users_exist'] && $test['admin_exists']) {
                $step = 3;
            } else {
                $installResult = $installer->run($values, Installer::MODE_FRESH);
                Session::set('install_result', $installResult);
                Session::forget('install_cfg');
                Request::redirect($installUrl . '/index.php?step=4');
                return;
            }
        } else {
            $step = 2;
        }
    }

    if ($action === 'conflict') {
        if ($consent === '') {
            $errors['consent'] = '尚未同意免责声明，请返回第一步完成勾选。';
            $step = 1;
        } elseif ($pendingCfg === []) {
            $errors['db'] = '数据库连接信息已失效，请重新填写并检测。';
            $step = 2;
        } else {
            $mode = Request::str('mode', Installer::MODE_SKIP, 16, true);
            $confirm = Request::str('confirm', '', 16, true);

            if ($mode === Installer::MODE_FORCE && strtoupper($confirm) !== 'REINSTALL') {
                $errors['confirm'] = '强制重装会清空既有业务数据，请输入 REINSTALL 以确认。';
                $step = 3;
            } else {
                $installResult = $installer->run(
                    $pendingCfg,
                    $mode === Installer::MODE_FORCE ? Installer::MODE_FORCE : Installer::MODE_SKIP
                );
                Session::set('install_result', $installResult);
                Session::forget('install_cfg');
                Request::redirect($installUrl . '/index.php?step=4');
                return;
            }
        }
    }

    if ($action === 'unlock') {
        $confirm = Request::str('confirm', '', 16, true);
        if (strtoupper($confirm) !== 'REINSTALL') {
            $errors['confirm'] = '请先输入 REINSTALL，确认重新执行安装向导。';
        } else {
            $installer->removeLock();
            Session::forget('install_result');
            Session::forget('install_cfg');
            Session::forget('install_consent');
            Request::redirect($installUrl . '/index.php?step=1');
            return;
        }
    }
}

// ---------------------------------------------------------------- 状态守卫
$requirements = $installer->requirements();
$requirementFailed = $installer->requirementFailed($requirements);

if ($step >= 2 && $consent === '') {
    $errors['consent'] = '请先阅读并同意《聊天软件免责声明》。';
    $step = 1;
}

if ($step >= 2 && $requirementFailed) {
    $errors['env'] = '环境自检未通过，请先修复标记为必须的项目。';
    $step = 1;
}

// 已完成安装：展示已安装页（除非正在查看刚完成的结果）
if ($installed && $action !== 'unlock') {
    if ($step === 4 && is_array($finished)) {
        $render('result', [
            'step'    => 4,
            'result'  => $finished,
            'adminUrl' => $adminUrl,
            'loginUrl' => $loginUrl,
            'installed' => true,
        ]);
        return;
    }

    $lockInfo = [];
    $lockRaw = @file_get_contents($installer->lockPath());
    if (is_string($lockRaw) && $lockRaw !== '') {
        $decoded = json_decode(preg_replace('/^\/\*.*?\*\/\s*/s', '', $lockRaw) ?? '', true);
        if (is_array($decoded)) {
            $lockInfo = $decoded;
        }
    }

    $render('installed', [
        'step'     => 0,
        'lockInfo' => $lockInfo,
        'errors'   => $errors,
        'adminUrl' => $adminUrl,
        'loginUrl' => $loginUrl,
    ]);
    return;
}

// ---------------------------------------------------------------- GET 渲染
switch ($step) {
    case 3:
        if ($pendingCfg === []) {
            $render('database', [
                'step'    => 2,
                'values'  => $values,
                'errors'  => ['db' => '数据库连接信息已失效，请重新填写并检测。'],
                'test'    => null,
                'consent' => $consent,
            ]);
            return;
        }

        $render('conflict', [
            'step'    => 3,
            'values'  => $pendingCfg,
            'test'    => $test ?? $installer->testConnection($pendingCfg),
            'errors'  => $errors,
        ]);
        return;

    case 4:
        $render('result', [
            'step'      => 4,
            'result'    => is_array($finished) ? $finished : [
                'ok'      => false,
                'message' => '未找到本次安装结果，请重新执行安装流程。',
                'logs'    => [],
            ],
            'adminUrl'  => $adminUrl,
            'loginUrl'  => $loginUrl,
            'installed' => $installed,
        ]);
        return;

    case 2:
        $render('database', [
            'step'    => 2,
            'values'  => $values,
            'errors'  => $errors,
            'test'    => $test,
            'consent' => $consent,
        ]);
        return;

    default:
        $render('notice', [
            'step'         => 1,
            'requirements' => $requirements,
            'failed'       => $requirementFailed,
            'errors'       => $errors,
            'consent'      => $consent,
        ]);
        return;
}
