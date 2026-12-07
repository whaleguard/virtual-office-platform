<?php
/**
 * 토스페이먼츠 웹훅 — 개발자센터 › 웹훅에 https://도메인/contract/webhook.php 등록
 * 가상계좌 입금(DEPOSIT_CALLBACK) 및 결제 상태 변경(PAYMENT_STATUS_CHANGED) 처리
 * 위변조 방지를 위해 결제 조회 API로 상태를 재확인합니다.
 */
require dirname(__DIR__) . '/inc/boot.php';
$body = json_decode((string) file_get_contents('php://input'), true) ?: [];
log_to('webhook.log', json_encode($body, JSON_UNESCAPED_UNICODE));

$orderId = $body['orderId'] ?? ($body['data']['orderId'] ?? null);
$p = $orderId ? row('SELECT * FROM payments WHERE order_id = ?', [$orderId]) : null;
if (!$p) json_out(['ok' => true]);

$key = $p['payment_key'] ?: ($body['data']['paymentKey'] ?? '');
if (!$key) json_out(['ok' => true]);
$res = toss_req('GET', '/v1/payments/' . rawurlencode($key));
$j = $res['json'] ?? [];
if (($j['orderId'] ?? '') !== $p['order_id']) json_out(['ok' => false], 400);

switch ($j['status'] ?? '') {
    case 'DONE':
        if ((int) $j['totalAmount'] === (int) $p['amount']) on_payment_done((int) $p['id'], $j);
        break;
    case 'CANCELED':
    case 'PARTIAL_CANCELED':
        update('payments', ['status' => 'refunded', 'raw' => $res['raw']], 'id = ?', [$p['id']]);
        break;
    case 'EXPIRED':
    case 'ABORTED':
        if ($p['status'] !== 'done') update('payments', ['status' => 'cancelled', 'raw' => $res['raw']], 'id = ?', [$p['id']]);
        break;
}
json_out(['ok' => true]);
