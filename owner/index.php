<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$l = require_landlord();
$month = preg_match('/^\d{4}-\d{2}$/', (string) input('m')) && input('m') <= date('Y-m') ? input('m') : date('Y-m');
$st = landlord_branch_stats((int) $l['id'], $month);
$pendingSign = array_column(rows('SELECT branch_id, COUNT(*) n FROM landlord_tenant_signs WHERE landlord_id = ? AND status = "pending" GROUP BY branch_id', [$l['id']]), 'n', 'branch_id');
$review = rows('SELECT * FROM branches WHERE landlord_id = ? AND review_status <> "approved"', [$l['id']]);
$tot = ['tenants' => 0, 'new_n' => 0, 'gross' => 0, 'refund' => 0, 'cap' => 0];
foreach ($st as $b) { $tot['tenants'] += $b['tenants']; $tot['new_n'] += $b['new_n']; $tot['gross'] += $b['gross']; $tot['refund'] += $b['refund']; $tot['cap'] += (int) $b['capacity']; }
$s = row('SELECT * FROM landlord_settlements WHERE landlord_id = ? AND month = ?', [$l['id'], $month]);
$share = $s ? (int) $s['share'] : landlord_share_amount($l, $tot['gross'], count($st), $tot['refund']);
$payDate = $s && $s['pay_date'] ? $s['pay_date'] : landlord_pay_date($month);
$mLabel = (int) substr($month, 5) . '월';
$isNow = $month === date('Y-m');
$bid = (int) input('b');
$ids = array_map('intval', array_column($st, 'id')) ?: [0];
$asOf = $isNow ? date('Y-m-d') : date('Y-m-t', strtotime($month . '-01'));
$tenantRows = rows('SELECT c.company_name, c.ceo_name, c.biz_type, c.cycle, c.start_date, c.end_date, c.room_no, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id
    WHERE c.branch_id IN (' . implode(',', $ids) . ')' . ($bid ? ' AND c.branch_id = ' . $bid : '') . ' AND c.status IN ("active","ended") AND c.start_date <= ? AND c.end_date >= ? ORDER BY b.id, c.room_no', [$asOf, $asOf]);
lo_head('입점 현황', 'home', $l);
?>
<div class="mp-head"><h1><?= e($l['name']) ?>님 건물 입점 현황</h1>
  <form class="ad-actions" method="get"><label class="lbl" for="mm" style="margin:0 6px 0 0">기준 월</label><select id="mm" class="inp" name="m" onchange="this.form.submit()" style="height:38px;width:auto"><?php for ($i = 0; $i < 12; $i++): $mm = date('Y-m', strtotime(date('Y-m-01') . " -$i month")); ?><option value="<?= $mm ?>" <?= $mm === $month ? 'selected' : '' ?>><?= date('Y년 n월', strtotime($mm . '-01')) ?></option><?php endfor; ?></select><noscript><button class="btn btn-sm btn-line">보기</button></noscript></form>
</div>
<?php foreach ($review as $r): ?><div class="flash <?= $r['review_status'] === 'pending' ? '' : 'flash-err' ?>" style="margin:0 0 12px"><?= $r['review_status'] === 'pending' ? '본사에서 <b>' . e($r['name']) . '</b> 공간을 확인하고 있어요. 승인되면 카톡으로 알려드리고 사이트에 바로 공개돼요.' : '<b>' . e($r['name']) . '</b> 공간은 승인되지 않았어요. 사유: ' . e($r['review_note']) ?></div><?php endforeach; ?>
<?php if ($ps = array_sum($pendingSign)): ?><div class="flash flash-err" style="margin:0 0 16px">새 고객 <?= (int) $ps ?>명의 주소지 사용 승낙서에 서명해 주세요. <a class="link-u" href="/owner/contracts.php">서명하러 가기</a></div><?php endif; ?>
<div class="kpis">
  <div class="kpi"><div class="l"><?= $mLabel ?> <?= $isNow ? '현재' : '말' ?> 입점 업체</div><div class="v"><?= number_format($tot['tenants']) ?>곳</div><div class="s"><?= $tot['cap'] ? '수용 ' . $tot['cap'] . '곳 중 ' . round($tot['tenants'] / max(1, $tot['cap']) * 100) . '%' : count($st) . '개 지점' ?> · <?= $mLabel ?> 신규 <?= $tot['new_n'] ?></div></div>
  <div class="kpi"><div class="l"><?= $mLabel ?> 결제 금액</div><div class="v"><?= won($tot['gross']) ?></div><div class="s">고객이 낸 이용료 합계 (VAT 포함)<?= $tot['refund'] ? ' · 환불 ' . won($tot['refund']) : '' ?></div></div>
  <div class="kpi"><div class="l"><?= $mLabel ?> 정산금</div><div class="v"><?= won($share) ?></div><div class="s"><?= e(landlord_share_label($l)) ?> · <?= $s ? strip_tags(badge($s['status'])) : ($isNow ? '매일 새로 집계' : '집계 전') ?> · <?= date('n월 j일', strtotime($payDate)) ?> 지급</div></div>
</div>
<section class="panel"><div class="panel-head"><h2>지점별 현황 · <?= date('Y년 n월', strtotime($month . '-01')) ?></h2></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>지점</th><th>입점 업체</th><th>입점률</th><th>신규</th><th>결제 건수</th><th>결제 금액</th><th>정산금</th><th>계약 서명</th></tr></thead><tbody>
  <?php if (!$st): ?><tr><td colspan="8" class="empty">승인된 공간이 아직 없어요. <a class="link-u" href="/owner/spaces.php">내 공간</a>에서 확인하세요.</td></tr><?php endif; ?>
  <?php foreach ($st as $b): $wait = (int) ($pendingSign[$b['id']] ?? 0); ?><tr>
    <td><a class="link-u" href="?m=<?= e($month) ?>&b=<?= (int) $b['id'] ?>#tenants"><b><?= e($b['name']) ?></b></a><br><small class="muted"><?= e($b['address'] . ' ' . $b['address_detail']) ?></small></td>
    <td><b><?= (int) $b['tenants'] ?></b>곳<?= $b['capacity'] ? ' <span class="muted">/ ' . (int) $b['capacity'] . '</span>' : '' ?></td>
    <td><?php if ($b['capacity']): $r = min(100, round($b['tenants'] / max(1, $b['capacity']) * 100)); ?><div class="lo-bar" role="img" aria-label="입점률 <?= $r ?>%"><span style="width:<?= $r ?>%"></span></div><small><?= $r ?>%</small><?php else: ?><span class="muted">-</span><?php endif; ?></td>
    <td><?= (int) $b['new_n'] ?></td><td><?= (int) $b['pay_n'] ?></td><td><?= won($b['gross']) ?></td>
    <td><b><?= won(landlord_share_amount($l, (int) $b['gross'], 1, (int) $b['refund'])) ?></b></td>
    <td><?= $wait ? '<a class="badge badge-amber" href="/owner/contracts.php">' . $wait . '건 서명 필요</a>' : '<span class="badge badge-green">모두 완료</span>' ?></td>
  </tr><?php endforeach; ?>
  <?php if (count($st) > 1): ?><tr class="lo-sum"><td><b>합계</b></td><td><b><?= $tot['tenants'] ?></b>곳</td><td></td><td><?= $tot['new_n'] ?></td><td></td><td><b><?= won($tot['gross']) ?></b></td><td><b><?= won($share) ?></b></td><td></td></tr><?php endif; ?>
  </tbody></table></div>
</section>
<section class="panel" id="tenants"><div class="panel-head"><h2>입점 업체 목록 <?= $bid ? '· ' . e((string) val('SELECT name FROM branches WHERE id = ?', [$bid])) : '' ?></h2><?php if ($bid): ?><a class="link-u" href="?m=<?= e($month) ?>#tenants" style="font-size:13px">전체 지점 보기</a><?php endif; ?></div>
  <p class="hint" style="margin-top:-6px">고객 개인정보 보호를 위해 상호 일부를 가려서 보여드려요.</p>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>지점</th><th>호수</th><th>상호</th><th>유형</th><th>이용 기간</th></tr></thead><tbody>
  <?php if (!$tenantRows): ?><tr><td colspan="5" class="empty">이 달 입점 업체가 없어요.</td></tr><?php endif; ?>
  <?php foreach ($tenantRows as $c): ?><tr><td><?= e($c['bname']) ?></td><td><?= e($c['room_no']) ?></td><td><?= e(mask_name($c['company_name'] ?: $c['ceo_name'])) ?></td><td><?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?> · <?= $c['cycle'] === 'month' ? '월간' : '연간' ?></td><td><?= date_kr($c['start_date'], 'y.m.d') ?> ~ <?= date_kr($c['end_date'], 'y.m.d') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php lo_foot(); ?>
