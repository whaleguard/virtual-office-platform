<?php
require dirname(__DIR__) . '/inc/boot.php';
require __DIR__ . '/common.php';

$key = api_key('kakao.rest_key');
if (!$key) { flash('카카오 로그인이 아직 설정되지 않았어요.', 'err'); redirect('/login.php'); }
$redirect = url('oauth/kakao.php');

if (!isset($_GET['code'])) {
    oauth_begin();
    redirect('https://kauth.kakao.com/oauth/authorize?' . http_build_query(['client_id' => $key, 'redirect_uri' => $redirect, 'response_type' => 'code', 'state' => $_SESSION['oauth_state']]));
}
oauth_check_state();
$ch = curl_init('https://kauth.kakao.com/oauth/token');
curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_POSTFIELDS => http_build_query(array_filter([
    'grant_type' => 'authorization_code', 'client_id' => $key, 'redirect_uri' => $redirect, 'code' => $_GET['code'], 'client_secret' => api_key('kakao.client_secret'),
]))]);
$tok = json_decode((string) curl_exec($ch), true); curl_close($ch);
if (empty($tok['access_token'])) oauth_fail();
$ch = curl_init('https://kapi.kakao.com/v2/user/me');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok['access_token']]]);
$me = json_decode((string) curl_exec($ch), true); curl_close($ch);
if (empty($me['id'])) oauth_fail();
$acc = $me['kakao_account'] ?? [];
$ok = !empty($acc['is_email_valid']) && !empty($acc['is_email_verified']);
oauth_finish('kakao', (string) $me['id'], $acc['email'] ?? '', $ok, $acc['name'] ?? ($acc['profile']['nickname'] ?? ''), $acc['phone_number'] ?? '');
