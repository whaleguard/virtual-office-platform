<?php
/** 토스페이먼츠 API 래퍼 (결제 승인, 빌링키 발급·결제, 취소) */
function toss_req(string $method, string $path, ?array $body = null, ?string $idem = null): array
{
    $headers = ['Authorization: Basic ' . base64_encode(cfg('toss.secret_key', '') . ':')];
    if ($idem) $headers[] = 'Idempotency-Key: ' . $idem;
    $res = http_json($method, 'https://api.tosspayments.com' . $path, $body, $headers, 30);
    log_to('toss.log', "$method $path -> {$res['status']}");
    return $res;
}

function toss_confirm(string $paymentKey, string $orderId, int $amount): array
{
    return toss_req('POST', '/v1/payments/confirm', compact('paymentKey', 'orderId', 'amount'), 'confirm-' . $orderId);
}

function toss_issue_billing_key(string $authKey, string $customerKey): array
{
    return toss_req('POST', '/v1/billing/authorizations/issue', compact('authKey', 'customerKey'));
}

function toss_billing_charge(string $billingKey, string $customerKey, int $amount, string $orderId, string $orderName, string $email = '', string $name = ''): array
{
    return toss_req('POST', '/v1/billing/' . rawurlencode($billingKey), [
        'customerKey' => $customerKey, 'amount' => $amount, 'orderId' => $orderId,
        'orderName' => $orderName, 'customerEmail' => $email, 'customerName' => $name,
    ], 'bill-' . $orderId);
}

function toss_cancel(string $paymentKey, string $reason, ?int $amount = null): array
{
    $b = ['cancelReason' => $reason];
    if ($amount !== null) $b['cancelAmount'] = $amount;
    return toss_req('POST', '/v1/payments/' . rawurlencode($paymentKey) . '/cancel', $b, 'cancel-' . $paymentKey . '-' . ($amount ?? 'all'));
}

function new_order_id(string $prefix = 'VO'): string
{
    return $prefix . date('ymdHis') . strtoupper(rand_code(6));
}
