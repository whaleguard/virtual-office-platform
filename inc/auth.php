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
    return $u;
}

function login_user(int $id): void
{
    session_regenerate_id(true);
    $_SESSION['uid'] = $id;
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
