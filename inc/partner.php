<?php
/**
 * 지사(가맹) 공통: 가입 승인 자동 처리 · 지사 계약 서명 · 월 정산 집계 · 지사 화면 레이아웃
 *
 * 흐름: 지사 모집 페이지 신청(partner_applications) → 본사 승인(partner_approve)
 *   → 지사 계정·지점(비공개) 자동 생성 + 비밀번호 설정 링크 발송
 *   → 지사가 로그인해 지사 계약서 서명(partner_sign) → 지점 자동 공개
 *   → 매일 배치가 이번 달 예상 정산을 다시 집계, 매월 1일 지난달 정산서 생성,
 *     확정일(기본 5일)에 자동 확정 + 지사에 알림 → 본사가 이체 후 지급 완료 처리
 */

require_once __DIR__ . '/landlord.php';

function partner_pg_rate(): float { return (float) setting('partner_pg_rate', '3.0'); }

function partner_status_label(string $s): string
{
    return ['pending_sign' => '계약서 서명 대기', 'active' => '운영중', 'suspended' => '일시 정지', 'ended' => '계약 종료'][$s] ?? $s;
}

/** 지사 화면 접근: 지사 계정, 또는 본사 관리자가 ?pid= 로 지사 화면을 미리 볼 때 */
function require_partner(bool $allowUnsigned = false): array
{
    $u = user();
    if (!$u) redirect('/partner/login.php');
    $pid = 0;
    if ($u['role'] === 'partner') $pid = (int) $u['partner_id'];
    elseif (in_array($u['role'], ['admin', 'staff'], true)) {
        if (input('pid')) $_SESSION['as_partner'] = (int) input('pid');
        $pid = (int) ($_SESSION['as_partner'] ?? 0);
        if (!$pid) redirect('/admin/partners.php');
    }
    $p = $pid ? row('SELECT * FROM partners WHERE id = ?', [$pid]) : null;
    if (!$p) redirect('/partner/login.php');
    if (!$allowUnsigned && $p['status'] === 'pending_sign') redirect('/partner/agreement.php');
    $p['_viewer'] = $u;
    return $p;
}

function partner_branch_ids(int $pid): array
{
    return array_map('intval', array_column(rows('SELECT id FROM branches WHERE partner_id = ?', [$pid]), 'id')) ?: [0];
}

function in_ph(array $ids): string { return implode(',', array_fill(0, count($ids), '?')); }

/**
 * 가입 신청 승인 → 지사·계정·지점을 한 번에 만든다. 반환: [partner_id, 비밀번호 설정 링크]
 * $o: fee_rate, branch_name, room_prefix, start_date, years
 */
function partner_approve(int $appId, array $o): array
{
    $a = row('SELECT * FROM partner_applications WHERE id = ? AND status IN ("new","reviewing")', [$appId]);
    if (!$a) throw new RuntimeException('이미 처리된 신청이에요.');
    $prefix = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $o['room_prefix'])) ?: 'P' . $appId;
    if (val('SELECT 1 FROM partners WHERE code = ?', [$prefix]) || val('SELECT 1 FROM branches WHERE room_prefix = ?', [$prefix])) throw new RuntimeException("호수 접두어 $prefix 는 이미 쓰고 있어요.");
    $email = strtolower(trim($a['email']));
    $exist = row('SELECT * FROM users WHERE email = ?', [$email]);
    if ($exist && in_array($exist['role'], ['admin', 'staff'], true)) throw new RuntimeException('본사 관리자 이메일로는 지사 계정을 만들 수 없어요.');

    $start = $o['start_date'] ?: date('Y-m-d');
    $years = max(1, (int) ($o['years'] ?? 2));
    db()->beginTransaction();
    try {
        $pid = insert('partners', [
            'code' => $prefix, 'company_name' => $a['company_name'], 'ceo_name' => $a['ceo_name'], 'biz_no' => $a['biz_no'],
            'phone' => $a['phone'], 'email' => $email, 'fee_rate' => (float) $o['fee_rate'],
            'start_date' => $start, 'end_date' => date('Y-m-d', strtotime("$start +$years years -1 day")), 'status' => 'pending_sign',
        ]);
        if ($exist) { update('users', ['role' => 'partner', 'partner_id' => $pid], 'id = ?', [$exist['id']]); $uid = (int) $exist['id']; }
        else { $uid = create_user(['email' => $email, 'name' => $a['ceo_name'], 'phone' => $a['phone']]); update('users', ['role' => 'partner', 'partner_id' => $pid], 'id = ?', [$uid]); }
        insert('branches', [
            'region' => $a['region'], 'name' => trim((string) $o['branch_name']) ?: $a['region'] . ' ' . $a['company_name'],
            'address' => $a['space_address'], 'address_detail' => $a['space_detail'], 'is_direct' => 0, 'partner_id' => $pid,
            'has_meeting_room' => (int) $a['has_meeting_room'], 'room_prefix' => $prefix, 'active' => 0, 'sort' => 100 + $pid,
        ]);
        update('partner_applications', ['status' => 'approved', 'partner_id' => $pid, 'reviewed_at' => date('Y-m-d H:i:s')], 'id = ?', [$appId]);
        $t = bin2hex(random_bytes(24));
        q('DELETE FROM password_resets WHERE user_id = ?', [$uid]);
        insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $uid, 'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
        db()->commit();
    } catch (Throwable $e) { db()->rollBack(); throw $e; }

    $link = url('/reset.php?t=' . $t);
    alimtalk('partner_approved', $a['phone'], ['대표자명' => $a['ceo_name'], '지사명' => $a['company_name'], '링크' => $link], $uid,
        "[{$a['company_name']}] 지사 가입이 승인됐어요. 아래 링크에서 비밀번호를 정하고 지사 계약서에 서명해 주세요. $link");
    send_mail($email, '[' . brand() . '] 지사 가입 승인 안내', '<p>' . e($a['ceo_name']) . ' 대표님, 지사 가입이 승인됐습니다.</p><p>아래 링크에서 비밀번호를 설정한 뒤 지사 관리 화면에서 계약서에 서명해 주세요. (7일 안에 열어 주세요)</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
    return [$pid, $link];
}

/** 지사 계약서 본문 (서명 화면 · 보관용 해시에 같이 씀) */
function partner_agreement_text(array $p): string
{
    $hq = setting('company_name') ?: brand();
    $branches = implode(', ', array_column(rows('SELECT name FROM branches WHERE partner_id = ?', [$p['id']]), 'name'));
    return "제1조 (목적) {$hq}(이하 \"본사\")와 {$p['company_name']}(이하 \"지사\")는 지사가 운영하는 공간({$branches})을 본사 플랫폼의 비상주사무실 지점으로 함께 운영하기 위해 이 계약을 맺습니다.\n"
        . "제2조 (기간) {$p['start_date']}부터 {$p['end_date']}까지로 하며, 만료 30일 전까지 어느 쪽도 해지 의사를 밝히지 않으면 1년씩 자동 연장됩니다.\n"
        . "제3조 (역할) 본사는 홈페이지 노출, 온라인 계약·결제·전자서명, 고객 응대 시스템을 제공합니다. 지사는 주소지 사용 승낙, 우편물 수령과 등록, 세무서 실사 대응을 맡습니다.\n"
        . "제4조 (정산) 지사 지점에서 결제된 금액에서 결제대행 수수료(" . rtrim(rtrim(number_format(partner_pg_rate(), 2), '0'), '.') . "%)와 본사 수수료(" . rtrim(rtrim(number_format((float) $p['fee_rate'], 2), '0'), '.') . "%)를 뺀 금액을 지사에 지급합니다. 매월 1일 지난달 정산서가 만들어지고, 확인 기간을 거쳐 " . (int) setting('partner_pay_day', '10') . "일에 등록된 계좌로 이체합니다. 지사는 지급액에 대한 세금계산서를 발행합니다.\n"
        . "제5조 (환불) 고객 환불이 정산 확정 후에 생기면 다음 달 정산에서 차감합니다.\n"
        . "제6조 (개인정보) 지사는 업무 중 알게 된 고객 정보를 계약 목적 외로 쓰거나 외부에 제공하지 않으며, 계약이 끝나면 지체 없이 파기합니다.\n"
        . "제7조 (해지) 상대방이 이 계약을 중대하게 위반하고 14일 안에 바로잡지 않으면 서면으로 해지할 수 있습니다. 해지 후에도 계약중인 고객의 남은 기간은 성실히 지원합니다.";
}

function partner_sign(array $p, string $name): void
{
    $hash = hash('sha256', partner_agreement_text($p) . '|' . $name . '|' . date('c'));
    update('partners', ['status' => 'active', 'signed_at' => date('Y-m-d H:i:s'), 'sign_name' => $name, 'sign_ip' => client_ip(), 'sign_hash' => $hash], 'id = ?', [$p['id']]);
    foreach (rows('SELECT id FROM branches WHERE partner_id = ?', [$p['id']]) as $b) branch_sync_active((int) $b['id']); // 건물주 승낙서까지 있어야 공개
    if ($hqPhone = setting('partner_notify_phone')) alimtalk('partner_signed', $hqPhone, ['지사명' => $p['company_name']], null, "[지사] {$p['company_name']} 계약서 서명 완료 · 지점이 사이트에 공개됐어요.");
}

/**
 * 월 정산 집계. 확정 전(draft)만 다시 계산하고, 확정·지급된 달은 건드리지 않는다.
 * 기준: 해당 월에 결제 완료(done)된 지사 지점 계약 결제. 반환: 집계한 지사 수
 */
function partner_settle_build(string $month, ?int $onlyPid = null): int
{
    $from = $month . '-01 00:00:00'; $to = date('Y-m-d H:i:s', strtotime($month . '-01 +1 month'));
    $pg = partner_pg_rate(); $n = 0;
    $ps = rows('SELECT * FROM partners WHERE status IN ("active","suspended","ended")' . ($onlyPid ? ' AND id = ' . (int) $onlyPid : ''));
    foreach ($ps as $p) {
        $s = row('SELECT * FROM partner_settlements WHERE partner_id = ? AND month = ?', [$p['id'], $month]);
        if ($s && $s['status'] !== 'draft') continue;
        $pays = rows('SELECT pm.id, pm.amount - pm.refunded_amount amount, pm.contract_id, c.branch_id FROM payments pm JOIN contracts c ON c.id = pm.contract_id JOIN branches b ON b.id = c.branch_id
            WHERE b.partner_id = ? AND pm.status = "done" AND pm.paid_at >= ? AND pm.paid_at < ?
              AND pm.id NOT IN (SELECT i.payment_id FROM partner_settlement_items i JOIN partner_settlements s2 ON s2.id = i.settlement_id WHERE s2.status <> "draft")', [$p['id'], $from, $to]);
        if (!$pays && !$s) continue;
        $sid = $s ? (int) $s['id'] : insert('partner_settlements', ['partner_id' => $p['id'], 'month' => $month]);
        q('DELETE FROM partner_settlement_items WHERE settlement_id = ?', [$sid]);
        $g = $pf = $hf = $po = 0;
        foreach ($pays as $pm) {
            $a = (int) $pm['amount'];
            $f1 = (int) round($a * $pg / 100); $f2 = (int) round($a * (float) $p['fee_rate'] / 100); $out = $a - $f1 - $f2;
            insert('partner_settlement_items', ['settlement_id' => $sid, 'payment_id' => $pm['id'], 'contract_id' => $pm['contract_id'], 'branch_id' => $pm['branch_id'], 'amount' => $a, 'pg_fee' => $f1, 'hq_fee' => $f2, 'payout' => $out]);
            $g += $a; $pf += $f1; $hf += $f2; $po += $out;
        }
        $adj = (int) ($s['adjust'] ?? 0);
        update('partner_settlements', ['pay_count' => count($pays), 'gross' => $g, 'pg_fee' => $pf, 'hq_fee' => $hf, 'payout' => $po + $adj, 'fee_rate' => $p['fee_rate'], 'pg_rate' => $pg], 'id = ?', [$sid]);
        $n++;
    }
    return $n;
}

function partner_settle_confirm(int $sid): bool
{
    $s = row('SELECT s.*, p.company_name, p.phone, p.ceo_name FROM partner_settlements s JOIN partners p ON p.id = s.partner_id WHERE s.id = ? AND s.status = "draft"', [$sid]);
    if (!$s) return false;
    update('partner_settlements', ['status' => 'confirmed', 'confirmed_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
    $payDay = date('Y-m-', strtotime($s['month'] . '-01 +1 month')) . str_pad(setting('partner_pay_day', '10'), 2, '0', STR_PAD_LEFT);
    alimtalk('partner_settle', $s['phone'], ['지사명' => $s['company_name'], '정산월' => $s['month'], '지급액' => won($s['payout']), '지급일' => $payDay], null,
        "[{$s['company_name']}] {$s['month']} 정산서가 확정됐어요. 지급 예정 " . won($s['payout']) . " ($payDay). 지사 관리 화면에서 확인하고 세금계산서를 발행해 주세요.");
    return true;
}

/** 지사 화면 레이아웃 (본사 관리자 화면과 같은 톤) */
function pt_head(string $title, string $active, array $p): void
{
    $v = $p['_viewer'];
    $isHq = $v['role'] !== 'partner';
    $ids = partner_branch_ids((int) $p['id']);
    $req = (int) val('SELECT COUNT(*) FROM mails WHERE request_status = "requested" AND branch_id IN (' . in_ph($ids) . ')', $ids);
    $items = [
        ['/partner/', '대시보드', 'home'], ['/partner/customers.php', '고객·계약', 'customers'], ['/partner/mails.php', '우편물·실사', 'mails', $req],
        ['/partner/settlements.php', '정산', 'settle'], ['/partner/branch.php', '지점 정보', 'branch'], ['/partner/agreement.php', '지사 계약·계좌', 'agreement'],
    ];
    ?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<title><?= e($title) ?> · 지사 관리 · <?= e(brand()) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=16"><link rel="stylesheet" href="/assets/css/admin.css?v=10">
</head><body class="ad pt">
<?php if ($isHq): ?><div class="pt-hq">본사에서 <b><?= e($p['company_name']) ?></b> 지사 화면을 보고 있어요 · <a href="/admin/partners.php?id=<?= (int) $p['id'] ?>">본사 관리자로 돌아가기</a></div><?php endif; ?>
<header class="ad-top">
  <div class="ad-top-in">
    <a class="ad-logo" href="/partner/"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>"><small>지사 관리</small></a>
    <div class="pt-name"><?= e($p['company_name']) ?> <span class="badge badge-<?= $p['status'] === 'active' ? 'green' : 'amber' ?>"><?= e(partner_status_label($p['status'])) ?></span></div>
    <div class="ad-util"><a href="/branches.php" target="_blank" rel="noopener">사이트 보기 ↗</a><a href="/logout.php">로그아웃</a></div>
  </div>
  <nav class="ad-sub" aria-label="지사 메뉴"><div class="ad-top-in">
    <?php foreach ($items as $it): ?><a href="<?= e($it[0]) ?>" class="<?= $it[2] === $active ? 'on' : '' ?>"<?= $it[2] === $active ? ' aria-current="page"' : '' ?>><?= e($it[1]) ?><?php if (!empty($it[3])): ?><span class="b"><?= (int) $it[3] ?></span><?php endif; ?></a><?php endforeach; ?>
  </div></nav>
</header>
<main class="mp-main ad-main" id="main">
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" style="margin:0 0 16px" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
}

function pt_foot(): void
{
    echo '</main><script src="/assets/js/app.js?v=4" defer></script></body></html>';
}
