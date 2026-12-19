<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require dirname(__DIR__) . '/inc/partner.php';
$me = require_admin();
$month = preg_match('/^\d{4}-\d{2}$/', (string) input('m')) ? input('m') : date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));

if (is_post()) {
    csrf_check();
    $sid = (int) input('sid');
    switch (input('act')) {
        case 'build': flash(partner_settle_build($month) . '개 지사 정산을 다시 계산했어요. (확정된 정산은 그대로)'); break;
        case 'confirm': flash(partner_settle_confirm($sid) ? '확정하고 지사에 정산서 알림을 보냈어요.' : '집계중인 정산만 확정할 수 있어요.'); break;
        case 'confirm_all': $n = 0; foreach (rows('SELECT id FROM partner_settlements WHERE month = ? AND status = "draft"', [$month]) as $s) $n += partner_settle_confirm((int) $s['id']) ? 1 : 0; flash("$n 건 확정하고 지사에 알렸어요."); break;
        case 'adjust':
            $s = row('SELECT * FROM partner_settlements WHERE id = ? AND status = "draft"', [$sid]);
            if ($s) { $adj = (int) input('adjust'); update('partner_settlements', ['adjust' => $adj, 'adjust_note' => (string) input('adjust_note'), 'payout' => (int) $s['payout'] - (int) $s['adjust'] + $adj], 'id = ?', [$sid]); flash('조정액을 반영했어요.'); }
            else flash('확정 전에만 조정할 수 있어요. 확정 뒤 생긴 건은 다음 달 정산에서 조정해 주세요.', 'err');
            break;
        case 'invoice': q('UPDATE partner_settlements SET invoice_received = 1 - invoice_received WHERE id = ?', [$sid]); flash('세금계산서 접수 표시를 바꿨어요.'); break;
        case 'transfer':
            $s = row('SELECT s.*, p.company_name, p.phone FROM partner_settlements s JOIN partners p ON p.id = s.partner_id WHERE s.id = ? AND s.status = "confirmed"', [$sid]);
            if ($s) {
                update('partner_settlements', ['status' => 'transferred', 'transferred_at' => date('Y-m-d H:i:s')], 'id = ?', [$sid]);
                alimtalk('partner_paid', $s['phone'], ['지사명' => $s['company_name'], '정산월' => $s['month'], '지급액' => won($s['payout'])], null, "[{$s['company_name']}] {$s['month']} 정산금 " . won($s['payout']) . " 이체를 마쳤어요.");
                flash('지급 완료로 처리하고 지사에 알렸어요.');
            }
            break;
    }
    redirect('/admin/partner_settle.php?m=' . $month);
}
$list = rows('SELECT s.*, p.company_name, p.ceo_name, p.bank, p.holder, p.account_masked, p.account_enc, p.biz_no FROM partner_settlements s JOIN partners p ON p.id = s.partner_id WHERE s.month = ? ORDER BY s.payout DESC', [$month]);
if (input('csv')) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=partner_payout_' . $month . '.csv');
    echo "\xEF\xBB\xBF지사,사업자번호,은행,예금주,계좌번호,결제건수,결제합계,결제수수료,본사수수료,조정,지급액,상태\n";
    foreach ($list as $s) echo implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string) $v) . '"', [$s['company_name'], $s['biz_no'], $s['bank'], $s['holder'], $s['account_enc'] ? decrypt_str($s['account_enc']) : '', $s['pay_count'], $s['gross'], $s['pg_fee'], $s['hq_fee'], $s['adjust'], $s['payout'], status_label($s['status'])[0]])) . "\n";
    exit;
}
$tot = ['gross' => 0, 'pg' => 0, 'hq' => 0, 'payout' => 0];
foreach ($list as $s) { $tot['gross'] += $s['gross']; $tot['pg'] += $s['pg_fee']; $tot['hq'] += $s['hq_fee']; $tot['payout'] += $s['payout']; }
$drafts = count(array_filter($list, fn($s) => $s['status'] === 'draft'));
ad_head('지사 정산', 'psettle');
$prev = date('Y-m', strtotime($month . '-01 -1 month')); $next = date('Y-m', strtotime($month . '-01 +1 month'));
?>
<div class="mp-head"><h1>지사 정산 — <?= e($month) ?></h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="?m=<?= $prev ?>" aria-label="이전 달">←</a><a class="btn btn-sm btn-line" href="?m=<?= $next ?>" aria-label="다음 달">→</a><a class="btn btn-sm btn-line" href="?m=<?= e($month) ?>&csv=1">이체용 CSV</a></div></div>
<p class="hint">자동으로 돌아가요: 매일 새벽 이번 달 예상 정산을 다시 계산 → 매월 1일 지난달 정산서 생성 → <?= (int) setting('partner_confirm_day', '5') ?>일 자동 확정 + 지사 알림. 본사는 <?= (int) setting('partner_pay_day', '10') ?>일에 CSV로 이체하고 <b>지급 완료</b>만 누르면 됩니다. 수수료율·날짜는 사이트 설정에서 바꿀 수 있어요.</p>
<div class="kpis" style="margin-top:16px">
  <div class="kpi"><div class="l">지사 지점 결제 합계</div><div class="v"><?= won($tot['gross']) ?></div></div>
  <div class="kpi"><div class="l">본사 수수료 수입</div><div class="v"><?= won($tot['hq']) ?></div><div class="s">결제 수수료 <?= won($tot['pg']) ?> 별도</div></div>
  <div class="kpi"><div class="l">지사 지급 합계</div><div class="v"><?= won($tot['payout']) ?></div><div class="s"><?= count($list) ?>개 지사</div></div>
</div>
<div class="filters" style="margin:16px 0 0">
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="build"><input type="hidden" name="m" value="<?= e($month) ?>"><button class="btn btn-sm btn-line">지금 다시 계산</button></form>
  <?php if ($drafts): ?><form method="post" data-confirm="<?= $drafts ?>개 지사 정산을 확정하고 알림을 보낼까요?"><?= csrf_field() ?><input type="hidden" name="act" value="confirm_all"><input type="hidden" name="m" value="<?= e($month) ?>"><button class="btn btn-sm btn-navy">집계중 <?= $drafts ?>건 모두 확정</button></form><?php endif; ?>
</div>
<div class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>지사</th><th>건수</th><th>결제 합계</th><th>결제 수수료</th><th>본사 수수료</th><th>조정</th><th>지급액</th><th>계좌</th><th>세금계산서</th><th>상태</th><th></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="11" class="empty">이 달 정산이 없어요. 지사 지점에서 결제가 생기면 자동으로 만들어져요.</td></tr><?php endif; ?>
<?php foreach ($list as $s): ?><tr>
  <td><a class="link-u" href="/admin/partners.php?id=<?= (int) $s['partner_id'] ?>"><b><?= e($s['company_name']) ?></b></a><br><small class="muted">수수료 <?= e(rtrim(rtrim($s['fee_rate'], '0'), '.')) ?>%</small></td>
  <td><?= (int) $s['pay_count'] ?></td><td><?= won($s['gross']) ?></td><td><?= won($s['pg_fee']) ?></td><td><?= won($s['hq_fee']) ?></td>
  <td><?php if ($s['status'] === 'draft'): ?><form method="post" class="pt-inline"><?= csrf_field() ?><input type="hidden" name="act" value="adjust"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><input class="inp" type="number" name="adjust" value="<?= (int) $s['adjust'] ?>" style="width:100px" aria-label="조정액"><input class="inp" name="adjust_note" value="<?= e($s['adjust_note']) ?>" placeholder="사유" style="width:110px" aria-label="조정 사유"><button class="btn btn-sm btn-line">반영</button></form><?php else: ?><?= (int) $s['adjust'] ? won($s['adjust']) . '<br><small class="muted">' . e($s['adjust_note']) . '</small>' : '-' ?><?php endif; ?></td>
  <td><b><?= won($s['payout']) ?></b></td>
  <td><?= $s['bank'] ? e($s['bank'] . ' ' . $s['account_masked']) : '<span class="err">미등록</span>' ?></td>
  <td><?php if ($s['status'] !== 'draft'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="invoice"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm <?= $s['invoice_received'] ? 'btn-line' : 'btn-line' ?>"><?= $s['invoice_received'] ? '접수 ✓' : '미접수' ?></button></form><?php else: ?>-<?php endif; ?></td>
  <td><?= badge($s['status']) ?></td>
  <td><?php if ($s['status'] === 'draft'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="confirm"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-line">확정</button></form>
      <?php elseif ($s['status'] === 'confirmed'): ?><form method="post" data-confirm="<?= e($s['company_name']) ?>에 <?= won($s['payout']) ?> 이체를 마쳤나요?"><?= csrf_field() ?><input type="hidden" name="act" value="transfer"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-navy">지급 완료</button></form>
      <?php else: ?><small class="muted"><?= date_kr($s['transferred_at'], 'm.d') ?></small><?php endif; ?></td>
</tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
