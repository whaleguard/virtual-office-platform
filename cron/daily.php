<?php
/**
 * 일일 배치 — 서버 crontab 예시 (매일 06:10):
 *   10 6 * * * /usr/bin/php /var/www/vop/cron/daily.php >> /var/www/vop/storage/logs/cron.log 2>&1
 * 카페24 등 crontab 이 없으면 외부 크론 서비스로 https://도메인/cron/daily.php?key=<app.secret 앞 16자> 호출
 */
if (PHP_SAPI !== 'cli') {
    require dirname(__DIR__) . '/inc/boot.php';
    if (!hash_equals(substr((string) cfg('app.secret'), 0, 16), (string) ($_GET['key'] ?? ''))) { http_response_code(403); exit('forbidden'); }
} else {
    require dirname(__DIR__) . '/inc/boot.php';
}
require dirname(__DIR__) . '/inc/gov.php';
require dirname(__DIR__) . '/inc/partner.php';
require_once dirname(__DIR__) . '/inc/contract_doc.php';
@set_time_limit(600);
$out = ['[' . date('Y-m-d H:i:s') . '] daily start'];

// 1) 정기결제 갱신 + 만료 처리
foreach (run_renewals() as $l) $out[] = 'renew: ' . $l;

// 2) 만료 7일 전 안내 (자동결제가 아닌 계약: 연간 결제, 자동갱신 해제)
foreach (rows('SELECT c.*, u.phone, u.name, b.name bname FROM contracts c JOIN users u ON u.id = c.user_id JOIN branches b ON b.id = c.branch_id WHERE c.status = "active" AND (c.auto_renew = 0 OR c.billing_key IS NULL) AND c.end_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY)') as $c) {
    if ($c['phone']) alimtalk('contract_expiring', $c['phone'], ['고객명' => $c['name'], '지점명' => $c['bname'], '호수' => $c['room_no'], '만료일' => $c['end_date'], '링크' => url('mypage/contracts.php')], (int) $c['user_id'],
        '[' . brand() . "] {$c['name']}님, {$c['bname']} {$c['room_no']} 계약이 {$c['end_date']}에 끝나요. 계속 이용하시려면 내 계약에서 연장해 주세요. " . url('mypage/contracts.php'));
}

// 3) 미결제 계약 정리 (7일 경과 pending → cancelled). 가상계좌 입금을 기다리는 계약은 입금 기한이 끝날 때까지 둠
$out[] = 'stale pending: ' . q('UPDATE contracts SET status = "cancelled" WHERE status = "pending" AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
    AND NOT EXISTS (SELECT 1 FROM payments p WHERE p.contract_id = contracts.id AND p.status = "waiting_deposit" AND p.created_at > DATE_SUB(NOW(), INTERVAL 14 DAY))')->rowCount();
// 본문을 보관하지 않던 때 서명한 계약서는 지금 내용으로 한 번 보관 (이후 지점·회사 정보가 바뀌어도 그대로)
foreach (rows('SELECT * FROM contracts WHERE signed_at IS NOT NULL AND doc_html IS NULL LIMIT 200') as $c) update('contracts', ['doc_html' => contract_body_html($c, row('SELECT * FROM branches WHERE id = ?', [$c['branch_id']]))], 'id = ? AND doc_html IS NULL', [$c['id']]);

// 4) 공공데이터 수집
$out[] = 'g2b: ' . fetch_g2b_bids(2);
$out[] = 'bizinfo: ' . fetch_bizinfo();
q('DELETE FROM gov_items WHERE end_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)');

// 5) 지사 정산 자동화
//    매일: 이번 달 예상 정산 다시 집계 (지사 화면 '이번 달 예상 정산액')
//    매월 1~확정일 전: 지난달 정산서 다시 집계 (월말 늦게 들어온 결제·환불 반영)
//    확정일: 지난달 집계중 정산 자동 확정 + 지사 알림톡 (사이트 설정에서 끌 수 있음)
$lastMonth = date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
$out[] = 'partner settle (this month): ' . partner_settle_build(date('Y-m'));
$confirmDay = max(1, min(28, (int) setting('partner_confirm_day', '5')));
if ((int) date('j') <= $confirmDay) $out[] = 'partner settle (last month): ' . partner_settle_build($lastMonth);
if ((int) date('j') >= $confirmDay && setting('partner_auto_confirm', '1') === '1') {
    $n = 0;
    foreach (rows('SELECT id FROM partner_settlements WHERE status = "draft" AND month <= ?', [$lastMonth]) as $s) $n += partner_settle_confirm((int) $s['id']) ? 1 : 0;
    $out[] = 'partner settle confirmed: ' . $n;
}
// 건물주 정산 (약관 제9조): 이번 달·지난달은 매일 다시 집계(환불 반영), 30일 환불 기간이 지난 달은 익익월 1일에 확정 → 5일까지 지급
$out[] = 'landlord settle (this/last month): ' . landlord_settle_build(date('Y-m')) . '/' . landlord_settle_build($lastMonth);
if (setting('partner_auto_confirm', '1') === '1') {
    $n = 0; $cm = landlord_confirmable_month();
    landlord_settle_build($cm);
    foreach (rows('SELECT id FROM landlord_settlements WHERE status = "draft" AND month <= ?', [$cm]) as $s) $n += landlord_settle_confirm((int) $s['id']) ? 1 : 0;
    $out[] = 'landlord settle confirmed: ' . $n;
}
// 건물주 서명 대기 2일 넘은 계약은 링크 다시 보내기 (3일 간격, 최대 3번)
foreach (rows('SELECT contract_id FROM landlord_tenant_signs WHERE status = "pending" AND created_at < DATE_SUB(NOW(), INTERVAL 2 DAY) AND (reminded_at IS NULL OR reminded_at < DATE_SUB(NOW(), INTERVAL 3 DAY)) AND created_at > DATE_SUB(NOW(), INTERVAL 11 DAY)') as $r) landlord_request_sign((int) $r['contract_id'], true);
// 지사 계약 만료 30일 전 본사에 알림
foreach (rows('SELECT * FROM partners WHERE status = "active" AND end_date = DATE_ADD(CURDATE(), INTERVAL 30 DAY)') as $p) {
    if ($hq = setting('partner_notify_phone')) alimtalk('partner_expiring', $hq, ['지사명' => $p['company_name'], '만료일' => $p['end_date']], null, "[지사] {$p['company_name']} 계약이 {$p['end_date']}에 끝나요. 해지 의사가 없으면 1년 자동 연장됩니다.");
}
// 만료일이 지난 지사 계약은 1년 자동 연장 (본사가 '계약 종료'로 바꾸지 않은 경우)
q('UPDATE partners SET end_date = DATE_ADD(end_date, INTERVAL 1 YEAR) WHERE status = "active" AND end_date < CURDATE()');

// 6) 만료된 비밀번호 재설정 토큰 정리
q('DELETE FROM password_resets WHERE expires_at < NOW()');

// 7) 챗봇이 답을 못 한 질문은 90일만 보관
q('DELETE FROM chat_misses WHERE last_at < DATE_SUB(NOW(), INTERVAL 90 DAY)');

$out[] = 'done';
echo implode("\n", $out) . "\n";
