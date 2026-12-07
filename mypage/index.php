<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = mp_head('대시보드', 'home');
$uid = (int) $u['id'];
$active = active_contracts($uid);
$nextBill = val('SELECT MIN(next_billing_date) FROM contracts WHERE user_id = ? AND status = "active"', [$uid]);
$unread = (int) val('SELECT COUNT(*) FROM mails WHERE user_id = ? AND is_read = 0', [$uid]);
$unreadReg = (int) val('SELECT COUNT(*) FROM mails WHERE user_id = ? AND is_read = 0 AND mail_type = "registered"', [$uid]);
$sched = (int) val('SELECT COALESCE(SUM(reward),0) FROM referral_rewards WHERE referrer_id = ? AND status IN ("scheduled","carried")', [$uid]);
$credits = (int) setting('quote_monthly_credits', '30') - (int) val('SELECT COUNT(*) FROM quotes WHERE user_id = ? AND DATE_FORMAT(created_at, "%Y-%m") = ?', [$uid, date('Y-m')]);
$pendingSign = rows('SELECT c.id, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND c.status = "paid"', [$uid]);
$pendingPay = rows('SELECT order_id, order_name, status FROM payments WHERE user_id = ? AND status IN ("ready","waiting_deposit") AND contract_id IS NOT NULL AND created_at > DATE_SUB(NOW(), INTERVAL 3 DAY) ORDER BY id DESC LIMIT 3', [$uid]);
$mails = rows('SELECT m.*, b.name bname FROM mails m JOIN branches b ON b.id = m.branch_id WHERE m.user_id = ? ORDER BY m.id DESC LIMIT 4', [$uid]);
?>
<div class="promo">
  <a class="p1" href="/services.php?c=corp_setup"><small>법인설립</small><b>법인 전환 고민된다면, 절차와 비용부터 한눈에</b></a>
  <a class="p2" href="/services.php?c=trademark"><small>상표등록</small><b>내 브랜드 이름, 상표등록으로 지키기</b></a>
  <a class="p3" href="/mypage/referral.php"><small>파트너스</small><b>친구가 결제하면 결제 금액의 <?= e(setting('referral_rate', '10')) ?>%를 드려요</b></a>
</div>
<div class="mp-head"><div><div class="muted" style="font-size:14px">안녕하세요, <?= e($u['name'] ?: '회원') ?> 대표님</div><h1>대시보드</h1></div><a class="btn btn-gold" href="/contract/">+ 새 지점 계약</a></div>

<?php foreach ($pendingSign as $p): ?>
  <div class="flash flash-ok" style="margin:0 0 16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><b><?= e($p['bname']) ?></b> 결제가 완료됐어요. 전자계약 서명만 남았어요.</span><a class="btn btn-navy btn-sm" href="/contract/sign.php?id=<?= (int) $p['id'] ?>">서명하기</a></div>
<?php endforeach; ?>
<?php foreach ($pendingPay as $p): ?>
  <div class="flash" style="margin:0 0 16px;background:#FBF0DC;color:var(--amber);display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span><?= e($p['order_name']) ?> — <?= $p['status'] === 'waiting_deposit' ? '입금 대기 중' : '결제 대기 중' ?></span><?php if ($p['status'] === 'ready'): ?><a class="btn btn-sm btn-navy" href="/contract/pay.php?order=<?= e(urlencode($p['order_id'])) ?>">결제 이어하기</a><?php endif; ?></div>
<?php endforeach; ?>

<div class="kpis">
  <div class="kpi dark"><div class="l">계약 중인 지점</div><div class="v"><?= count($active) ?>곳</div><div class="s" style="color:#A9B1BF">다음 결제 <?= $nextBill ? date_kr($nextBill) : '-' ?></div></div>
  <div class="kpi"><div class="l">안 읽은 우편물</div><div class="v"><?= $unread ?>건</div><div class="s"><?= $unreadReg ? '등기 ' . $unreadReg . '건 포함' : '&nbsp;' ?></div></div>
  <div class="kpi"><div class="l">추천 정산 예정액</div><div class="v"><?= won($sched) ?></div><div class="s">결제월 익익월 5일 지급</div></div>
  <div class="kpi"><div class="l">이번 달 견적서 크레딧</div><div class="v"><?= max(0, $credits) ?>개</div><div class="s">매달 1일 충전</div></div>
</div>

<div class="cols">
  <section class="panel" style="flex:2 1 480px">
    <div class="panel-head"><h2>내 계약</h2><a class="link-u" href="/mypage/contracts.php" style="font-size:13px">전체 보기</a></div>
    <?php if (!$active): ?>
      <div class="empty">계약 중인 지점이 없어요.<br><a class="btn btn-gold btn-sm" style="margin-top:12px" href="/contract/">사업자등록용 주소, 1분이면 고릅니다</a></div>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl"><thead><tr><th>상태</th><th>지점 · 호수</th><th>상호명</th><th>기간</th><th>서류</th></tr></thead><tbody>
      <?php foreach ($active as $c): ?><tr><td><?= badge($c['status']) ?></td><td><?= e($c['bname']) ?> · <?= e($c['room_no']) ?></td><td><?= e($c['company_name'] ?: '-') ?></td><td><?= date_kr($c['start_date']) ?> ~ <?= date_kr($c['end_date']) ?></td><td><a class="link-u" href="/contract/doc.php?id=<?= (int) $c['id'] ?>" target="_blank">계약서</a></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:14px"><a class="btn btn-sm btn-line" href="/mypage/bizreg.php">사업자등록 신청 도우미</a><a class="btn btn-sm btn-line" href="/mypage/inspection.php">세무서 실사 예약</a><a class="btn btn-sm btn-line" href="/mypage/contracts.php">연장 · 해지</a></div>
    <?php endif; ?>
  </section>
  <section class="panel" style="flex:1 1 300px">
    <div class="panel-head"><h2>최근 우편물</h2><a class="link-u" href="/mypage/mails.php" style="font-size:13px">전체</a></div>
    <?php if (!$mails): ?><div class="empty">아직 도착한 우편물이 없어요.</div><?php endif; ?>
    <?php foreach ($mails as $m): ?>
      <a href="/mypage/mails.php?open=<?= (int) $m['id'] ?>" style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--line2);align-items:center">
        <?php if ($m['photo']): ?><img class="mailthumb" src="<?= e($m['photo']) ?>" alt=""><?php else: ?><span class="mailthumb"></span><?php endif; ?>
        <span><b style="font-size:14px"><?= e($m['sender'] ?: '발신인 미상') ?></b> <?= $m['mail_type'] === 'registered' ? '<span class="badge badge-red">등기</span>' : ($m['mail_type'] === 'parcel' ? '<span class="badge badge-gray">택배</span>' : '') ?><br><small class="muted"><?= date_kr($m['created_at'], 'm.d') ?> 도착 · <?= $m['is_read'] ? '읽음' : '안읽음' ?></small></span>
      </a>
    <?php endforeach; ?>
  </section>
</div>
<?php mp_foot(); ?>
