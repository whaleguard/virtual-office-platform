<?php
require dirname(__DIR__) . '/inc/boot.php';
$u = require_login();
$p = row('SELECT * FROM payments WHERE order_id = ? AND user_id = ?', [input('order'), $u['id']]);
$c = $p ? row('SELECT * FROM contracts WHERE id = ? AND user_id = ?', [$p['contract_id'], $u['id']]) : null;
if (!$p || !$c || $c['customer_key'] !== input('customerKey')) { flash('카드 등록 정보가 올바르지 않아요.', 'err'); redirect('/mypage/'); }

if ($p['status'] === 'ready') {
    $iss = toss_issue_billing_key((string) input('authKey'), $c['customer_key']);
    if ($iss['status'] !== 200 || empty($iss['json']['billingKey'])) {
        flash('카드 등록에 실패했어요: ' . ($iss['json']['message'] ?? ''), 'err');
        redirect('/contract/pay.php?order=' . urlencode($p['order_id']));
    }
    update('contracts', ['billing_key' => $iss['json']['billingKey']], 'id = ?', [$c['id']]);
    $res = toss_billing_charge($iss['json']['billingKey'], $c['customer_key'], (int) $p['amount'], $p['order_id'], $p['order_name'], $u['email'], $p['buyer_name']);
    if ($res['status'] === 200 && ($res['json']['status'] ?? '') === 'DONE') {
        on_payment_done((int) $p['id'], $res['json']);
    } else {
        update('payments', ['status' => 'failed', 'raw' => $res['raw']], 'id = ?', [$p['id']]);
        flash('첫 결제에 실패했어요: ' . ($res['json']['message'] ?? ''), 'err');
        // 재시도를 위해 새 주문 생성
        $new = new_order_id();
        insert('payments', ['order_id' => $new, 'user_id' => $u['id'], 'contract_id' => $c['id'], 'order_name' => $p['order_name'], 'amount' => $p['amount'], 'buyer_name' => $p['buyer_name']]);
        redirect('/contract/pay.php?order=' . urlencode($new));
    }
}
redirect('/contract/sign.php?id=' . $c['id']);
