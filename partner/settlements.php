<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner();
$id = (int) input('id');
$payDay = (int) setting('partner_pay_day', '10');

if ($id) {
    $s = row('SELECT * FROM partner_settlements WHERE id = ? AND partner_id = ?', [$id, $p['id']]);
    if (!$s) redirect('/partner/settlements.php');
    $items = rows('SELECT i.*, c.doc_no, c.company_name, c.ceo_name, c.room_no, c.cycle, b.name bname, pm.paid_at, pm.order_name FROM partner_settlement_items i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = i.branch_id JOIN payments pm ON pm.id = i.payment_id WHERE i.settlement_id = ? ORDER BY pm.paid_at', [$id]);
    pt_head($s['month'] . ' 정산서', 'settle', $p);
    ?>
    <div class="mp-head"><h1><?= e($s['month']) ?> 정산서 <?= badge($s['status']) ?></h1><div class="ad-actions"><button type="button" class="btn btn-sm btn-line" onclick="print()">인쇄·PDF 저장</button><a class="btn btn-sm btn-line" href="/partner/settlements.php">목록</a></div></div>
    <section class="panel pt-bill">
      <div class="pt-bill-row"><span>결제 합계 (<?= (int) $s['pay_count'] ?>건)</span><b><?= won($s['gross']) ?></b></div>
      <div class="pt-bill-row"><span>결제 수수료 <?= e(rtrim(rtrim($s['pg_rate'], '0'), '.')) ?>%</span><b>− <?= won($s['pg_fee']) ?></b></div>
      <div class="pt-bill-row"><span>본사 수수료 <?= e(rtrim(rtrim($s['fee_rate'], '0'), '.')) ?>%</span><b>− <?= won($s['hq_fee']) ?></b></div>
      <?php if ((int) $s['adjust'] !== 0): ?><div class="pt-bill-row"><span>조정 <?= $s['adjust_note'] ? '(' . e($s['adjust_note']) . ')' : '' ?></span><b><?= (int) $s['adjust'] > 0 ? '+ ' : '− ' ?><?= won(abs((int) $s['adjust'])) ?></b></div><?php endif; ?>
      <div class="pt-bill-row total"><span>지사 지급액</span><b><?= won($s['payout']) ?></b></div>
      <p class="hint" style="margin:12px 0 0"><?php
        if ($s['status'] === 'draft') echo '아직 집계 중이에요. 매일 새벽 다시 계산되고, 다음 달 ' . (int) setting('partner_confirm_day', '5') . '일에 확정돼요.';
        elseif ($s['status'] === 'confirmed') echo date_kr($s['confirmed_at'], 'm.d') . ' 확정 · ' . date('n월', strtotime($s['month'] . '-01 +1 month')) . ' ' . $payDay . '일 지급 예정. 지급액 기준으로 세금계산서를 발행해 주세요.' . ($s['invoice_received'] ? ' (세금계산서 접수 완료)' : '');
        else echo date_kr($s['transferred_at'], 'Y.m.d') . ' 지급 완료 · ' . e($p['bank'] . ' ' . $p['account_masked']);
      ?></p>
    </section>
    <section class="panel"><h2>건별 내역</h2>
      <div class="tbl-wrap" style="margin-top:8px"><table class="tbl"><thead><tr><th>결제일</th><th>지점·호수</th><th>고객</th><th>내용</th><th>결제액</th><th>결제 수수료</th><th>본사 수수료</th><th>지사 정산액</th></tr></thead><tbody>
      <?php if (!$items): ?><tr><td colspan="8" class="empty">이 달 결제가 없어요.</td></tr><?php endif; ?>
      <?php foreach ($items as $i): ?><tr><td><?= date_kr($i['paid_at'], 'm.d') ?></td><td><?= e($i['bname']) ?> <?= e($i['room_no']) ?></td><td><?= e($i['company_name'] ?: $i['ceo_name']) ?></td><td><?= e($i['order_name']) ?></td><td><?= won($i['amount']) ?></td><td><?= won($i['pg_fee']) ?></td><td><?= won($i['hq_fee']) ?></td><td><b><?= won($i['payout']) ?></b></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </section>
    <?php pt_foot(); exit;
}
$list = rows('SELECT * FROM partner_settlements WHERE partner_id = ? ORDER BY month DESC', [$p['id']]);
$sum = ['confirmed' => 0, 'transferred' => 0, 'draft' => 0];
foreach ($list as $s) $sum[$s['status']] += (int) $s['payout'];
pt_head('정산', 'settle', $p);
?>
<div class="mp-head"><h1>정산</h1></div>
<p class="hint" style="margin-top:-8px">지점에서 결제가 되면 자동으로 정산에 잡혀요. 매월 1일 지난달 정산서가 만들어지고 <?= (int) setting('partner_confirm_day', '5') ?>일에 확정, <?= $payDay ?>일에 지급돼요.</p>
<div class="kpis"><div class="kpi"><div class="l">이번 달 집계 중</div><div class="v"><?= won($sum['draft']) ?></div></div><div class="kpi"><div class="l">지급 예정 (확정)</div><div class="v"><?= won($sum['confirmed']) ?></div></div><div class="kpi"><div class="l">누적 지급액</div><div class="v"><?= won($sum['transferred']) ?></div></div></div>
<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>정산월</th><th>결제 건수</th><th>결제 합계</th><th>수수료 합계</th><th>조정</th><th>지급액</th><th>상태</th><th>세금계산서</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="8" class="empty">아직 정산 내역이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $s): ?><tr><td><a class="link-u" href="?id=<?= (int) $s['id'] ?>"><b><?= e($s['month']) ?></b></a></td><td><?= (int) $s['pay_count'] ?></td><td><?= won($s['gross']) ?></td><td><?= won($s['pg_fee'] + $s['hq_fee']) ?></td><td><?= (int) $s['adjust'] ? won($s['adjust']) : '-' ?></td><td><b><?= won($s['payout']) ?></b></td><td><?= badge($s['status']) ?></td><td><?= $s['status'] === 'draft' ? '-' : ($s['invoice_received'] ? '접수' : '<span class="muted">발행 필요</span>') ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php pt_foot(); ?>
