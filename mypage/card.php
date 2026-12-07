<?php
/** 정기결제 카드 변경: 빌링 인증 → 새 빌링키로 교체 */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$c = my_contract((int) input('id'), $uid);
if (!$c || $c['cycle'] !== 'month' || ($_SESSION['card_change'] ?? 0) !== (int) $c['id']) redirect('/mypage/billing.php');

if (isset($_GET['authKey'])) {
    if (input('customerKey') !== $c['customer_key']) { flash('카드 정보가 올바르지 않아요.', 'err'); redirect('/mypage/billing.php'); }
    $iss = toss_issue_billing_key((string) input('authKey'), $c['customer_key']);
    if ($iss['status'] === 200 && !empty($iss['json']['billingKey'])) {
        update('contracts', ['billing_key' => $iss['json']['billingKey']], 'id = ?', [$c['id']]);
        unset($_SESSION['card_change']);
        flash('결제 카드를 변경했어요.');
    } else flash('카드 변경에 실패했어요: ' . ($iss['json']['message'] ?? ''), 'err');
    redirect('/mypage/billing.php');
}
mp_head('결제 카드 변경', 'billing');
?>
<div class="mp-head"><h1>결제 카드 변경</h1></div>
<section class="panel" style="margin-top:0;max-width:520px">
  <p><?= e($c['bname'] . ' ' . $c['room_no']) ?> · 월 <?= won($c['amount']) ?></p>
  <p class="hint">새 카드를 등록하면 다음 결제일(<?= date_kr($c['next_billing_date']) ?>)부터 새 카드로 결제돼요.</p>
  <button class="btn btn-gold btn-block" id="go">새 카드 등록</button>
  <p class="err" id="er"></p>
</section>
<script src="https://js.tosspayments.com/v2/standard"></script>
<script>
document.getElementById('go').addEventListener('click', function(){
  var p = TossPayments(<?= json_encode(cfg('toss.client_key')) ?>).payment({ customerKey: <?= json_encode($c['customer_key']) ?> });
  var base = <?= json_encode(rtrim((string) cfg('app.url'), '/')) ?>;
  p.requestBillingAuth({ method: 'CARD', successUrl: base + '/mypage/card.php?id=<?= (int) $c['id'] ?>', failUrl: base + '/mypage/billing.php', customerEmail: <?= json_encode($u['email']) ?>, customerName: <?= json_encode($u['name']) ?> })
    .catch(function(e){ document.getElementById('er').textContent = e.message || '취소되었어요.'; });
});
</script>
<?php mp_foot(); ?>
