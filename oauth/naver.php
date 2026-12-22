<?php
require dirname(__DIR__) . '/inc/boot.php';
require __DIR__ . '/common.php';

$id = api_key('naver.client_id');
if (!$id) { flash('네이버 로그인이 아직 설정되지 않았어요.', 'err'); redirect('/login.php'); }
$redirect = url('oauth/naver.php');

if (!isset($_GET['code'])) {
    oauth_begin();
    redirect('https://nid.naver.com/oauth2.0/authorize?' . http_build_query(['client_id' => $id, 'redirect_uri' => $redirect, 'response_type' => 'code', 'state' => $_SESSION['oauth_state']]));
}
oauth_check_state();
$res = http_get('https://nid.naver.com/oauth2.0/token?' . http_build_query(['grant_type' => 'authorization_code', 'client_id' => $id, 'client_secret' => api_key('naver.client_secret'), 'code' => $_GET['code'], 'state' => $_GET['state']]));
$tok = $res['json'];
if (empty($tok['access_token'])) oauth_fail();
$ch = curl_init('https://openapi.naver.com/v1/nid/me');
curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok['access_token']]]);
$me = json_decode((string) curl_exec($ch), true)['response'] ?? []; curl_close($ch);
if (empty($me['id'])) oauth_fail();
oauth_finish('naver', (string) $me['id'], $me['email'] ?? '', false, $me['name'] ?? '', $me['mobile'] ?? '');
