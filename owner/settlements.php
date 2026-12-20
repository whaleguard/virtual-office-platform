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
<p class="hint" style="margin-top:-8px">정산 방식: <b><?= e(landlord_share_label($l)) ?></b>. 매월 1일 지난달 정산금이 정해지고 <?= (int) setting('partner_confirm_day', '5') ?>일에 확정, <?= (int) setting('partner_pay_day', '10') ?>일에 <?= $l['bank'] ? e($l['bank'] . ' ' . $l['account_masked']) : '등록하신 계좌' ?>로 보내드려요.</p>
<div class="kpis"><div class="kpi"><div class="l">이번 달 집계 중</div><div class="v"><?= won($sum['draft']) ?></div></div><div class="kpi"><div class="l">지급 예정 (확정)</div><div class="v"><?= won($sum['confirmed']) ?></div></div><div class="kpi"><div class="l">누적 지급액</div><div class="v"><?= won($sum['transferred']) ?></div></div></div>
<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>정산월</th><th>결제 건수</th><th>결제 금액</th><th>기준</th><th>정산금</th><th>상태</th><th>지급일</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7" class="empty">아직 정산 내역이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $s): ?><tr><td><a class="link-u" href="/owner/?m=<?= e($s['month']) ?>"><b><?= e($s['month']) ?></b></a></td><td><?= (int) $s['pay_count'] ?></td><td><?= won($s['gross']) ?></td><td class="muted"><?= e($s['basis']) ?></td><td><b><?= won($s['share']) ?></b></td><td><?= badge($s['status']) ?></td><td><?= $s['transferred_at'] ? date_kr($s['transferred_at'], 'y.m.d') : '-' ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php lo_foot(); ?>
