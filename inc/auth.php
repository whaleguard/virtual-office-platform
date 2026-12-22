<?php
function user(): ?array
{
    static $u = false;
    if ($u !== false) return $u;
    $id = $_SESSION['uid'] ?? null;
    $u = $id ? row('SELECT * FROM users WHERE id = ? AND status = "active"', [$id]) : null;
    return $u;
}

function uid(): int
{
    return (int) (user()['id'] ?? 0);
}

function require_login(): array
{
    $u = user();
    if (!$u) redirect('/login.php?next=' . urlencode($_SERVER['REQUEST_URI'] ?? '/'));
    return $u;
}

function require_admin(): array
{
    $u = user();
    if (!$u || !in_array($u['role'], ['admin', 'staff'], true)) redirect('/admin/login.php');
    // 비밀번호가 바뀌면 다른 기기에 남아 있던 관리자 로그인은 풀림
    $mark = pw_mark($u['password_hash']);
    if (!hash_equals($_SESSION['pw_mark'] ??= $mark, $mark)) {
        unset($_SESSION['uid'], $_SESSION['pw_mark']);
        redirect('/admin/login.php');
    }
    return $u;
}

/** 최고 관리자만 쓰는 화면 */
function require_owner_admin(): array
{
    $u = require_admin();
    if ($u['role'] !== 'admin') { flash('관리자 권한이 있어야 볼 수 있어요.', 'err'); redirect('/admin/'); }
    return $u;
}

function pw_mark(?string $hash): string
{
    return substr(hash('sha256', (string) $hash), 0, 16);
}

/** 비밀번호 저장. 지금 로그인한 본인이면 로그인은 유지 */
function set_password(int $id, string $pw): void
{
    $hash = password_hash($pw, PASSWORD_DEFAULT);
    update('users', ['password_hash' => $hash], 'id = ?', [$id]);
    q('DELETE FROM password_resets WHERE user_id = ?', [$id]);
    if ((int) ($_SESSION['uid'] ?? 0) === $id) $_SESSION['pw_mark'] = pw_mark($hash);
}

/** 권한에 맞는 첫 화면 */
function home_for(?string $role): string
{
    return ['admin' => '/admin/', 'staff' => '/admin/', 'partner' => '/partner/', 'landlord' => '/owner/'][$role ?? ''] ?? '/mypage/';
}

/** 15분 안에 한 주소에서 10번, 한 계정에 50번 틀리면 잠시 막음 */
function login_blocked(string $email): bool
{
    $since = date('Y-m-d H:i:s', time() - 900);
    return (int) val('SELECT COUNT(*) FROM login_fails WHERE ip = ? AND created_at > ?', [client_ip(), $since]) >= 10
        || (int) val('SELECT COUNT(*) FROM login_fails WHERE email = ? AND created_at > ?', [mb_substr($email, 0, 190), $since]) >= 50;
}

function login_failed(string $email): void
{
    insert('login_fails', ['ip' => client_ip(), 'email' => mb_substr($email, 0, 190), 'created_at' => date('Y-m-d H:i:s')]);
    if (random_int(1, 50) === 1) q('DELETE FROM login_fails WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
}

/** 이메일·비밀번호 로그인 공통. 성공하면 회원, 실패하면 null 과 안내 문구 */
function password_login(string $email, string $pw, ?array $roles, string &$err): ?array
{
    $email = strtolower(trim($email));
    if (login_blocked($email)) { $err = '로그인 시도가 너무 많아요. 15분 뒤에 다시 시도해 주세요.'; return null; }
    $u = row('SELECT * FROM users WHERE email = ? AND status = "active"', [$email]);
    if ($u && $u['password_hash'] && ($roles === null || in_array($u['role'], $roles, true)) && password_verify($pw, $u['password_hash'])) {
        q('DELETE FROM login_fails WHERE ip = ? AND email = ?', [client_ip(), $email]);
        login_user((int) $u['id']);
        return $u;
    }
    login_failed($email);
    $err = '이메일 또는 비밀번호가 맞지 않아요.';
    return null;
}

/** 회원 탈퇴 처리 (본인·관리자 공통). 계약·결제 기록은 남김 */
function withdraw_user(int $id): bool
{
    if (val('SELECT 1 FROM contracts WHERE user_id = ? AND status IN ("paid","active")', [$id])) return false;
    update('users', ['status' => 'withdrawn', 'email' => 'withdrawn_' . $id . '_' . time() . '@deleted.local', 'name' => '', 'phone' => '', 'provider_id' => null, 'password_hash' => null, 'admin_memo' => null], 'id = ?', [$id]);
    q('DELETE FROM password_resets WHERE user_id = ?', [$id]);
    return true;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
    $_SESSION['pw_mark'] = pw_mark(val('SELECT password_hash FROM users WHERE id = ?', [$id]));
    update('users', ['last_login_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

function create_user(array $d): int
{
    do { $code = rand_code(6); } while (val('SELECT 1 FROM users WHERE ref_code = ?', [$code]));
    $ref = null;
    if (!empty($_COOKIE['vop_ref'])) {
        $ref = val('SELECT id FROM users WHERE ref_code = ?', [$_COOKIE['vop_ref']]);
    }
    return insert('users', [
        'email' => strtolower($d['email']),
        'password_hash' => isset($d['password']) ? password_hash($d['password'], PASSWORD_DEFAULT) : null,
        'name' => $d['name'] ?? '',
        'phone' => $d['phone'] ?? '',
        'marketing_agree' => !empty($d['marketing']) ? 1 : 0,
        'ref_code' => $code,
        'referred_by' => $ref ?: null,
        'referred_at' => $ref ? date('Y-m-d H:i:s') : null,
        'provider' => $d['provider'] ?? null,
        'provider_id' => $d['provider_id'] ?? null,
    ]);
}

/** 추천 할인 대상인지: 추천인으로 가입 + 추천 기간 내 + 첫 결제 */
function referral_discount_rate(array $u): int
{
    if (empty($u['referred_by']) || empty($u['referred_at'])) return 0;
    $days = (int) setting('referral_window_days', '90');
    if (strtotime($u['referred_at']) < time() - $days * 86400) return 0;
    $paid = (int) val('SELECT COUNT(*) FROM payments WHERE user_id = ? AND status = "done"', [$u['id']]);
    return $paid === 0 ? (int) setting('referral_discount', '10') : 0;
}
