<?php
// /ref/CODE (.htaccess 로 ?code= 로 전달) → 쿠키 저장 후 메인으로
require dirname(__DIR__) . '/inc/boot.php';
$code = strtolower((string) ($_GET['code'] ?? ''));
if (preg_match('/^[a-z0-9]{4,16}$/', $code) && val('SELECT 1 FROM users WHERE ref_code = ?', [$code])) {
    setcookie('vop_ref', $code, time() + 86400 * (int) setting('referral_window_days', '90'), '/', '', false, true);
}
redirect('/?from=ref');
