<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner();
$ids = partner_branch_ids((int) $p['id']); $in = in_ph($ids);
$mStart = date('Y-m-01');
$k = [
    'active' => (int) val("SELECT COUNT(*) FROM contracts WHERE status = 'active' AND branch_id IN ($in)", $ids),
    'new_m' => (int) val("SELECT COUNT(*) FROM contracts WHERE status IN ('active','paid') AND branch_id IN ($in) AND created_at >= ?", [...$ids, $mStart]),
    'expire' => (int) val("SELECT COUNT(*) FROM contracts WHERE status = 'active' AND auto_renew = 0 AND branch_id IN ($in) AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)", $ids),
    'mail_req' => (int) val("SELECT COUNT(*) FROM mails WHERE request_status = 'requested' AND branch_id IN ($in)", $ids),
];
$cur = row('SELECT * FROM partner_settlements WHERE partner_id = ? AND month = ?', [$p['id'], date('Y-m')]);
$last = row('SELECT * FROM partner_settlements WHERE partner_id = ? AND month = ?', [$p['id'], date('Y-m', strtotime($mStart . ' -1 month'))]);
$branches = rows("SELECT b.*, (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status = 'active') n FROM branches b WHERE b.id IN ($in)", $ids);
$insp = rows("SELECT i.*, c.company_name, c.ceo_name, c.room_no, b.name bname FROM inspections i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE c.branch_id IN ($in) AND i.visit_date >= CURDATE() AND i.status IN ('requested','confirmed') ORDER BY i.visit_date, i.visit_time LIMIT 6", $ids);
$recent = rows("SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.branch_id IN ($in) AND c.status <> 'pending' ORDER BY c.id DESC LIMIT 6", $ids);
pt_head('대시보드', 'home', $p);
$payDay = (int) setting('partner_pay_day', '10');
?>
<h1>안녕하세요, <?= e($p['ceo_name']) ?> 대표님</h1>
<?php if (!$p['bank']): ?><div class="flash flash-err" style="margin:16px 0 0">정산 받을 계좌가 아직 없어요. <a class="link-u" href="/partner/agreement.php">계좌 등록하기</a></div><?php endif; ?>
<div class="kpis" style="margin-top:20px">
  <div class="kpi"><div class="l">계약중인 고객</div><div class="v"><?= number_format($k['active']) ?></div><div class="s">이번 달 신규 <?= $k['new_m'] ?></div></div>
  <div class="kpi"><div class="l">이번 달 예상 정산액</div><div class="v"><?= won($cur['payout'] ?? 0) ?></div><div class="s">결제 <?= (int) ($cur['pay_count'] ?? 0) ?>건 · 매일 새로 집계</div></div>
  <div class="kpi"><div class="l">지난달 정산</div><div class="v"><?= won($last['payout'] ?? 0) ?></div><div class="s"><?= $last ? badge($last['status']) . ' ' . ($last['status'] === 'transferred' ? date_kr($last['transferred_at'], 'm.d') . ' 지급' : $payDay . '일 지급 예정') : '내역 없음' ?></div></div>
  <div class="kpi"><div class="l">처리할 우편물 요청</div><div class="v"><?= $k['mail_req'] ?></div><div class="s"><a class="link-u" href="/partner/mails.php">바로 가기</a> · 30일 내 만료 <?= $k['expire'] ?></div></div>
</div>
<div class="cols">
  <section class="panel"><div class="panel-head"><h2>내 지점</h2><a class="link-u" href="/partner/branch.php" style="font-size:13px">지점 정보 수정</a></div>
    <table class="tbl" style="min-width:0"><tbody><?php foreach ($branches as $b): ?><tr><td><b><?= e($b['name']) ?></b><br><small class="muted"><?= e($b['address'] . ' ' . $b['address_detail']) ?></small></td><td><?= $b['active'] ? '<span class="badge badge-green">사이트 노출중</span>' : '<span class="badge badge-gray">비공개</span>' ?></td><td style="text-align:right">계약중 <b><?= (int) $b['n'] ?></b></td></tr><?php endforeach; ?></tbody></table>
  </section>
  <section class="panel"><div class="panel-head"><h2>다가오는 세무서 실사</h2><a class="link-u" href="/partner/mails.php#insp" style="font-size:13px">전체</a></div>
    <?php if (!$insp): ?><div class="empty">예정된 실사가 없어요.</div><?php endif; ?>
    <table class="tbl" style="min-width:0"><tbody><?php foreach ($insp as $i): ?><tr><td><?= date_kr($i['visit_date'], 'm.d') ?> <?= e($i['visit_time']) ?></td><td><?= e($i['room_no']) ?> <?= e($i['company_name'] ?: $i['ceo_name']) ?></td><td><?= e($i['tax_office']) ?></td><td><?= badge($i['status']) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>
</div>
<section class="panel"><div class="panel-head"><h2>최근 계약</h2><a class="link-u" href="/partner/customers.php" style="font-size:13px">전체</a></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>계약일</th><th>지점·호수</th><th>상호</th><th>대표자</th><th>상품</th><th>상태</th></tr></thead><tbody>
  <?php if (!$recent): ?><tr><td colspan="6" class="empty">아직 계약이 없어요. 지점이 사이트에 공개되면 여기에 바로 나타나요.</td></tr><?php endif; ?>
  <?php foreach ($recent as $c): ?><tr><td><?= date_kr($c['created_at'], 'y.m.d') ?></td><td><?= e($c['bname']) ?> <?= e($c['room_no']) ?></td><td><?= e($c['company_name'] ?: '(설립 예정)') ?></td><td><?= e($c['ceo_name']) ?></td><td><?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?> · <?= $c['cycle'] === 'month' ? '월간' : '연간' ?></td><td><?= badge($c['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php pt_foot(); ?>
