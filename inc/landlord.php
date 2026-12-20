<?php
/**
 * 건물주: 본사가 등록(지점 연결) → 비밀번호 설정 링크 발송
 *   → 건물주가 지점별 "주소지 사용 승낙서"에 전자서명
 *   → 건물주 화면에서 지점별 입점(계약중) 현황·결제액·정산금 확인
 *   → 월 정산 (결제액의 % 또는 지점당 월 고정액) : 지사 정산과 같은 날짜 규칙
 * 지사 지점은 지사 계약서 + 건물주 승낙서(건물주가 연결된 경우)가 모두 있어야 사이트에 공개된다.
 */

function landlord_share_label(array $l): string
{
    return match ($l['share_type']) {
        'percent' => '결제액의 ' . (int) $l['share_value'] . '%',
        'fixed' => '지점당 월 ' . won($l['share_value']),
        default => '정산 없음',
    };
}

function require_landlord(): array
{
    $u = user();
    if (!$u) redirect('/owner/login.php');
    $lid = 0;
    if ($u['role'] === 'landlord') $lid = (int) $u['landlord_id'];
    elseif (in_array($u['role'], ['admin', 'staff'], true)) {
        if (input('lid')) $_SESSION['as_landlord'] = (int) input('lid');
        $lid = (int) ($_SESSION['as_landlord'] ?? 0);
        if (!$lid) redirect('/admin/landlords.php');
    }
    $l = $lid ? row('SELECT * FROM landlords WHERE id = ?', [$lid]) : null;
    if (!$l) redirect('/owner/login.php');
    $l['_viewer'] = $u;
    return $l;
}

function landlord_branches(int $lid): array
{
    return rows('SELECT b.*, lc.signed_at consent_at, lc.sign_name consent_name, lc.sign_hash consent_hash, p.company_name partner_name
        FROM branches b LEFT JOIN landlord_consents lc ON lc.branch_id = b.id AND lc.landlord_id = b.landlord_id LEFT JOIN partners p ON p.id = b.partner_id
        WHERE b.landlord_id = ? ORDER BY b.id', [$lid]);
}

/** 지사 지점 노출 = 지사 계약 운영중 + (건물주 없음 또는 건물주 승낙서 서명) */
function branch_sync_active(int $bid): void
{
    $b = row('SELECT b.*, p.status pst FROM branches b LEFT JOIN partners p ON p.id = b.partner_id WHERE b.id = ?', [$bid]);
    if (!$b || !$b['partner_id']) return; // 직영점은 관리자가 직접 관리
    $ok = $b['pst'] === 'active' && (!$b['landlord_id'] || val('SELECT 1 FROM landlord_consents WHERE landlord_id = ? AND branch_id = ?', [$b['landlord_id'], $bid]));
    update('branches', ['active' => $ok ? 1 : 0], 'id = ?', [$bid]);
}

/** 본사가 건물주 등록 → 로그인 계정 + 비밀번호 설정 링크. 반환: [landlord_id, link] */
function landlord_create(array $d, array $branchIds): array
{
    $email = strtolower(trim($d['email']));
    $exist = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($exist && $exist['role'] !== 'user' && $exist['role'] !== 'landlord') throw new RuntimeException('이미 본사·지사 계정으로 쓰는 이메일이에요.');
    db()->beginTransaction();
    try {
        $lid = insert('landlords', ['name' => $d['name'], 'company_name' => $d['company_name'], 'biz_no' => $d['biz_no'], 'phone' => $d['phone'], 'email' => $email, 'share_type' => $d['share_type'], 'share_value' => (int) $d['share_value']]);
        if ($exist) $uid = (int) $exist['id'];
        else $uid = create_user(['email' => $email, 'name' => $d['name'], 'phone' => $d['phone']]);
        update('users', ['role' => 'landlord', 'landlord_id' => $lid], 'id = ?', [$uid]);
        foreach ($branchIds as $bid) { update('branches', ['landlord_id' => $lid], 'id = ?', [(int) $bid]); branch_sync_active((int) $bid); }
        $t = bin2hex(random_bytes(24));
        q('DELETE FROM password_resets WHERE user_id = ?', [$uid]);
        insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $uid, 'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    $link = url('/reset.php?t=' . $t);
    alimtalk('landlord_invite', $d['phone'], ['건물주명' => $d['name'], '링크' => $link], $uid,
        "[" . brand() . "] {$d['name']}님, 건물주 화면 비밀번호 설정 링크예요. 로그인해서 주소지 사용 승낙서에 서명해 주세요. $link");
    send_mail($email, '[' . brand() . '] 건물주 화면 안내', '<p>' . e($d['name']) . '님, 아래 링크에서 비밀번호를 정하고 로그인해 주세요. 지점별 입점 현황과 정산금을 보실 수 있고, 주소지 사용 승낙서에 서명하실 수 있어요. (7일 안에 열어 주세요)</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
    return [$lid, $link];
}

function landlord_consent_text(array $l, array $b): string
{
    $hq = setting('company_name') ?: brand();
    $op = $b['partner_name'] ? "{$b['partner_name']}(지사)와 {$hq}" : $hq;
    $share = landlord_share_label($l);
    return "1. 건물: {$b['address']} {$b['address_detail']} ({$b['name']})\n"
        . "2. 승낙 내용: 건물 소유자(임대인) {$l['name']}" . ($l['company_name'] ? "({$l['company_name']})" : '') . "은 위 장소를 {$op}이 비상주사무실(사업장 주소지) 용도로 사용하고, 계약 고객이 이 주소로 사업자등록을 하는 것을 승낙합니다.\n"
        . "3. 고객 수: " . ($b['capacity'] ? "최대 {$b['capacity']}개 업체까지" : '별도 한도 없이') . " 입점할 수 있으며, 입점 현황은 건물주 화면에서 언제든 확인할 수 있습니다.\n"
        . "4. 정산: {$share}" . ($l['share_type'] === 'none' ? '' : '을 매월 정산하여 다음 달 ' . (int) setting('partner_pay_day', '10') . '일에 지급합니다') . ".\n"
        . "5. 세무서 실사·우편물 수령은 운영자가 맡으며, 건물주에게 별도 업무를 요구하지 않습니다.\n"
        . "6. 승낙을 철회하려면 60일 전에 알려 주셔야 하며, 그 기간 동안 기존 고객이 주소를 옮길 수 있도록 협조합니다.";
}

function landlord_sign(array $l, int $bid, string $name): bool
{
    $b = null;
    foreach (landlord_branches((int) $l['id']) as $x) if ((int) $x['id'] === $bid) $b = $x;
    if (!$b || $b['consent_at']) return false;
    insert('landlord_consents', ['landlord_id' => $l['id'], 'branch_id' => $bid, 'signed_at' => date('Y-m-d H:i:s'), 'sign_name' => $name, 'sign_ip' => client_ip(),
        'sign_hash' => hash('sha256', landlord_consent_text($l, $b) . '|' . $name . '|' . date('c'))]);
    branch_sync_active($bid);
    if ($hq = setting('partner_notify_phone')) alimtalk('landlord_signed', $hq, ['건물주명' => $l['name'], '지점명' => $b['name']], null, "[건물주] {$l['name']}님이 {$b['name']} 주소지 사용 승낙서에 서명했어요.");
    return true;
}

/** 지점별 현황 (월 기준): 계약중 손님 수, 그 달 신규, 그 달 결제 건수·금액 */
function landlord_branch_stats(int $lid, string $month): array
{
    $from = $month . '-01'; $to = date('Y-m-d', strtotime($from . ' +1 month')); $end = date('Y-m-d', strtotime($to . ' -1 day'));
    $asOf = $month === date('Y-m') ? date('Y-m-d') : $end;
    return rows('SELECT b.id, b.name, b.capacity, b.address, b.address_detail, b.active,
        (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status IN ("active","ended") AND c.start_date <= ? AND c.end_date >= ?) tenants,
        (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status IN ("active","ended") AND c.start_date >= ? AND c.start_date < ?) new_n,
        (SELECT COUNT(*) FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id = b.id AND pm.status = "done" AND pm.paid_at >= ? AND pm.paid_at < ?) pay_n,
        (SELECT COALESCE(SUM(pm.amount),0) FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id = b.id AND pm.status = "done" AND pm.paid_at >= ? AND pm.paid_at < ?) gross
        FROM branches b WHERE b.landlord_id = ? ORDER BY b.id', [$asOf, $asOf, $from, $to, $from, $to, $from, $to, $lid]);
}

function landlord_share_amount(array $l, int $gross, int $branches): int
{
    return match ($l['share_type']) { 'percent' => (int) round($gross * (int) $l['share_value'] / 100), 'fixed' => (int) $l['share_value'] * $branches, default => 0 };
}

function landlord_settle_build(string $month, ?int $only = null): int
{
    $n = 0;
    foreach (rows('SELECT * FROM landlords WHERE status = "active" AND share_type <> "none"' . ($only ? ' AND id = ' . (int) $only : '')) as $l) {
        $s = row('SELECT * FROM landlord_settlements WHERE landlord_id = ? AND month = ?', [$l['id'], $month]);
        if ($s && $s['status'] !== 'draft') continue;
        $st = landlord_branch_stats((int) $l['id'], $month);
        // 승낙서 서명한 지점만 정산 (서명 전 지점은 0)
        $signed = array_map('intval', array_column(rows('SELECT branch_id FROM landlord_consents WHERE landlord_id = ? AND signed_at < ?', [$l['id'], date('Y-m-d', strtotime($month . '-01 +1 month'))]), 'branch_id'));
        $g = $pn = $nb = 0;
        foreach ($st as $b) if (in_array((int) $b['id'], $signed, true)) { $g += (int) $b['gross']; $pn += (int) $b['pay_n']; $nb++; }
        if (!$nb && !$s) continue;
        $d = ['pay_count' => $pn, 'gross' => $g, 'share' => landlord_share_amount($l, $g, $nb), 'basis' => landlord_share_label($l) . ($l['share_type'] === 'fixed' ? " × {$nb}곳" : '')];
        if ($s) update('landlord_settlements', $d, 'id = ?', [$s['id']]); else insert('landlord_settlements', $d + ['landlord_id' => $l['id'], 'month' => $month]);
        $n++;
    }
    return $n;
}

function landlord_settle_confirm(int $sid): bool
{
    $s = row('SELECT s.*, l.name, l.phone FROM landlord_settlements s JOIN landlords l ON l.id = s.landlord_id WHERE s.id = ? AND s.status = "draft"', [$sid]);
    if (!$s) return false;
    update('landlord_settlements', ['status' => 'confirmed', 'confirmed_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
    alimtalk('landlord_settle', $s['phone'], ['건물주명' => $s['name'], '정산월' => $s['month'], '정산금' => won($s['share'])], null,
        "[" . brand() . "] {$s['name']}님, {$s['month']} 정산금 " . won($s['share']) . "이 확정됐어요. 다음 달 " . (int) setting('partner_pay_day', '10') . "일에 보내드려요.");
    return true;
}

/** 이름 가운데 가리기: 스튜디오하루 → 스튜**루 */
function mask_name(string $s): string
{
    $s = trim($s); $n = mb_strlen($s);
    if ($n <= 1) return $s;
    if ($n === 2) return mb_substr($s, 0, 1) . '*';
    $keep = max(1, (int) floor($n / 3));
    return mb_substr($s, 0, $keep) . str_repeat('*', $n - $keep - 1) . mb_substr($s, -1);
}

function lo_head(string $title, string $active, array $l): void
{
    $isHq = $l['_viewer']['role'] !== 'landlord';
    $todo = (int) val('SELECT COUNT(*) FROM branches b LEFT JOIN landlord_consents lc ON lc.branch_id = b.id AND lc.landlord_id = b.landlord_id WHERE b.landlord_id = ? AND lc.id IS NULL', [$l['id']]);
    $items = [['/owner/', '입점 현황', 'home'], ['/owner/settlements.php', '정산금', 'settle'], ['/owner/consent.php', '주소지 사용 승낙서', 'consent', $todo], ['/owner/account.php', '정산 계좌', 'account']];
    ?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<title><?= e($title) ?> · 건물주 · <?= e(brand()) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=9"><link rel="stylesheet" href="/assets/css/admin.css?v=7">
</head><body class="ad pt">
<?php if ($isHq): ?><div class="pt-hq">본사에서 <b><?= e($l['name']) ?></b> 건물주 화면을 보고 있어요 · <a href="/admin/landlords.php?id=<?= (int) $l['id'] ?>">본사 관리자로 돌아가기</a></div><?php endif; ?>
<header class="ad-top">
  <div class="ad-top-in">
    <a class="ad-logo" href="/owner/"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>"><small>건물주</small></a>
    <div class="pt-name"><?= e($l['name']) ?><?= $l['company_name'] ? ' · ' . e($l['company_name']) : '' ?></div>
    <div class="ad-util"><a href="/logout.php">로그아웃</a></div>
  </div>
  <nav class="ad-sub" aria-label="건물주 메뉴"><div class="ad-top-in">
    <?php foreach ($items as $it): ?><a href="<?= e($it[0]) ?>" class="<?= $it[2] === $active ? 'on' : '' ?>"<?= $it[2] === $active ? ' aria-current="page"' : '' ?>><?= e($it[1]) ?><?php if (!empty($it[3])): ?><span class="b"><?= (int) $it[3] ?></span><?php endif; ?></a><?php endforeach; ?>
  </div></nav>
</header>
<main class="mp-main ad-main" id="main">
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" style="margin:0 0 16px" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
}

function lo_foot(): void
{
    echo '</main><script src="/assets/js/app.js?v=1" defer></script></body></html>';
}
