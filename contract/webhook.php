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
        if (apply_refund((int) $p['id'], $j, $res['raw']) && $p['contract_id']) {
            // 토스 관리자 화면에서 바로 취소한 경우: 아직 서명 전이면 계약도 닫고, 이용 중이면 본사가 판단
            update('contracts', ['status' => 'refunded', 'auto_renew' => 0], 'id = ? AND status = "paid"', [$p['contract_id']]);
            $c = row('SELECT doc_no, status FROM contracts WHERE id = ?', [$p['contract_id']]);
            if ($c['status'] === 'active') notify_hq('payment_check', ['계약번호' => $c['doc_no'], '금액' => won($p['amount'])], "[결제 확인 필요] 계약 {$c['doc_no']} 의 결제 " . won($p['amount']) . ' 이 전액 취소됐는데 계약은 아직 이용 중이에요. 관리자 › 계약에서 확인해 주세요.');
        }
        break;
    case 'EXPIRED':
    case 'ABORTED':
        update('payments', ['status' => 'cancelled', 'raw' => $res['raw']], 'id = ? AND status IN ("ready","waiting_deposit","failed")', [$p['id']]);
        break;
}
json_out(['ok' => true]);
