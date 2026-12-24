<?php
require dirname(__DIR__) . '/inc/boot.php';
$u = require_login();
$p = row('SELECT * FROM payments WHERE order_id = ? AND user_id = ?', [input('order'), $u['id']]);
$c = $p ? row('SELECT * FROM contracts WHERE id = ? AND user_id = ?', [$p['contract_id'], $u['id']]) : null;
if (!$p || !$c || $c['customer_key'] !== input('customerKey')) { flash('카드 등록 정보가 올바르지 않아요.', 'err'); redirect('/mypage/'); }

if ($p['status'] === 'ready') {
    if ($why = payment_block_reason($p)) { flash($why . ' 결제는 되지 않았어요.', 'err'); redirect('/mypage/contracts.php'); }
    $iss = toss_issue_billing_key((string) input('authKey'), $c['customer_key']);
    if ($iss['status'] !== 200 || empty($iss['json']['billingKey'])) {
        flash('카드 등록에 실패했어요: ' . ($iss['json']['message'] ?? ''), 'err');
        redirect('/contract/pay.php?order=' . urlencode($p['order_id']));
    }
    update('contracts', ['billing_key' => $iss['json']['billingKey']], 'id = ?', [$c['id']]);
    $res = toss_billing_charge($iss['json']['billingKey'], $c['customer_key'], (int) $p['amount'], $p['order_id'], $p['order_name'], $u['email'], $p['buyer_name']);
    if (toss_uncertain($res)) {
        $chk = toss_payment_by_order($p['order_id']);
        if (($chk['json']['status'] ?? '') === 'DONE') $res = $chk;
        elseif ($chk['status'] !== 404) { flash('결제 결과를 확인하고 있어요. 다시 결제하지 마시고 잠시 뒤 결제 내역을 확인해 주세요.', 'err'); redirect('/mypage/billing.php'); }
    }
    if ($res['status'] === 200 && ($res['json']['status'] ?? '') === 'DONE') {
        on_payment_done((int) $p['id'], $res['json']);
    } else {
        update('payments', ['status' => 'failed', 'raw' => $res['raw']], 'id = ? AND status = "ready"', [$p['id']]);
        flash('첫 결제에 실패했어요: ' . ($res['json']['message'] ?? '') . ' 다시 결제해 주세요.', 'err');
        redirect('/contract/pay.php?order=' . urlencode($p['order_id']));
    }
}
redirect(payment_done_url($p));
