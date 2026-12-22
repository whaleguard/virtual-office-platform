<?php
function oauth_begin(): void
{
    // www 등 다른 주소로 들어오면 돌아올 때 로그인 정보가 안 이어지므로 대표 주소로 먼저 옮김
    $host = parse_url(url(), PHP_URL_HOST);
    if ($host && strcasecmp($host, (string) preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? $host)) !== 0) redirect(url(ltrim($_SERVER['REQUEST_URI'] ?? '/', '/')));
    $_SESSION['oauth_state'] = bin2hex(random_bytes(16));
    $next = (string) ($_GET['next'] ?? '/mypage/');
    $_SESSION['oauth_next'] = preg_match('#^/[^/]#', $next) ? $next : '/mypage/';
}

function oauth_check_state(): void
{
    if (empty($_GET['state']) || !hash_equals($_SESSION['oauth_state'] ?? '', (string) $_GET['state'])) oauth_fail();
    unset($_SESSION['oauth_state']);
}

function oauth_fail(): void
{
    flash('간편 로그인에 실패했어요. 다시 시도해 주세요.', 'err');
    redirect('/login.php');
}

/**
 * 간편 로그인 마무리
 * - 이미 연결된 계정이면 로그인
 * - 같은 이메일의 일반 회원이 있으면, 서비스가 "확인된 이메일"이라고 알려 준 경우에만 그 계정으로 로그인
 *   (남의 이메일로 만든 소셜 계정으로 들어오는 것을 막기 위함. 관리자·건물주·지사 계정은 자동 연결하지 않음)
 * - 처음이면 약관 동의·연락처를 받는 /oauth/join.php 로
 */
function oauth_finish(string $provider, string $pid, string $email, bool $verified, string $name, string $phone): void
{
    $email = strtolower(trim($email));
    $u = row('SELECT * FROM users WHERE provider = ? AND provider_id = ?', [$provider, $pid]);
    if (!$u && $email !== '' && ($same = row('SELECT * FROM users WHERE email = ?', [$email]))) {
        if (!$verified || $same['role'] !== 'user') { flash('이미 이메일로 가입된 계정이에요. 이메일과 비밀번호로 로그인해 주세요.', 'err'); redirect('/login.php'); }
        $u = $same;
        if (!$u['provider']) update('users', ['provider' => $provider, 'provider_id' => $pid], 'id = ?', [$u['id']]);
    }
    if (!$u) {
        $_SESSION['oauth_new'] = ['provider' => $provider, 'provider_id' => $pid, 'email' => $email, 'name' => $name, 'phone' => phone_fmt((string) preg_replace('/^\+82\s?/', '0', $phone)), 'at' => time()];
        redirect('/oauth/join.php');
    }
    if ($u['status'] !== 'active') { flash('이용이 제한된 계정입니다.', 'err'); redirect('/login.php'); }
    login_user((int) $u['id']);
    oauth_go();
}

function oauth_go(): void
{
    $next = $_SESSION['oauth_next'] ?? '/mypage/';
    unset($_SESSION['oauth_next'], $_SESSION['oauth_new']);
    redirect($next);
}
