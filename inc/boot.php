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

// www 로 들어오면 대표 주소로. 로그인 정보가 주소별로 따로 저장돼 결제·로그인 뒤 풀리는 것을 막음
if (PHP_SAPI !== 'cli' && in_array($_SERVER['REQUEST_METHOD'] ?? '', ['GET', 'HEAD'], true)) {
    $main = (string) parse_url((string) cfg('app.url'), PHP_URL_HOST);
    if ($main !== '' && strtolower((string) ($_SERVER['HTTP_HOST'] ?? '')) === 'www.' . $main) {
        header('Location: ' . rtrim((string) cfg('app.url'), '/') . $_SERVER['REQUEST_URI'], true, 301);
        exit;
    }
}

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
