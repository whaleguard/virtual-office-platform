<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
ad_head('대시보드', 'home');
$today = date('Y-m-d'); $mStart = date('Y-m-01');
$k = [
    'active' => (int) val('SELECT COUNT(*) FROM contracts WHERE status = "active"'),
    'new_m' => (int) val('SELECT COUNT(*) FROM contracts WHERE status IN ("active","paid") AND created_at >= ?', [$mStart]),
    'rev_m' => (int) val('SELECT COALESCE(SUM(amount - refunded_amount),0) FROM payments WHERE status = "done" AND paid_at >= ?', [$mStart]),
    'rev_t' => (int) val('SELECT COALESCE(SUM(amount - refunded_amount),0) FROM payments WHERE status = "done" AND DATE(paid_at) = ?', [$today]),
    'expire' => (int) val('SELECT COUNT(*) FROM contracts WHERE status = "active" AND (auto_renew = 0 OR billing_key IS NULL) AND end_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)'),
    'unsigned' => (int) val('SELECT COUNT(*) FROM contracts WHERE status = "paid"'),
    'members' => (int) val('SELECT COUNT(*) FROM users WHERE status = "active" AND role = "user"'),
    'waiting' => (int) val('SELECT COUNT(*) FROM payments WHERE status = "waiting_deposit"'),
];
$daily = rows('SELECT DATE(paid_at) d, SUM(amount - refunded_amount) s FROM payments WHERE status = "done" AND paid_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) GROUP BY DATE(paid_at)');
$byDay = array_column($daily, 's', 'd'); $max = max(1, ...array_map('intval', array_values($byDay) ?: [1]));
$byBranch = rows('SELECT b.name, COUNT(c.id) n FROM branches b LEFT JOIN contracts c ON c.branch_id = b.id AND c.status = "active" GROUP BY b.id ORDER BY n DESC LIMIT 8');
$todayInsp = rows('SELECT i.*, b.name bname, c.room_no, c.ceo_name FROM inspections i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE i.visit_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY) AND i.status IN ("requested","confirmed") ORDER BY i.visit_date, i.visit_time');
$recent = rows('SELECT c.*, b.name bname, u.email FROM contracts c JOIN branches b ON b.id = c.branch_id JOIN users u ON u.id = c.user_id WHERE c.status <> "pending" ORDER BY c.id DESC LIMIT 8');
$failing = rows('SELECT c.id, c.doc_no, c.ceo_name, c.renew_fails, c.renew_failed_at, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.status = "active" AND c.renew_fails > 0 ORDER BY c.renew_failed_at');
?>
<h1>대시보드</h1>
<?php if ($failing): ?>
<section class="panel"><h2>월 이용료 결제가 실패한 계약 (<?= count($failing) ?>)</h2>
  <p class="hint">매일 다시 결제를 시도하고, 처음 실패한 날부터 <?= renew_grace_days() ?>일이 지나면 계약이 자동으로 종료돼요.</p>
  <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($failing as $f): ?><tr><td><a class="link-u" href="/admin/contracts.php?id=<?= (int) $f['id'] ?>"><?= e($f['doc_no']) ?></a></td><td><?= e($f['bname']) ?></td><td><?= e($f['ceo_name']) ?></td><td><?= (int) $f['renew_fails'] ?>번 실패 · <?= date_kr($f['renew_failed_at'], 'm.d') ?>부터</td></tr><?php endforeach; ?></tbody></table>
</section>
<?php endif; ?>
<div class="kpis" style="margin-top:20px">
  <div class="kpi dark"><div class="l">계약중</div><div class="v"><?= number_format($k['active']) ?></div><div class="s" style="color:#A9B1BF">이번 달 신규 <?= $k['new_m'] ?></div></div>
  <div class="kpi"><div class="l">이번 달 매출</div><div class="v"><?= won($k['rev_m']) ?></div><div class="s">오늘 <?= won($k['rev_t']) ?></div></div>
  <div class="kpi"><div class="l">서명 대기 / 입금 대기</div><div class="v"><?= $k['unsigned'] ?> / <?= $k['waiting'] ?></div><div class="s"><a class="link-u" href="/admin/contracts.php?st=paid">서명 대기 보기</a></div></div>
  <div class="kpi"><div class="l">30일 내 만료 (자동결제 아님)</div><div class="v"><?= $k['expire'] ?></div><div class="s">회원 <?= number_format($k['members']) ?>명</div></div>
</div>
<div class="cols">
  <section class="panel"><h2>최근 14일 매출</h2>
    <div class="chart-bars" role="img" aria-label="최근 14일 일별 매출">
    <?php for ($i = 13; $i >= 0; $i--): $d = date('Y-m-d', strtotime("-$i days")); $v = (int) ($byDay[$d] ?? 0); ?>
      <div style="height:<?= max(1, (int) round($v / $max * 100)) ?>%" title="<?= $d ?> <?= won($v) ?>"><?php if ($v): ?><b><?= round($v / 10000) ?>만</b><?php endif; ?><span><?= date('d', strtotime($d)) ?></span></div>
    <?php endfor; ?>
    </div><div style="height:24px"></div>
  </section>
  <section class="panel"><h2>지점별 계약중</h2>
    <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($byBranch as $b): ?><tr><td><?= e($b['name']) ?></td><td style="text-align:right"><b><?= (int) $b['n'] ?></b></td></tr><?php endforeach; ?></tbody></table>
  </section>
</div>
<div class="cols">
  <section class="panel"><div class="panel-head"><h2>7일 내 실사 일정</h2><a class="link-u" href="/admin/inspections.php" style="font-size:13px">전체</a></div>
    <?php if (!$todayInsp): ?><div class="empty">예정된 실사가 없어요.</div><?php endif; ?>
    <table class="tbl" style="min-width:0"><tbody><?php foreach ($todayInsp as $i): ?><tr><td><?= date_kr($i['visit_date'], 'm.d') ?> <?= e($i['visit_time']) ?></td><td><?= e($i['bname']) ?> <?= e($i['room_no']) ?></td><td><?= e($i['ceo_name']) ?></td><td><?= badge($i['status']) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>
  <section class="panel"><div class="panel-head"><h2>최근 계약</h2><a class="link-u" href="/admin/contracts.php" style="font-size:13px">전체</a></div>
    <table class="tbl" style="min-width:0"><tbody><?php foreach ($recent as $c): ?><tr><td><a class="link-u" href="/admin/contracts.php?id=<?= (int) $c['id'] ?>"><?= e($c['doc_no']) ?></a></td><td><?= e($c['bname']) ?></td><td><?= e($c['ceo_name']) ?></td><td><?= badge($c['status']) ?></td></tr><?php endforeach; ?></tbody></table>
  </section>
</div>
<?php ad_foot(); ?>
