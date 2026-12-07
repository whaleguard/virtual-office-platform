<?php
function oauth_begin(): void
{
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

function oauth_finish(string $provider, string $pid, string $email, string $name, string $phone): void
{
    $u = row('SELECT * FROM users WHERE provider = ? AND provider_id = ?', [$provider, $pid]);
    if (!$u && $email) {
        $u = row('SELECT * FROM users WHERE email = ?', [strtolower($email)]);
        if ($u) update('users', ['provider' => $provider, 'provider_id' => $pid], 'id = ?', [$u['id']]);
    }
    if (!$u) {
        $email = $email ?: ($provider . '_' . $pid . '@social.local');
        $phone = preg_replace('/^\+82\s?/', '0', $phone);
        $id = create_user(['email' => $email, 'name' => $name, 'phone' => phone_fmt((string) $phone), 'provider' => $provider, 'provider_id' => $pid]);
        $u = ['id' => $id, 'status' => 'active'];
    }
    if ($u['status'] !== 'active') { flash('이용이 제한된 계정입니다.', 'err'); redirect('/login.php'); }
    login_user((int) $u['id']);
    $next = $_SESSION['oauth_next'] ?? '/mypage/';
    unset($_SESSION['oauth_next']);
    $fresh = row('SELECT phone FROM users WHERE id = ?', [$u['id']]);
    if (empty($fresh['phone'])) { flash('알림을 받으려면 휴대폰 번호를 등록해 주세요.'); redirect('/mypage/settings.php'); }
    redirect($next);
}
