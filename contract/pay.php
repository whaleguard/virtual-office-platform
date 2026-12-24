<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
$u = require_login();
$p = row('SELECT * FROM payments WHERE order_id = ? AND user_id = ?', [input('order'), $u['id']]);
if (!$p) { flash('결제 정보를 찾을 수 없어요.', 'err'); redirect('/mypage/'); }
if ($p['status'] === 'done') redirect(payment_done_url($p));
if ($p['status'] === 'waiting_deposit') redirect('/contract/success.php?orderId=' . urlencode($p['order_id']) . '&amount=' . (int) $p['amount']);
if ($why = payment_block_reason($p)) { flash($why, 'err'); redirect('/mypage/contracts.php'); }
if ($p['status'] !== 'ready') redirect('/contract/pay.php?order=' . urlencode(payment_retry_order($p))); // 실패·취소된 주문은 새 주문번호로
$c = $p['contract_id'] ? row('SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$p['contract_id']]) : null;
$isBilling = $c && $c['cycle'] === 'month';
$customerKey = $c['customer_key'] ?? ('CUST' . $u['id'] . '-svc');

// 0원 결제 (할인 100% 등)
if ((int) $p['amount'] === 0) { on_payment_done((int) $p['id']); redirect(payment_done_url($p)); }

page_head('결제');
?>
<section class="wrap" style="max-width:720px;padding-top:48px">
  <h1 class="h2" style="margin:0">결제</h1>
  <div class="box" style="margin-top:24px">
    <dl style="display:grid;grid-template-columns:110px 1fr;row-gap:12px;margin:0;font-size:15px">
      <dt class="muted">상품</dt><dd style="margin:0"><b><?= e($p['order_name']) ?></b></dd>
      <?php if ($c): ?><dt class="muted">결제 방식</dt><dd style="margin:0"><?= $isBilling ? '월 정기결제 (매달 같은 날 자동 결제, 언제든 해지)' : '연간 일시 결제' ?></dd><?php endif; ?>
      <?php if ($c && $c['discount']): ?><dt class="muted">추천 할인</dt><dd style="margin:0;color:var(--gold-d)">−<?= won($c['discount']) ?></dd><?php endif; ?>
      <dt class="muted">결제 금액</dt><dd style="margin:0"><b style="font-family:var(--serif);font-size:28px"><?= won($p['amount']) ?></b> <span class="muted" style="font-size:13px">VAT 포함</span></dd>
    </dl>
  </div>
  <?php if (!$isBilling): ?>
  <div class="lbl" style="margin-top:28px">결제 수단</div>
  <div class="opt-grid g3" id="methods">
    <button type="button" class="opt on" data-m="CARD"><b>카드 · 간편결제</b><small>신용/체크카드, 토스페이·카카오페이 등</small></button>
    <button type="button" class="opt" data-m="TRANSFER"><b>계좌이체</b><small>실시간 계좌이체</small></button>
    <button type="button" class="opt" data-m="VIRTUAL_ACCOUNT"><b>무통장입금</b><small>가상계좌 발급 · 입금 확인 후 계약</small></button>
  </div>
  <?php else: ?>
  <p class="hint" style="margin-top:20px">카드를 등록하면 첫 달 요금이 바로 결제되고, 이후 매달 자동 결제됩니다.</p>
  <?php endif; ?>
  <button class="btn btn-gold btn-lg btn-block" id="pay" style="margin-top:24px"><?= $isBilling ? '카드 등록하고 결제' : won($p['amount']) . ' 결제하기' ?></button>
  <p class="err" id="perr" role="alert" style="margin-top:12px"></p>
  <p class="hint">결제는 토스페이먼츠를 통해 안전하게 처리됩니다.</p>
</section>
<script src="https://js.tosspayments.com/v2/standard"></script>
<script>
(function(){
  try { sessionStorage.removeItem('vop_wz'); } catch (e) {} // 계약 신청이 접수됐으니 작성 중이던 내용은 지움
  var method = 'CARD';
  document.querySelectorAll('#methods [data-m]').forEach(function(b){ b.addEventListener('click', function(){ document.querySelectorAll('#methods [data-m]').forEach(function(x){x.classList.remove('on');}); b.classList.add('on'); method = b.getAttribute('data-m'); }); });
  var toss = TossPayments(<?= json_encode(cfg('toss.client_key')) ?>);
  var payment = toss.payment({ customerKey: <?= json_encode($customerKey) ?> });
  var base = <?= json_encode(rtrim((string) cfg('app.url'), '/')) ?>;
  document.getElementById('pay').addEventListener('click', function(){
    var err = document.getElementById('perr'); err.textContent = '';
    <?php if ($isBilling): ?>
    payment.requestBillingAuth({ method: 'CARD', successUrl: base + '/contract/billing_success.php?order=<?= e(urlencode($p['order_id'])) ?>', failUrl: base + '/contract/fail.php', customerEmail: <?= json_encode($u['email']) ?>, customerName: <?= json_encode($p['buyer_name'] ?: $u['name']) ?> })
      .catch(function(e){ err.textContent = e.message || '카드 등록이 취소되었어요.'; });
    <?php else: ?>
    var req = { method: method, amount: { currency: 'KRW', value: <?= (int) $p['amount'] ?> }, orderId: <?= json_encode($p['order_id']) ?>, orderName: <?= json_encode(mb_substr($p['order_name'], 0, 100)) ?>,
      successUrl: base + '/contract/success.php', failUrl: base + '/contract/fail.php', customerEmail: <?= json_encode($u['email']) ?>, customerName: <?= json_encode($p['buyer_name'] ?: $u['name']) ?> };
    if (method === 'VIRTUAL_ACCOUNT') req.virtualAccount = { validHours: 72, cashReceipt: { type: '소득공제' } };
    payment.requestPayment(req).catch(function(e){ err.textContent = e.message || '결제가 취소되었어요.'; });
    <?php endif; ?>
  });
})();
</script>
<?php page_foot(); ?>
