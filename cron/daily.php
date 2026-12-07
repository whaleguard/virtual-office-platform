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
@set_time_limit(600);
$out = ['[' . date('Y-m-d H:i:s') . '] daily start'];

// 1) 정기결제 갱신 + 만료 처리
foreach (run_renewals() as $l) $out[] = 'renew: ' . $l;

// 2) 만료 7일 전 안내 (자동갱신 해제 계약)
foreach (rows('SELECT c.*, u.phone, u.name, b.name bname FROM contracts c JOIN users u ON u.id = c.user_id JOIN branches b ON b.id = c.branch_id WHERE c.status = "active" AND c.auto_renew = 0 AND c.end_date = DATE_ADD(CURDATE(), INTERVAL 7 DAY)') as $c) {
    if ($c['phone']) alimtalk('contract_done', $c['phone'], ['고객명' => $c['name'], '지점명' => $c['bname'], '호수' => $c['room_no'], '계약기간' => '만료 예정 ' . $c['end_date']], (int) $c['user_id']);
}

// 3) 미결제 계약 정리 (7일 경과 pending → cancelled)
$out[] = 'stale pending: ' . q('UPDATE contracts SET status = "cancelled" WHERE status = "pending" AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)')->rowCount();

// 4) 공공데이터 수집
$out[] = 'g2b: ' . fetch_g2b_bids(2);
$out[] = 'bizinfo: ' . fetch_bizinfo();
q('DELETE FROM gov_items WHERE end_date < DATE_SUB(CURDATE(), INTERVAL 30 DAY)');

// 5) 만료된 비밀번호 재설정 토큰 정리
q('DELETE FROM password_resets WHERE expires_at < NOW()');

$out[] = 'done';
echo implode("\n", $out) . "\n";
