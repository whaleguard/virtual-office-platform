<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('STORAGE', ROOT . '/storage');

$cfgFile = ROOT . '/config.php';
if (!is_file($cfgFile)) {
    if (strpos($_SERVER['SCRIPT_NAME'] ?? '', '/install/') === false) {
        header('Location: /install/');
        exit;
    }
    $GLOBALS['CFG'] = require ROOT . '/config.sample.php';
} else {
    $GLOBALS['CFG'] = require $cfgFile;
}

date_default_timezone_set(cfg('app.timezone', 'Asia/Seoul'));
error_reporting(E_ALL);
ini_set('display_errors', cfg('app.debug') ? '1' : '0');

if (session_status() !== PHP_SESSION_ACTIVE && PHP_SAPI !== 'cli') {
    session_name('VOPSESS');
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
        'secure' => (($_SERVER['HTTPS'] ?? '') === 'on'),
    ]);
    session_start();
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/notify.php';
require __DIR__ . '/toss.php';
require __DIR__ . '/billing.php';

// 추천 코드 쿠키 저장 (?ref=CODE 또는 /ref/CODE)
if (!empty($_GET['ref']) && preg_match('/^[a-z0-9]{4,16}$/i', $_GET['ref'])) {
    setcookie('vop_ref', strtolower($_GET['ref']), time() + 86400 * (int) setting('referral_window_days', '90'), '/', '', false, true);
    $_COOKIE['vop_ref'] = strtolower($_GET['ref']);
}

function cfg(string $key, $default = null)
{
    $v = $GLOBALS['CFG'];
    foreach (explode('.', $key) as $p) {
        if (!is_array($v) || !array_key_exists($p, $v)) return $default;
        $v = $v[$p];
    }
    return $v;
}
