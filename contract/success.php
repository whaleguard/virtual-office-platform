<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
$u = require_login();
$orderId = (string) input('orderId');
$p = row('SELECT * FROM payments WHERE order_id = ? AND user_id = ?', [$orderId, $u['id']]);
if (!$p) { flash('결제 정보를 찾을 수 없어요.', 'err'); redirect('/mypage/'); }
if ((int) input('amount') !== (int) $p['amount']) { flash('결제 금액이 일치하지 않아요.', 'err'); redirect('/mypage/billing.php'); }

if ($p['status'] === 'ready') {
    // 승인 전에는 돈이 빠져나가지 않으므로, 그 사이 취소된 계약이면 여기서 멈춤
    if ($why = payment_block_reason($p)) { flash($why . ' 결제는 되지 않았어요.', 'err'); redirect('/mypage/contracts.php'); }
    $res = toss_confirm((string) input('paymentKey'), $orderId, (int) $p['amount']);
    if (toss_uncertain($res)) {
        // 응답이 끊겼거나 이미 처리된 결제: 실제 결제 여부를 다시 확인
        $chk = toss_payment_by_order($orderId);
        if ($chk['status'] === 200 && in_array($chk['json']['status'] ?? '', ['DONE', 'WAITING_FOR_DEPOSIT'], true) && (int) ($chk['json']['totalAmount'] ?? 0) === (int) $p['amount']) $res = $chk;
        elseif ($chk['status'] !== 404) { flash('결제 결과를 확인하고 있어요. 다시 결제하지 마시고 잠시 뒤 결제 내역을 확인해 주세요.', 'err'); redirect('/mypage/billing.php'); }
    }
    $j = $res['json'] ?? [];
    if ($res['status'] !== 200) {
        update('payments', ['status' => 'failed', 'raw' => $res['raw']], 'id = ? AND status = "ready"', [$p['id']]);
        flash('결제 승인에 실패했어요: ' . ($j['message'] ?? '알 수 없는 오류') . ' 다시 결제해 주세요.', 'err');
        redirect('/contract/pay.php?order=' . urlencode($orderId));
    }
    if (($j['status'] ?? '') === 'WAITING_FOR_DEPOSIT') {
        $va = $j['virtualAccount'] ?? [];
        update('payments', ['status' => 'waiting_deposit', 'method' => '가상계좌', 'payment_key' => $j['paymentKey'] ?? null,
            'vbank_info' => json_encode(['bank' => $va['bankCode'] ?? '', 'account' => $va['accountNumber'] ?? '', 'due' => $va['dueDate'] ?? '', 'holder' => $va['customerName'] ?? ''], JSON_UNESCAPED_UNICODE),
            'raw' => $res['raw']], 'id = ? AND status = "ready"', [$p['id']]);
    } else {
        on_payment_done((int) $p['id'], $j);
    }
    $p = row('SELECT * FROM payments WHERE id = ?', [$p['id']]);
}

if ($p['status'] === 'done') {
    $to = payment_done_url($p);
    if ($p['contract_id'] && strpos($to, 'sign.php') === false) flash('결제가 끝났어요. 이용 기간이 연장됐어요.');
    redirect($to);
}
if ($p['status'] !== 'waiting_deposit') redirect('/contract/pay.php?order=' . urlencode($orderId));

$va = json_decode((string) $p['vbank_info'], true) ?: [];
page_head('입금 안내');
?>
<section class="wrap" style="max-width:600px;padding-top:56px">
  <div class="box center">
    <h1 class="h2" style="margin:0;font-size:28px">입금을 기다리고 있어요</h1>
    <p class="lead">아래 계좌로 입금하면 자동으로 확인되고 전자계약 단계가 열립니다.</p>
    <dl style="display:grid;grid-template-columns:90px 1fr;row-gap:10px;text-align:left;margin:24px 0 0;font-size:15px">
      <dt class="muted">은행</dt><dd style="margin:0"><?= e(toss_banks()[$va['bank'] ?? ''] ?? ($va['bank'] ?? '')) ?></dd>
      <dt class="muted">계좌번호</dt><dd style="margin:0"><b><?= e($va['account'] ?? '') ?></b></dd>
      <dt class="muted">금액</dt><dd style="margin:0"><?= won($p['amount']) ?></dd>
      <dt class="muted">입금기한</dt><dd style="margin:0"><?= e(isset($va['due']) ? date_kr($va['due'], 'Y.m.d H:i') : '') ?></dd>
    </dl>
    <a class="btn btn-navy btn-block" style="margin-top:24px" href="/mypage/billing.php">결제 내역 보기</a>
  </div>
</section>
<?php page_foot(); ?>
