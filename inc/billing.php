<?php
/**
 * 결제·계약 비즈니스 로직
 */

function branch_price(array $branch, string $bizType, string $cycle): int
{
    $k = 'price_' . ($bizType === 'corp' ? 'corp' : 'personal') . '_' . ($cycle === 'month' ? 'month' : 'year');
    return (int) $branch[$k];
}

function assign_room(int $branchId): string
{
    db()->beginTransaction();
    $b = row('SELECT room_prefix, room_seq FROM branches WHERE id = ? FOR UPDATE', [$branchId]);
    $seq = (int) $b['room_seq'] + 1;
    update('branches', ['room_seq' => $seq], 'id = ?', [$branchId]);
    db()->commit();
    return ($b['room_prefix'] ?: 'R') . '-' . str_pad((string) $seq, 4, '0', STR_PAD_LEFT) . '호';
}

function new_doc_no(): string
{
    return 'C' . date('Ymd') . '-' . strtoupper(rand_code(5));
}

/**
 * 결제 완료 처리 — 결제 승인/입금 확인/정기결제 성공 시 공통 호출
 */
function on_payment_done(int $paymentId, array $tossJson = []): void
{
    $p = row('SELECT * FROM payments WHERE id = ?', [$paymentId]);
    if (!$p || $p['status'] === 'done') return;

    update('payments', [
        'status' => 'done',
        'method' => $tossJson['method'] ?? $p['method'],
        'payment_key' => $tossJson['paymentKey'] ?? $p['payment_key'],
        'receipt_url' => $tossJson['receipt']['url'] ?? $p['receipt_url'],
        'paid_at' => date('Y-m-d H:i:s'),
        'raw' => $tossJson ? json_encode($tossJson, JSON_UNESCAPED_UNICODE) : $p['raw'],
    ], 'id = ?', [$paymentId]);

    $u = row('SELECT * FROM users WHERE id = ?', [$p['user_id']]);

    if ($p['contract_id']) {
        $c = row('SELECT * FROM contracts WHERE id = ?', [$p['contract_id']]);
        if ($c['status'] === 'pending') {
            // 최초 결제: 호수 배정, 서명 대기 상태로
            update('contracts', ['status' => 'paid', 'room_no' => $c['room_no'] ?: assign_room((int) $c['branch_id'])], 'id = ?', [$c['id']]);
        } elseif ($c['status'] === 'active') {
            // 갱신 결제: 기간 연장
            $months = $c['cycle'] === 'month' ? 1 : 12;
            $newEnd = date('Y-m-d', strtotime($c['end_date'] . " +$months months"));
            update('contracts', ['end_date' => $newEnd, 'next_billing_date' => date('Y-m-d', strtotime($newEnd . ' +1 day'))], 'id = ?', [$c['id']]);
        }
    }
    if ($p['service_order_id']) {
        q('UPDATE service_orders SET status = "paid" WHERE status = "pending" AND (payment_order_id = ? OR id = ?)', [$p['order_id'], $p['service_order_id']]);
    }

    // 추천 수수료 적립 (추천 기간 내 결제)
    if ($u && $u['referred_by'] && $u['referred_at']) {
        $days = (int) setting('referral_window_days', '90');
        if (strtotime($u['referred_at']) >= time() - $days * 86400) {
            $rate = (int) setting('referral_rate', '10');
            $reward = (int) floor($p['amount'] * $rate / 100);
            if ($reward > 0) {
                q('INSERT IGNORE INTO referral_rewards (referrer_id, referee_id, payment_id, pay_amount, reward, pay_month) VALUES (?,?,?,?,?,?)', [
                    $u['referred_by'], $u['id'], $paymentId, $p['amount'], $reward,
                    date('Y-m', strtotime('first day of +2 month')),
                ]);
            }
        }
    }

    if ($u && $u['phone']) {
        alimtalk('payment_done', $u['phone'], ['고객명' => $u['name'], '상품명' => $p['order_name'], '금액' => number_format((int) $p['amount'])], (int) $u['id']);
    }
}

/** 전자서명 완료 → 계약 개시 */
function activate_contract(int $contractId, string $signName, string $signImage): void
{
    $c = row('SELECT * FROM contracts WHERE id = ?', [$contractId]);
    $start = date('Y-m-d');
    $months = $c['cycle'] === 'month' ? 1 : 12;
    $end = date('Y-m-d', strtotime("$start +$months months -1 day"));
    $hashSrc = implode('|', [$c['doc_no'], $c['user_id'], $c['branch_id'], $c['room_no'], $c['amount'], $signName, $start, $end, hash('sha256', $signImage)]);
    update('contracts', [
        'status' => 'active', 'start_date' => $start, 'end_date' => $end,
        'next_billing_date' => date('Y-m-d', strtotime("$end +1 day")),
        'signed_at' => date('Y-m-d H:i:s'), 'sign_name' => $signName, 'sign_image' => $signImage,
        'sign_ip' => client_ip(), 'sign_hash' => hash('sha256', $hashSrc),
    ], 'id = ?', [$contractId]);
    $u = row('SELECT * FROM users WHERE id = ?', [$c['user_id']]);
    $b = row('SELECT name FROM branches WHERE id = ?', [$c['branch_id']]);
    if ($u['phone']) {
        alimtalk('contract_done', $u['phone'], ['고객명' => $u['name'], '지점명' => $b['name'], '호수' => $c['room_no'], '계약기간' => "$start ~ $end"], (int) $u['id']);
    }
    // 건물주가 있는 지점이면 건물주에게 이 고객의 주소지 사용 승낙서 서명 링크 발송
    require_once __DIR__ . '/landlord.php';
    landlord_request_sign($contractId);
}

/** 정기결제(월간) 갱신 — cron 에서 호출 */
function run_renewals(): array
{
    $log = [];
    $due = rows('SELECT c.*, u.email, u.name AS uname, b.name AS bname FROM contracts c JOIN users u ON u.id = c.user_id JOIN branches b ON b.id = c.branch_id
                 WHERE c.status = "active" AND c.auto_renew = 1 AND c.billing_key IS NOT NULL AND c.next_billing_date <= CURDATE()');
    foreach ($due as $c) {
        $orderId = new_order_id('RN');
        $name = $c['bname'] . ' 비상주사무실 ' . ($c['cycle'] === 'month' ? '월' : '연') . ' 갱신';
        $pid = insert('payments', ['order_id' => $orderId, 'user_id' => $c['user_id'], 'contract_id' => $c['id'], 'order_name' => $name, 'amount' => $c['amount'], 'buyer_name' => $c['uname']]);
        $res = toss_billing_charge($c['billing_key'], $c['customer_key'], (int) $c['amount'], $orderId, $name, $c['email'], $c['uname']);
        if ($res['status'] === 200 && ($res['json']['status'] ?? '') === 'DONE') {
            on_payment_done($pid, $res['json']);
            $log[] = "OK contract {$c['id']}";
        } else {
            update('payments', ['status' => 'failed', 'raw' => $res['raw']], 'id = ?', [$pid]);
            $log[] = "FAIL contract {$c['id']}: " . ($res['json']['message'] ?? $res['status']);
        }
    }
    // 연간·자동갱신 해제 계약 만료 처리
    $n = q('UPDATE contracts SET status = "ended" WHERE status = "active" AND end_date < CURDATE() AND (auto_renew = 0 OR billing_key IS NULL)')->rowCount();
    $log[] = "ended: $n";
    return $log;
}
