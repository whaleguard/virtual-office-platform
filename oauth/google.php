<?php
require dirname(__DIR__) . '/inc/boot.php';
require __DIR__ . '/common.php';

$id = api_key('google.client_id');
if (!$id) { flash('구글 로그인이 아직 설정되지 않았어요.', 'err'); redirect('/login.php'); }
$redirect = url('oauth/google.php');

if (!isset($_GET['code'])) {
    if (isset($_GET['error'])) oauth_fail();
    oauth_begin();
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(['client_id' => $id, 'redirect_uri' => $redirect, 'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $_SESSION['oauth_state'], 'prompt' => 'select_account']));
}
oauth_check_state();
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_POSTFIELDS => http_build_query([
    'grant_type' => 'authorization_code', 'client_id' => $id, 'client_secret' => api_key('google.client_secret'), 'redirect_uri' => $redirect, 'code' => $_GET['code'],
])]);
$tok = json_decode((string) curl_exec($ch), true); curl_close($ch);
if (empty($tok['access_token'])) oauth_fail();
$ch = curl_init('https://openidconnect.googleapis.com/v1/userinfo');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok['access_token']]]);
$me = json_decode((string) curl_exec($ch), true); curl_close($ch);
if (empty($me['sub'])) oauth_fail();
oauth_finish('google', (string) $me['sub'], $me['email'] ?? '', !empty($me['email_verified']), $me['name'] ?? '', '');
