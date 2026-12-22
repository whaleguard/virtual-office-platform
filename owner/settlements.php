<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$l = require_landlord();
$list = rows('SELECT * FROM landlord_settlements WHERE landlord_id = ? ORDER BY month DESC', [$l['id']]);
$sum = ['draft' => 0, 'confirmed' => 0, 'transferred' => 0];
foreach ($list as $s) $sum[$s['status']] += (int) $s['share'];
lo_head('정산금', 'settle', $l);
?>
<div class="mp-head"><h1>정산금</h1></div>
<p class="hint" style="margin-top:-8px">정산 방식: <b><?= e(landlord_share_label($l)) ?></b>. 정산 대상 금액은 결제액에서 환불액과 카드 결제 수수료(PG 실비)를 뺀 금액이에요. 한 달 매출은 30일 환불 기간이 지난 뒤 다다음 달 1일에 확정되고, <?= (int) setting('landlord_pay_day', '5') ?>일까지 <?= $l['bank'] ? e($l['bank'] . ' ' . $l['account_masked']) : '등록하신 계좌' ?>로 보내드려요. 지급한 뒤 생긴 환불은 다음 정산에서 빼요. (<a class="link-u" href="/owner/terms.php#t9">약관 제9조</a>)</p>
<div class="kpis"><div class="kpi"><div class="l">이번 달 집계 중</div><div class="v"><?= won($sum['draft']) ?></div></div><div class="kpi"><div class="l">지급 예정 (확정)</div><div class="v"><?= won($sum['confirmed']) ?></div></div><div class="kpi"><div class="l">누적 지급액</div><div class="v"><?= won($sum['transferred']) ?></div></div></div>
<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>정산월</th><th>결제 건수</th><th>결제 금액</th><th>환불</th><th>PG 수수료</th><th>정산 대상</th><th>기준</th><th>정산금</th><th>상태</th><th>지급일</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="10" class="empty">아직 정산 내역이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $s): ?><tr><td><a class="link-u" href="/owner/?m=<?= e($s['month']) ?>"><b><?= e($s['month']) ?></b></a></td><td><?= (int) $s['pay_count'] ?></td><td><?= won($s['gross']) ?></td><td><?= $s['refund'] ? '−' . won($s['refund']) : '-' ?></td><td>−<?= won($s['pg_fee']) ?></td><td><?= won($s['net']) ?></td><td class="muted"><?= e($s['basis']) ?></td><td><b><?= won($s['share']) ?></b><?= $s['adjust'] ? '<br><small class="muted">지난 환불 공제 ' . won($s['adjust']) . '</small>' : '' ?></td><td><?= badge($s['status']) ?></td><td><?= $s['transferred_at'] ? date_kr($s['transferred_at'], 'y.m.d') : ($s['pay_date'] ? '<span class="muted">' . date_kr($s['pay_date'], 'y.m.d') . ' 예정</span>' : '-') ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php lo_foot(); ?>
