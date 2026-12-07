<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin();
$month = preg_match('/^\d{4}-\d{2}$/', (string) input('m')) ? input('m') : date('Y-m');
$min = (int) setting('payout_min', '10000');

if (is_post()) {
    csrf_check();
    if (input('act') === 'pay') {
        // 선택한 추천인의 해당 월 이하 예정/이월분을 지급 완료 처리 (이체는 관리자가 직접)
        $rid = (int) input('referrer_id');
        $n = q('UPDATE referral_rewards SET status = "paid", paid_at = NOW() WHERE referrer_id = ? AND status IN ("scheduled","carried") AND pay_month <= ?', [$rid, $month])->rowCount();
        flash("$n 건을 지급 완료 처리했어요.");
    }
    if (input('act') === 'carry') {
        $n = 0;
        foreach (rows('SELECT referrer_id, SUM(reward) s FROM referral_rewards WHERE status IN ("scheduled","carried") AND pay_month <= ? GROUP BY referrer_id HAVING s < ?', [$month, $min]) as $r) {
            $n += q('UPDATE referral_rewards SET status = "carried", pay_month = ? WHERE referrer_id = ? AND status IN ("scheduled","carried") AND pay_month <= ?', [date('Y-m', strtotime($month . '-01 +1 month')), $r['referrer_id'], $month])->rowCount();
        }
        flash("기준액 미만 $n 건을 다음 달로 이월했어요.");
    }
    redirect('/admin/referrals.php?m=' . $month);
}
$due = rows('SELECT r.referrer_id, u.name, u.email, u.phone, SUM(r.reward) total, COUNT(*) n, pa.bank, pa.holder, pa.account_enc FROM referral_rewards r JOIN users u ON u.id = r.referrer_id LEFT JOIN payout_accounts pa ON pa.user_id = r.referrer_id WHERE r.status IN ("scheduled","carried") AND r.pay_month <= ? GROUP BY r.referrer_id ORDER BY total DESC', [$month]);
if (input('csv')) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=payout_' . $month . '.csv');
    echo "\xEF\xBB\xBF이름,이메일,은행,예금주,계좌번호,지급액(세전),원천징수3.3%,실지급액\n";
    foreach ($due as $d) { if ($d['total'] < $min) continue; $tax = (int) floor($d['total'] * 0.033 / 10) * 10; echo implode(',', array_map(fn($v) => '"' . $v . '"', [$d['name'], $d['email'], $d['bank'], $d['holder'], $d['account_enc'] ? decrypt_str($d['account_enc']) : '', $d['total'], $tax, $d['total'] - $tax])) . "\n"; }
    exit;
}
$recent = rows('SELECT r.*, u.email ref_email, e.email ee_email FROM referral_rewards r JOIN users u ON u.id = r.referrer_id JOIN users e ON e.id = r.referee_id ORDER BY r.id DESC LIMIT 50');
ad_head('추천 정산', 'ref');
?>
<div class="mp-head"><h1>추천 정산 — <?= e($month) ?> 지급분</h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="?m=<?= date('Y-m', strtotime($month . '-01 -1 month')) ?>">←</a><a class="btn btn-sm btn-line" href="?m=<?= date('Y-m', strtotime($month . '-01 +1 month')) ?>">→</a><a class="btn btn-sm btn-line" href="?m=<?= e($month) ?>&csv=1">이체용 CSV</a></div></div>
<p class="hint">결제월 익익월 5일 지급. 지급 기준액 <?= won($min) ?>. 순서: ① 기준액 미만 이월 → ② CSV로 이체 → ③ 지급 완료 처리. (사업소득 3.3% 원천징수는 CSV에 계산되어 있습니다)</p>
<form method="post" style="margin:12px 0"><?= csrf_field() ?><input type="hidden" name="act" value="carry"><input type="hidden" name="m" value="<?= e($month) ?>"><button class="btn btn-sm btn-line">① 기준액 미만 다음 달로 이월</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>추천인</th><th>건수</th><th>지급액</th><th>계좌</th><th></th></tr></thead><tbody>
<?php if (!$due): ?><tr><td colspan="5" class="empty">지급 대상이 없어요.</td></tr><?php endif; ?>
<?php foreach ($due as $d): ?><tr><td><?= e($d['name']) ?><br><small class="muted"><?= e($d['email']) ?></small></td><td><?= (int) $d['n'] ?></td><td><b><?= won($d['total']) ?></b><?= $d['total'] < $min ? ' <span class="badge badge-gray">기준 미만</span>' : '' ?></td><td><?= $d['bank'] ? e($d['bank'] . ' ' . $d['holder']) : '<span class="err">미등록</span>' ?></td>
<td><?php if ($d['total'] >= $min): ?><form method="post" data-confirm="이체를 마쳤나요? 한 번 더"><?= csrf_field() ?><input type="hidden" name="act" value="pay"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="referrer_id" value="<?= (int) $d['referrer_id'] ?>"><button type="submit" class="btn btn-sm btn-navy">③ 지급 완료</button></form><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<section class="panel"><h2>최근 적립</h2><div class="tbl-wrap" style="margin-top:8px"><table class="tbl"><thead><tr><th>추천인</th><th>결제자</th><th>결제액</th><th>수수료</th><th>지급월</th><th>상태</th></tr></thead><tbody>
<?php foreach ($recent as $r): ?><tr><td><?= e($r['ref_email']) ?></td><td><?= e($r['ee_email']) ?></td><td><?= won($r['pay_amount']) ?></td><td><?= won($r['reward']) ?></td><td><?= e($r['pay_month']) ?></td><td><?= badge($r['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php ad_foot(); ?>
