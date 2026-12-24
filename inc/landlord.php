<?php
/**
 * 건물주 (거래처 결정 12/21: "B안 — 건물주 직접 가입")
 *
 * 1) 건물주가 /owner/join.php 에서 직접 가입하며 공간(지점)을 등록 → 본사 승인 → 지점 공개
 *    (지사는 '소개한 지사'로만 기록)
 * 2) 손님 모집·계약·결제는 본사 시스템이 그대로 맡음
 * 3) 고객이 계약서에 서명하면 건물주에게 서명 링크(카톡) → 건물주가 그 고객의 주소지 사용 승낙서에 서명
 * 4) 건물주가 우편물 사진을 올리면 글자 인식 → AI 순서로 받는 고객을 찾아 자동 전달, 못 찾으면 본사 확인
 * 5) 건물주 정산금은 본사가 건물주에게 직접 지급 (결제액 % 또는 지점당 월 고정액)
 */

function landlord_share_label(array $l): string
{
    return match ($l['share_type']) {
        'percent' => '정산 대상 금액의 ' . (int) $l['share_value'] . '%',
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
    return rows('SELECT b.* FROM branches b WHERE b.landlord_id = ? ORDER BY b.id', [$lid]);
}

function landlord_branch_ids(int $lid, bool $approvedOnly = false): array
{
    return array_map('intval', array_column(rows('SELECT id FROM branches WHERE landlord_id = ?' . ($approvedOnly ? ' AND review_status = "approved"' : ''), [$lid]), 'id')) ?: [0];
}

/** 지사가 운영하는 지점: 지사 계약 운영중 + 본사 승인이면 공개 */
function branch_sync_active(int $bid): void
{
    $b = row('SELECT b.*, p.status pst FROM branches b LEFT JOIN partners p ON p.id = b.partner_id WHERE b.id = ?', [$bid]);
    if (!$b || !$b['partner_id']) return;
    update('branches', ['active' => $b['pst'] === 'active' && $b['review_status'] === 'approved' ? 1 : 0], 'id = ?', [$bid]);
}

function landlord_password_link(int $uid): string
{
    $t = bin2hex(random_bytes(24));
    q('DELETE FROM password_resets WHERE user_id = ?', [$uid]);
    insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $uid, 'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
    return url('/reset.php?t=' . $t);
}

/** 공간(지점) 등록 — 검토 대기, 비공개 */
function landlord_add_space(int $lid, array $s): int
{
    $name = trim((string) ($s['name'] ?? '')) ?: $s['region'] . ' ' . preg_replace('/^\S+\s+\S+\s*/u', '', (string) $s['address']) . '점';
    return insert('branches', [
        'region' => $s['region'], 'name' => mb_substr($name, 0, 80), 'address' => $s['address'], 'address_detail' => (string) ($s['address_detail'] ?? ''),
        'is_direct' => 0, 'landlord_id' => $lid, 'capacity' => ((int) ($s['capacity'] ?? 0)) ?: null, 'has_meeting_room' => !empty($s['has_meeting_room']) ? 1 : 0,
        'description' => (string) ($s['description'] ?? ''), 'image' => $s['image'] ?? null, 'ownership_file' => $s['ownership_file'] ?? null,
        'active' => 0, 'review_status' => 'pending', 'sort' => 200,
    ]);
}

/** 건물주 직접 가입 (비밀번호는 가입하면서 정함). 반환: [landlord_id, user_id, branch_id] */
function landlord_signup(array $d, array $space): array
{
    $email = strtolower(trim($d['email']));
    if (val('SELECT 1 FROM users WHERE email = ?', [$email])) throw new RuntimeException('이미 가입된 이메일이에요. 로그인해서 공간을 추가해 주세요.');
    $ref = null;
    if (!empty($d['ref_code'])) $ref = val('SELECT id FROM partners WHERE code = ? AND status IN ("active","pending_sign")', [strtoupper(trim($d['ref_code']))]) ?: null;
    db()->beginTransaction();
    try {
        $lid = insert('landlords', ['name' => $d['name'], 'company_name' => (string) $d['company_name'], 'biz_no' => (string) $d['biz_no'], 'phone' => $d['phone'], 'email' => $email,
            'share_type' => 'percent', 'share_value' => (int) setting('landlord_default_share', '50'), 'status' => 'pending', 'referrer_partner_id' => $ref]);
        $uid = create_user(['email' => $email, 'name' => $d['name'], 'phone' => $d['phone'], 'password' => $d['password']]);
        update('users', ['role' => 'landlord', 'landlord_id' => $lid], 'id = ?', [$uid]);
        $bid = landlord_add_space($lid, $space);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    alimtalk('landlord_joined', $d['phone'], ['건물주명' => $d['name']], $uid, "[" . brand() . "] {$d['name']}님, 공간 등록 신청이 접수됐어요. 확인 후 2영업일 안에 연락드릴게요.");
    if ($hq = setting('partner_notify_phone')) alimtalk('landlord_space_new', $hq, ['건물주명' => $d['name'], '주소' => $space['address']], null, "[공간 등록] {$d['name']} · {$space['address']} · 관리자 › 건물주에서 승인");
    return [$lid, $uid, $bid];
}

/** 본사 승인: 호수 접두어·가격 정하고 공개 */
function landlord_space_approve(int $bid, array $o): void
{
    $b = row('SELECT * FROM branches WHERE id = ? AND review_status <> "approved"', [$bid]);
    if (!$b) throw new RuntimeException('이미 처리된 공간이에요.');
    $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $o['room_prefix']));
    if ($prefix === '' || val('SELECT 1 FROM branches WHERE room_prefix = ? AND id <> ?', [$prefix, $bid])) throw new RuntimeException('호수 접두어를 다른 값으로 정해 주세요.');
    $d = ['name' => trim((string) $o['name']) ?: $b['name'], 'room_prefix' => $prefix, 'review_status' => 'approved', 'review_note' => '', 'active' => 1];
    foreach (['price_personal_year', 'price_corp_year', 'price_personal_month', 'price_corp_month'] as $k) if ((int) ($o[$k] ?? 0) > 0) $d[$k] = (int) $o[$k];
    update('branches', $d, 'id = ?', [$bid]);
    $l = row('SELECT * FROM landlords WHERE id = ?', [$b['landlord_id']]);
    if ($l) {
        $ld = ['status' => $l['status'] === 'ended' ? 'ended' : 'active'];
        if (isset($o['share_type'])) { $ld['share_type'] = $o['share_type']; $ld['share_value'] = (int) $o['share_value']; }
        update('landlords', $ld, 'id = ?', [$l['id']]);
        alimtalk('landlord_approved', $l['phone'], ['건물주명' => $l['name'], '지점명' => $d['name'], '링크' => url('/owner/')], null,
            "[" . brand() . "] {$l['name']}님, '{$d['name']}' 공간이 승인돼서 사이트에 공개됐어요. 새 고객이 계약하면 서명 링크를 보내드릴게요. " . url('/owner/'));
    }
}

function landlord_space_reject(int $bid, string $reason): void
{
    $b = row('SELECT b.*, l.name lname, l.phone lphone FROM branches b JOIN landlords l ON l.id = b.landlord_id WHERE b.id = ? AND b.review_status = "pending"', [$bid]);
    if (!$b) return;
    update('branches', ['review_status' => 'rejected', 'review_note' => $reason, 'active' => 0], 'id = ?', [$bid]);
    alimtalk('landlord_rejected', $b['lphone'], ['건물주명' => $b['lname'], '사유' => $reason], null, "[" . brand() . "] {$b['lname']}님, 등록하신 공간({$b['address']})은 이번에 함께하기 어렵게 됐어요. 사유: $reason");
}

/** 본사가 직접 건물주 등록 (기존 지점 연결). 반환: [landlord_id, link] */
function landlord_create(array $d, array $branchIds): array
{
    $email = strtolower(trim($d['email']));
    $exist = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($exist && $exist['role'] !== 'user' && $exist['role'] !== 'landlord') throw new RuntimeException('이미 본사·지사 계정으로 쓰는 이메일이에요.');
    db()->beginTransaction();
    try {
        $lid = insert('landlords', ['name' => $d['name'], 'company_name' => $d['company_name'], 'biz_no' => $d['biz_no'], 'phone' => $d['phone'], 'email' => $email, 'share_type' => $d['share_type'], 'share_value' => (int) $d['share_value']]);
        $uid = $exist ? (int) $exist['id'] : create_user(['email' => $email, 'name' => $d['name'], 'phone' => $d['phone']]);
        update('users', ['role' => 'landlord', 'landlord_id' => $lid], 'id = ?', [$uid]);
        foreach ($branchIds as $bid) update('branches', ['landlord_id' => $lid], 'id = ?', [(int) $bid]);
        $link = landlord_password_link($uid);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }
    alimtalk('landlord_invite', $d['phone'], ['건물주명' => $d['name'], '링크' => $link], $uid, "[" . brand() . "] {$d['name']}님, 건물주 화면 비밀번호 설정 링크예요. $link");
    send_mail($email, '[' . brand() . '] 건물주 화면 안내', '<p>' . e($d['name']) . '님, 아래 링크에서 비밀번호를 정하고 로그인해 주세요. (7일 안에 열어 주세요)</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
    return [$lid, $link];
}

/* ===== 고객 계약마다 건물주 서명 ===== */

function landlord_tenant_default_text(): string
{
    return "건물 소유자(임대인) {건물주}은(는) 아래 고객이 {주소} ({지점}) {호수}를 사업장 주소지로 사용하고, 이 주소로 사업자등록을 하는 것을 승낙합니다.\n"
        . "고객: {상호} · 대표 {대표자} · 업종 {업종}\n"
        . "사용 기간: {기간} (계약이 연장되면 승낙도 함께 연장됩니다)\n"
        . "우편물 수령과 고객 응대는 " . brand() . " 시스템을 통해 이루어지며, 고객이 계약을 끝내면 주소지 사용도 함께 끝납니다.";
}

function landlord_tenant_text(array $c, array $b, array $l): string
{
    $tpl = trim(setting('landlord_tenant_text')) ?: landlord_tenant_default_text();
    return strtr($tpl, [
        '{건물주}' => $l['name'] . ($l['company_name'] ? "({$l['company_name']})" : ''), '{지점}' => $b['name'], '{주소}' => trim($b['address'] . ' ' . $b['address_detail']),
        '{호수}' => $c['room_no'], '{상호}' => $c['company_name'] ?: '(설립 예정)', '{대표자}' => $c['ceo_name'], '{업종}' => str_replace(',', ', ', $c['industries']),
        '{기간}' => ($c['start_date'] ?: '-') . ' ~ ' . ($c['end_date'] ?: '-'),
    ]);
}

/** 서명 요청 만들고 건물주에게 링크 발송. $resend 면 새 링크로 다시 보냄 */
function landlord_request_sign(int $cid, bool $resend = false): ?string
{
    $c = row('SELECT c.*, b.landlord_id, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$cid]);
    if (!$c || !$c['landlord_id']) return null;
    $l = row('SELECT * FROM landlords WHERE id = ? AND status <> "ended"', [$c['landlord_id']]);
    if (!$l) return null;
    $s = row('SELECT * FROM landlord_tenant_signs WHERE contract_id = ?', [$cid]);
    if ($s && ($s['status'] === 'signed' || !$resend)) return null;
    $t = bin2hex(random_bytes(20));
    if ($s) update('landlord_tenant_signs', ['token_hash' => hash('sha256', $t), 'reminded_at' => date('Y-m-d H:i:s')], 'id = ?', [$s['id']]);
    else insert('landlord_tenant_signs', ['contract_id' => $cid, 'landlord_id' => $l['id'], 'branch_id' => $c['branch_id'], 'token_hash' => hash('sha256', $t), 'notified_at' => date('Y-m-d H:i:s')]);
    $link = url('/owner/sign.php?t=' . $t);
    $who = $c['company_name'] ?: $c['ceo_name'];
    alimtalk('landlord_sign_request', $l['phone'], ['건물주명' => $l['name'], '지점명' => $c['bname'], '호수' => $c['room_no'], '고객' => $who, '링크' => $link], null,
        "[" . brand() . "] {$l['name']}님, {$c['bname']} {$c['room_no']}에 새 고객({$who})이 계약했어요. 주소지 사용 승낙서에 서명해 주세요. $link");
    return $link;
}

function landlord_sign_by_token(string $t): ?array
{
    return $t === '' ? null : row('SELECT * FROM landlord_tenant_signs WHERE token_hash = ?', [hash('sha256', $t)]);
}

function landlord_tenant_sign(array $s, string $name, string $img): void
{
    $c = row('SELECT * FROM contracts WHERE id = ?', [$s['contract_id']]);
    $b = row('SELECT * FROM branches WHERE id = ?', [$s['branch_id']]);
    $l = row('SELECT * FROM landlords WHERE id = ?', [$s['landlord_id']]);
    $hash = hash('sha256', landlord_tenant_text($c, $b, $l) . '|' . $name . '|' . hash('sha256', $img) . '|' . date('c'));
    update('landlord_tenant_signs', ['status' => 'signed', 'signed_at' => date('Y-m-d H:i:s'), 'sign_name' => $name, 'sign_image' => $img, 'sign_ip' => client_ip(), 'sign_hash' => $hash], 'id = ?', [$s['id']]);
}

/* ===== 제휴 파트너 이용약관 ===== */

function partner_terms_text(): string
{
    $t = trim((string) setting('partner_terms_body'));
    return $t !== '' ? $t : (string) @file_get_contents(dirname(__DIR__) . '/install/partner_terms.md');
}

function partner_terms_version(): string
{
    return substr(hash('sha256', partner_terms_text()), 0, 12);
}

function landlord_terms_agree(int $lid): void
{
    update('landlords', ['terms_version' => partner_terms_version(), 'terms_agreed_at' => date('Y-m-d H:i:s'), 'terms_ip' => client_ip()], 'id = ?', [$lid]);
}

function landlord_terms_ok(array $l): bool
{
    return !empty($l['terms_agreed_at']) && $l['terms_version'] === partner_terms_version();
}

/* ===== 현황 · 정산 ===== */

/** 지점별 현황 (월 기준): 입점(계약중) 업체 수, 그 달 신규, 그 달 결제 건수·금액 */
function landlord_branch_stats(int $lid, string $month): array
{
    $from = $month . '-01'; $to = date('Y-m-d', strtotime($from . ' +1 month')); $end = date('Y-m-d', strtotime($to . ' -1 day'));
    $asOf = $month === date('Y-m') ? date('Y-m-d') : $end;
    return rows('SELECT b.id, b.name, b.capacity, b.address, b.address_detail, b.active, b.review_status,
        (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status IN ("active","ended") AND c.start_date <= ? AND c.end_date >= ?) tenants,
        (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status IN ("active","ended") AND c.start_date >= ? AND c.start_date < ?) new_n,
        (SELECT COUNT(*) FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id = b.id AND pm.status IN ("done","refunded") AND pm.paid_at >= ? AND pm.paid_at < ?) pay_n,
        (SELECT COALESCE(SUM(pm.amount),0) FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id = b.id AND pm.status IN ("done","refunded") AND pm.paid_at >= ? AND pm.paid_at < ?) gross,
        (SELECT COALESCE(SUM(pm.refunded_amount),0) FROM payments pm JOIN contracts c ON c.id = pm.contract_id WHERE c.branch_id = b.id AND pm.status IN ("done","refunded") AND pm.paid_at >= ? AND pm.paid_at < ?) refund
        FROM branches b WHERE b.landlord_id = ? AND b.review_status = "approved" ORDER BY b.id', [$asOf, $asOf, $from, $to, $from, $to, $from, $to, $from, $to, $lid]);
}

/**
 * 약관 제9조: 정산 대상 금액 = 결제액 − 환불액 − PG 실비, 건물주 몫 = 정산 대상 금액 × 비율(기본 50%).
 * 고정액 방식은 지점당 월 고정액.
 */
function landlord_share_calc(array $l, int $gross, int $refund, int $branches): array
{
    $paid = max(0, $gross - $refund);
    $pg = (int) round($paid * (float) setting('partner_pg_rate', '3.0') / 100);
    $net = $paid - $pg;
    $share = match ($l['share_type']) { 'percent' => (int) round($net * (int) $l['share_value'] / 100), 'fixed' => (int) $l['share_value'] * $branches, default => 0 };
    return ['refund' => $refund, 'pg_fee' => $pg, 'net' => $net, 'share' => $share];
}

function landlord_share_amount(array $l, int $gross, int $branches, int $refund = 0): int
{
    return landlord_share_calc($l, $gross, $refund, $branches)['share'];
}

/** 정산월 → 지급일 (익익월 N일, 주말이면 다음 월요일) */
function landlord_pay_date(string $month): string
{
    $d = strtotime($month . '-01 +2 month') + ((int) setting('landlord_pay_day', '5') - 1) * 86400;
    while ((int) date('N', $d) >= 6) $d += 86400;
    return date('Y-m-d', $d);
}

/** 이미 확정·지급된 달에 뒤늦게 생긴 환불 → 다음 정산에서 공제할 금액 */
function landlord_late_refunds(array $l, string $beforeMonth): array
{
    $adj = 0; $notes = [];
    foreach (rows('SELECT * FROM landlord_settlements WHERE landlord_id = ? AND month < ? AND status IN ("confirmed","transferred")', [$l['id'], $beforeMonth]) as $old) {
        $st = landlord_branch_stats((int) $l['id'], $old['month']);
        $nowRefund = array_sum(array_map('intval', array_column($st, 'refund')));
        $late = $nowRefund - (int) $old['refund'];
        if ($late <= 0) continue;
        $c = landlord_share_calc($l, $late, 0, 0);
        if ($l['share_type'] === 'percent') { $adj -= $c['share']; $notes[] = $old['month'] . ' 환불 ' . won($late); }
    }
    return ['adjust' => $adj, 'note' => implode(', ', $notes)];
}

function landlord_settle_build(string $month, ?int $only = null): int
{
    $n = 0;
    foreach (rows('SELECT * FROM landlords WHERE status = "active" AND share_type <> "none"' . ($only ? ' AND id = ' . (int) $only : '')) as $l) {
        $s = row('SELECT * FROM landlord_settlements WHERE landlord_id = ? AND month = ?', [$l['id'], $month]);
        if ($s && $s['status'] !== 'draft') continue;
        $st = landlord_branch_stats((int) $l['id'], $month);
        if (!$st && !$s) continue;
        $g = array_sum(array_map('intval', array_column($st, 'gross'))); $rf = array_sum(array_map('intval', array_column($st, 'refund')));
        $pn = array_sum(array_map('intval', array_column($st, 'pay_n'))); $nb = count($st);
        $c = landlord_share_calc($l, $g, $rf, $nb);
        // 지급 뒤 생긴 환불은 가장 이른 미확정 달 정산에서 한 번만 공제
        $earlier = (int) val('SELECT COUNT(*) FROM landlord_settlements WHERE landlord_id = ? AND month < ? AND status = "draft"', [$l['id'], $month]);
        $late = $earlier ? ['adjust' => 0, 'note' => ''] : landlord_late_refunds($l, $month);
        $d = ['pay_count' => $pn, 'gross' => $g, 'refund' => $rf, 'pg_fee' => $c['pg_fee'], 'net' => $c['net'], 'adjust' => $late['adjust'], 'adjust_note' => $late['note'],
            'share' => max(0, $c['share'] + $late['adjust']), 'pay_date' => landlord_pay_date($month),
            'basis' => landlord_share_label($l) . ($l['share_type'] === 'fixed' ? " × {$nb}곳" : '')];
        if ($s) update('landlord_settlements', $d, 'id = ?', [$s['id']]); else insert('landlord_settlements', $d + ['landlord_id' => $l['id'], 'month' => $month]);
        $n++;
    }
    return $n;
}

function landlord_settle_confirm(int $sid): bool
{
    $s0 = row('SELECT landlord_id, month FROM landlord_settlements WHERE id = ? AND status = "draft"', [$sid]);
    if (!$s0) return false;
    landlord_settle_build($s0['month'], (int) $s0['landlord_id']);
    $s = row('SELECT s.*, l.name, l.phone FROM landlord_settlements s JOIN landlords l ON l.id = s.landlord_id WHERE s.id = ? AND s.status = "draft"', [$sid]);
    if (!$s) return false;
    update('landlord_settlements', ['status' => 'confirmed', 'confirmed_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
    // 공제한 늦은 환불은 해당 달 기록에 반영해 두 번 빼지 않게
    if ((int) $s['adjust'] !== 0) {
        foreach (rows('SELECT * FROM landlord_settlements WHERE landlord_id = ? AND month < ? AND status IN ("confirmed","transferred")', [$s['landlord_id'], $s['month']]) as $old) {
            $st = landlord_branch_stats((int) $s['landlord_id'], $old['month']);
            update('landlord_settlements', ['refund' => array_sum(array_map('intval', array_column($st, 'refund')))], 'id = ?', [$old['id']]);
        }
    }
    $pd = $s['pay_date'] ?: landlord_pay_date($s['month']);
    alimtalk('landlord_settle', $s['phone'], ['건물주명' => $s['name'], '정산월' => $s['month'], '정산금' => won($s['share']), '지급일' => date('n월 j일', strtotime($pd))], null,
        "[" . brand() . "] {$s['name']}님, {$s['month']} 정산금 " . won($s['share']) . "이 확정됐어요. " . date('n월 j일', strtotime($pd)) . "까지 본사에서 바로 보내드려요.");
    return true;
}

/** 정산 확정 대상: 환불 보장 30일이 지난 달 (익익월 1일부터) */
function landlord_confirmable_month(): string
{
    return date('Y-m', strtotime(date('Y-m-01') . ' -2 month'));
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
    $ids = landlord_branch_ids((int) $l['id']);
    $todo = (int) val('SELECT COUNT(*) FROM landlord_tenant_signs WHERE landlord_id = ? AND status = "pending"', [$l['id']]);
    $req = (int) val('SELECT COUNT(*) FROM mails WHERE request_status = "requested" AND branch_id IN (' . implode(',', $ids) . ')');
    $items = [['/owner/', '입점 현황', 'home'], ['/owner/contracts.php', '계약 서명', 'contracts', $todo], ['/owner/mails.php', '우편물', 'mails', $req],
        ['/owner/spaces.php', '내 공간', 'spaces'], ['/owner/settlements.php', '정산금', 'settle'], ['/owner/account.php', '정산 계좌', 'account']];
    ?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<title><?= e($title) ?> · 건물주 · <?= e(brand()) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=16"><link rel="stylesheet" href="/assets/css/admin.css?v=10">
</head><body class="ad pt">
<?php if ($isHq): ?><div class="pt-hq">본사에서 <b><?= e($l['name']) ?></b> 건물주 화면을 보고 있어요 · <a href="/admin/landlords.php?id=<?= (int) $l['id'] ?>">본사 관리자로 돌아가기</a></div><?php endif; ?>
<header class="ad-top">
  <div class="ad-top-in">
    <a class="ad-logo" href="/owner/"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>"><small>건물주</small></a>
    <div class="pt-name"><?= e($l['name']) ?><?= $l['company_name'] ? ' · ' . e($l['company_name']) : '' ?><?= $l['status'] === 'pending' ? ' <span class="badge badge-amber">공간 검토 중</span>' : '' ?></div>
    <div class="ad-util"><a href="/logout.php">로그아웃</a></div>
  </div>
  <nav class="ad-sub" aria-label="건물주 메뉴"><div class="ad-top-in">
    <?php foreach ($items as $it): ?><a href="<?= e($it[0]) ?>" class="<?= $it[2] === $active ? 'on' : '' ?>"<?= $it[2] === $active ? ' aria-current="page"' : '' ?>><?= e($it[1]) ?><?php if (!empty($it[3])): ?><span class="b"><?= (int) $it[3] ?></span><?php endif; ?></a><?php endforeach; ?>
  </div></nav>
</header>
<main class="mp-main ad-main" id="main">
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" style="margin:0 0 16px" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php if (!landlord_terms_ok($l) && $active !== 'terms'): ?><div class="flash flash-err" style="margin:0 0 16px"><?= empty($l['terms_agreed_at']) ? '제휴 파트너 이용약관에 아직 동의하지 않으셨어요.' : '제휴 파트너 이용약관이 바뀌었어요.' ?> <a class="link-u" href="/owner/terms.php">약관 보고 동의하기</a></div><?php endif; ?>
<?php
}

function lo_foot(): void
{
    echo '</main><script src="/assets/js/app.js?v=4" defer></script></body></html>';
}

/** 서명 패드 (고객 계약서 서명 화면과 같은 방식) */
function sigpad_html(string $formId): string
{
    return '<div class="lbl" style="display:flex;justify-content:space-between;margin-top:8px">서명 <button type="button" class="btn btn-sm btn-line" id="clr">지우기</button></div>'
        . '<canvas class="sigpad" id="pad" aria-label="서명 입력 영역" style="margin-top:8px"></canvas><input type="hidden" name="sign_image" id="si">'
        . '<script>(function(){var c=document.getElementById("pad"),ctx,dr=false,dirty=false;function size(){var r=c.getBoundingClientRect(),d=window.devicePixelRatio||1;c.width=r.width*d;c.height=r.height*d;ctx=c.getContext("2d");ctx.scale(d,d);ctx.lineWidth=2.4;ctx.lineCap="round";ctx.lineJoin="round";ctx.strokeStyle="#0B1626";dirty=false;}'
        . 'function pos(e){var r=c.getBoundingClientRect();return[e.clientX-r.left,e.clientY-r.top];}c.addEventListener("pointerdown",function(e){dr=true;c.setPointerCapture(e.pointerId);var p=pos(e);ctx.beginPath();ctx.moveTo(p[0],p[1]);});'
        . 'c.addEventListener("pointermove",function(e){if(!dr)return;var p=pos(e);ctx.lineTo(p[0],p[1]);ctx.stroke();dirty=true;});["pointerup","pointercancel","pointerleave"].forEach(function(v){c.addEventListener(v,function(){dr=false;});});'
        . 'document.getElementById("clr").addEventListener("click",size);document.getElementById(' . json_encode($formId) . ').addEventListener("submit",function(e){if(!dirty){e.preventDefault();c.style.borderColor="#A33A2B";return;}document.getElementById("si").value=c.toDataURL("image/png");});window.addEventListener("resize",size);size();})();</script>';
}
