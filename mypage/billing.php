<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];

if (is_post() && input('act') === 'card') {
    csrf_check();
    // 정기결제 카드 변경: 해당 계약으로 빌링 인증 재요청
    $c = my_contract((int) input('id'), $uid);
    if ($c && $c['cycle'] === 'month') { $_SESSION['card_change'] = (int) $c['id']; redirect('/mypage/card.php?id=' . $c['id']); }
}
$subs = rows('SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND c.status = "active" ORDER BY c.id DESC', [$uid]);
$page = max(1, (int) input('page', 1)); $per = 20;
$total = (int) val('SELECT COUNT(*) FROM payments WHERE user_id = ? AND status <> "ready"', [$uid]);
$pays = rows('SELECT * FROM payments WHERE user_id = ? AND status <> "ready" ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$uid]);
mp_head('구독 및 결제', 'billing');
?>
<div class="mp-head"><h1>구독 및 결제</h1></div>
<section class="panel" style="margin-top:0">
  <h2>구독 중인 계약</h2>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>지점</th><th>주기</th><th>금액</th><th>다음 결제</th><th>결제 수단</th><th></th></tr></thead><tbody>
  <?php if (!$subs): ?><tr><td colspan="6" class="empty">구독 중인 계약이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($subs as $c): ?><tr><td><?= e($c['bname'] . ' ' . $c['room_no']) ?></td><td><?= $c['cycle'] === 'month' ? '월간' : '연간' ?></td><td><?= won($c['amount']) ?></td>
    <td><?= $c['renew_fails'] ? '<span class="err">결제 실패 · ' . date_kr(date('Y-m-d', strtotime($c['renew_failed_at'] . ' +' . renew_grace_days() . ' days'))) . ' 전에 카드를 바꿔 주세요</span>' : ($c['cycle'] === 'year' && !$c['billing_key'] ? '만료 ' . date_kr($c['end_date']) : ($c['auto_renew'] ? date_kr($c['next_billing_date']) : '<span class="muted">자동갱신 해제 (만료 ' . date_kr($c['end_date']) . ')</span>')) ?></td>
    <td><?= $c['billing_key'] ? '등록 카드 자동결제' : ($c['cycle'] === 'year' ? '만료 전 연장 결제' : '-') ?></td>
    <td><?php if ($c['cycle'] === 'month'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="card"><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><button class="btn btn-sm btn-line">결제 수단 변경</button></form><?php else: ?><a class="btn btn-sm btn-line" href="/mypage/contracts.php">연장</a><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel">
  <h2>결제 내역</h2>
  <div class="hint" style="margin:6px 0 8px">총 <?= $total ?>개</div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>상태</th><th>결제일</th><th>상품</th><th>결제수단</th><th>구매자명</th><th>금액</th><th>영수증</th></tr></thead><tbody>
  <?php if (!$pays): ?><tr><td colspan="7" class="empty">결제 내역이 없습니다.</td></tr><?php endif; ?>
  <?php foreach ($pays as $p): ?><tr><td><?= badge($p['status']) ?></td><td><?= date_kr($p['paid_at'] ?: $p['created_at'], 'Y.m.d H:i') ?></td><td><?= e($p['order_name']) ?></td><td><?= e($p['method'] ?: '-') ?></td><td><?= e($p['buyer_name']) ?></td><td><b><?= won($p['amount']) ?></b><?php if ($p['refunded_amount'] && $p['status'] === 'done'): ?><br><small class="muted">환불 <?= won($p['refunded_amount']) ?></small><?php endif; ?></td>
    <td><?= $p['receipt_url'] ? '<a class="link-u" href="' . e($p['receipt_url']) . '" target="_blank" rel="noopener">영수증</a>' : '-' ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?= paginate($total, $per, $page, '/mypage/billing.php') ?>
</section>
<?php mp_foot(); ?>
