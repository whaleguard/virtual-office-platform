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

/**
 * 취소·환불. $already = 지금까지 환불한 금액 (같은 금액을 두 번 나눠 환불해도 서로 다른 요청으로 처리되게 함)
 * 가상계좌 결제는 $account = ['bank' => 은행 코드, 'accountNumber' => 숫자만, 'holderName' => 예금주] 가 필요
 */
function toss_cancel(string $paymentKey, string $reason, ?int $amount = null, int $already = 0, ?array $account = null): array
{
    $b = ['cancelReason' => $reason];
    if ($amount !== null) $b['cancelAmount'] = $amount;
    if ($account) $b['refundReceiveAccount'] = $account;
    $idem = 'cancel-' . hash('sha256', $paymentKey . '|' . $already . '|' . json_encode($b));
    return toss_req('POST', '/v1/payments/' . rawurlencode($paymentKey) . '/cancel', $b, $idem);
}

/** 주문번호로 결제 조회 (승인 응답을 못 받았을 때 실제로 결제됐는지 확인) */
function toss_payment_by_order(string $orderId): array
{
    return toss_req('GET', '/v1/payments/orders/' . rawurlencode($orderId));
}

/** 승인 요청의 응답이 끊기거나 토스 쪽 오류라서 결제 여부를 모르는 상태인지 */
function toss_uncertain(array $res): bool
{
    return $res['status'] === 0 || $res['status'] >= 500 || ($res['json']['code'] ?? '') === 'ALREADY_PROCESSED_PAYMENT';
}

/** 은행 코드 (토스페이먼츠 기관 코드) */
function toss_banks(): array
{
    return ['06' => 'KB국민은행', '88' => '신한은행', '20' => '우리은행', '81' => '하나은행', '11' => 'NH농협은행', '03' => 'IBK기업은행', '90' => '카카오뱅크', '92' => '토스뱅크', '89' => '케이뱅크',
        '32' => '부산은행', '39' => '경남은행', '31' => 'iM뱅크(대구)', '34' => '광주은행', '37' => '전북은행', '35' => '제주은행', '23' => 'SC제일은행', '27' => '씨티은행', '02' => '한국산업은행',
        '07' => 'Sh수협은행', '30' => '수협중앙회', '12' => '지역농축협', '45' => '새마을금고', '48' => '신협', '50' => '저축은행', '64' => '산림조합', '71' => '우체국', '54' => '홍콩상하이은행', '60' => 'BOA'];
}

function new_order_id(string $prefix = 'VO'): string
{
    return $prefix . date('ymdHis') . strtoupper(rand_code(6));
}
