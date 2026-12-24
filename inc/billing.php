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

/** 요금 안내에 쓰는 최저가. 지금 계약을 받는 지점 기준, 없으면 보이는 지점 전체 기준 */
function min_prices(): array
{
    $sql = 'SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1';
    foreach ([$sql . ' AND accept_contracts = 1', $sql] as $s) {
        $m = row($s);
        if ($m && $m['py'] !== null) return array_map('intval', $m);
    }
    return ['py' => 240000, 'cy' => 396000, 'pm' => 40000, 'cm' => 55000];
}

/** 계약을 받지 않는 지점의 문의 주소 */
function branch_inquiry_url(array $b): string
{
    return '/inquiry.php?type=general&subject=' . rawurlencode($b['name'] . ' 입점 문의');
}

/**
 * $day 가 새 기간의 첫날일 때, $months 개월 뒤 기간의 첫날.
 * 31일에 시작한 계약은 2월에는 28일, 3월에는 다시 31일이 되도록 시작일($anchor)의 날짜를 따라감
 */
function next_period_start(string $day, int $months, string $anchor = ''): string
{
    $d = new DateTime($day);
    $want = $anchor !== '' ? (int) date('j', strtotime($anchor)) : 0;
    // 관리자가 종료일을 바꿔 시작일과 날짜가 어긋난 계약은 지금 날짜를 기준으로
    if ((int) $d->format('j') !== min($want, (int) $d->format('t'))) $want = (int) $d->format('j');
    $m = (new DateTime($d->format('Y-m-01')))->modify("+$months months");
    return $m->format('Y-m-') . str_pad((string) min($want, (int) $m->format('t')), 2, '0', STR_PAD_LEFT);
}

/** 본사에 알림 (관리자 › 설정의 본사 번호로) */
function notify_hq(string $template, array $vars, string $text): void
{
    if ($hq = setting('partner_notify_phone')) alimtalk($template, $hq, $vars, null, $text);
}

/** 이 결제를 진행하면 안 되는 이유. 문제없으면 빈 문자열 */
function payment_block_reason(array $p): string
{
    if ($p['status'] === 'refunded') return '이미 환불된 결제예요.';
    if (!$p['contract_id']) return '';
    $c = row('SELECT c.*, b.accept_contracts, b.active bactive FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$p['contract_id']]);
    if (!$c) return '계약을 찾을 수 없어요.';
    if ($c['status'] === 'active') return ''; // 연장 결제
    if ($c['status'] === 'paid') return '이미 결제가 끝난 계약이에요. 서명을 진행해 주세요.';
    if ($c['status'] !== 'pending') return '취소되었거나 끝난 계약이라 결제할 수 없어요. 새로 계약해 주세요.';
    if (!$c['accept_contracts'] || !$c['bactive']) return '이 지점은 지금 온라인 계약을 받지 않아요. 문의를 남겨 주시면 안내해 드릴게요.';
    return '';
}

/** 실패·취소된 주문 대신 다시 결제할 주문번호. 토스는 한 번 쓴 주문번호를 다시 받지 않음 */
function payment_retry_order(array $p): string
{
    if ($p['contract_id']) {
        $open = val('SELECT order_id FROM payments WHERE contract_id = ? AND id > ? AND status = "ready" ORDER BY id DESC LIMIT 1', [$p['contract_id'], $p['id']]);
        if ($open) return (string) $open;
    }
    $new = new_order_id($p['service_order_id'] ? 'SV' : (substr($p['order_id'], 0, 2) === 'RN' ? 'RN' : 'VO'));
    insert('payments', ['order_id' => $new, 'user_id' => $p['user_id'], 'contract_id' => $p['contract_id'], 'service_order_id' => $p['service_order_id'],
        'order_name' => $p['order_name'], 'amount' => $p['amount'], 'buyer_name' => $p['buyer_name']]);
    if ($p['service_order_id']) q('UPDATE service_orders SET payment_order_id = ? WHERE payment_order_id = ? AND status = "pending"', [$new, $p['order_id']]);
    return $new;
}

/** 결제가 끝난 뒤 보낼 화면 */
function payment_done_url(array $p): string
{
    if (!$p['contract_id']) return '/mypage/services.php';
    return val('SELECT status FROM contracts WHERE id = ?', [$p['contract_id']]) === 'paid' ? '/contract/sign.php?id=' . (int) $p['contract_id'] : '/mypage/contracts.php';
}

/**
 * 결제 완료 처리 — 결제 승인/입금 확인/정기결제 성공 시 공통 호출
 */
function on_payment_done(int $paymentId, array $tossJson = []): void
{
    $p = row('SELECT * FROM payments WHERE id = ?', [$paymentId]);
    if (!$p) return;

    // 성공 화면과 웹훅이 동시에 와도 한쪽만 통과하도록 상태를 조건으로 한 번에 바꿈
    $claimed = update('payments', [
        'status' => 'done',
        'method' => $tossJson['method'] ?? $p['method'],
        'payment_key' => $tossJson['paymentKey'] ?? $p['payment_key'],
        'receipt_url' => $tossJson['receipt']['url'] ?? $p['receipt_url'],
        'paid_at' => date('Y-m-d H:i:s'),
        'raw' => $tossJson ? json_encode($tossJson, JSON_UNESCAPED_UNICODE) : $p['raw'],
    ], 'id = ? AND status NOT IN ("done","refunded")', [$paymentId]);
    if (!$claimed) return;

    $u = row('SELECT * FROM users WHERE id = ?', [$p['user_id']]);

    if ($p['contract_id']) {
        $c = row('SELECT * FROM contracts WHERE id = ?', [$p['contract_id']]);
        if (update('contracts', ['status' => 'paid'], 'id = ? AND status = "pending"', [$c['id']])) {
            // 최초 결제: 호수 배정, 서명 대기 상태로
            if ($c['room_no'] === '') update('contracts', ['room_no' => assign_room((int) $c['branch_id'])], 'id = ?', [$c['id']]);
        } elseif ($c['status'] === 'active') {
            // 갱신 결제: 기간 연장
            db()->beginTransaction();
            $c = row('SELECT * FROM contracts WHERE id = ? FOR UPDATE', [$c['id']]);
            $next = next_period_start(date('Y-m-d', strtotime($c['end_date'] . ' +1 day')), $c['cycle'] === 'month' ? 1 : 12, (string) $c['start_date']);
            update('contracts', ['end_date' => date('Y-m-d', strtotime($next . ' -1 day')), 'next_billing_date' => $next, 'renew_fails' => 0, 'renew_failed_at' => null], 'id = ?', [$c['id']]);
            db()->commit();
        } else {
            // 취소·종료된 계약에 늦게 입금된 경우 등: 자동으로 되살리지 않고 본사가 확인
            notify_hq('payment_check', ['계약번호' => $c['doc_no'], '금액' => won($p['amount'])], "[결제 확인 필요] 계약 {$c['doc_no']}(" . status_label($c['status'])[0] . ') 에 ' . won($p['amount']) . ' 이 결제됐어요. 관리자 › 계약에서 확인해 주세요.');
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

/**
 * 토스 취소 결과를 결제에 반영. 일부만 환불되면 '완료' 상태로 두고 환불액만 기록
 * 반환: 이번에 새로 전액 환불이 됐는지
 */
function apply_refund(int $paymentId, array $j, string $raw): bool
{
    $p = row('SELECT * FROM payments WHERE id = ?', [$paymentId]);
    if (!$p) return false;
    if (!$p['paid_at']) { // 입금 전에 취소된 가상계좌
        update('payments', ['status' => 'cancelled', 'raw' => $raw], 'id = ? AND status <> "done"', [$paymentId]);
        return false;
    }
    $left = (int) ($j['balanceAmount'] ?? ((int) $p['amount'] - (int) $p['refunded_amount'])); // 토스에 남은 금액
    $full = ($j['status'] ?? '') === 'CANCELED' || $left === 0;
    $refunded = $full ? (int) $p['amount'] : min((int) $p['amount'], max((int) $p['refunded_amount'], (int) $p['amount'] - $left));
    $changed = update('payments', ['status' => $full ? 'refunded' : 'done', 'refunded_amount' => $refunded, 'raw' => $raw], 'id = ? AND status <> "refunded"', [$paymentId]);
    if ($full) {
        q('UPDATE referral_rewards SET status = "cancelled", reason = "환불" WHERE payment_id = ? AND status IN ("scheduled","carried")', [$paymentId]);
    } else {
        q('UPDATE referral_rewards SET reward = LEAST(reward, ?), reason = "일부 환불" WHERE payment_id = ? AND status IN ("scheduled","carried")', [(int) floor(((int) $p['amount'] - $refunded) * (int) setting('referral_rate', '10') / 100), $paymentId]);
    }
    return $full && $changed > 0;
}

/** 전자서명 완료 → 계약 개시 */
function activate_contract(int $contractId, string $signName, string $signImage): void
{
    require_once __DIR__ . '/contract_doc.php';
    $c = row('SELECT * FROM contracts WHERE id = ?', [$contractId]);
    $start = date('Y-m-d');
    $next = next_period_start($start, $c['cycle'] === 'month' ? 1 : 12);
    $end = date('Y-m-d', strtotime("$next -1 day"));
    // 서명한 계약서 본문을 그대로 보관. 나중에 지점 주소나 회사 정보가 바뀌어도 이 문서는 바뀌지 않음
    $doc = contract_body_html(['start_date' => $start, 'end_date' => $end] + $c, row('SELECT * FROM branches WHERE id = ?', [$c['branch_id']]));
    $hashSrc = implode('|', [$c['doc_no'], $c['user_id'], $c['branch_id'], $c['room_no'], $c['amount'], $signName, $start, $end, hash('sha256', $signImage), hash('sha256', $doc)]);
    $ok = update('contracts', [
        'status' => 'active', 'start_date' => $start, 'end_date' => $end,
        'next_billing_date' => $next,
        'signed_at' => date('Y-m-d H:i:s'), 'sign_name' => $signName, 'sign_image' => $signImage,
        'sign_ip' => client_ip(), 'sign_hash' => hash('sha256', $hashSrc), 'doc_html' => $doc,
    ], 'id = ? AND status = "paid"', [$contractId]);
    if (!$ok) return; // 서명 버튼을 두 번 누른 경우
    $u = row('SELECT * FROM users WHERE id = ?', [$c['user_id']]);
    $b = row('SELECT name FROM branches WHERE id = ?', [$c['branch_id']]);
    if ($u['phone']) {
        alimtalk('contract_done', $u['phone'], ['고객명' => $u['name'], '지점명' => $b['name'], '호수' => $c['room_no'], '계약기간' => "$start ~ $end"], (int) $u['id']);
    }
    // 건물주가 있는 지점이면 건물주에게 이 고객의 주소지 사용 승낙서 서명 링크 발송
    require_once __DIR__ . '/landlord.php';
    landlord_request_sign($contractId);
}

/** 결제 실패 뒤 다시 시도하는 기간(일). 이 기간이 지나도 결제가 안 되면 계약을 종료 */
function renew_grace_days(): int
{
    return (int) setting('renew_grace_days') ?: 7;
}

/** 월간 계약 1건의 갱신 결제. 반환: ok | fail | ended | wait(결제 여부를 아직 모름) */
function charge_renewal(int $contractId): string
{
    $c = row('SELECT c.*, u.email, u.name AS uname, u.phone AS uphone, b.name AS bname FROM contracts c JOIN users u ON u.id = c.user_id JOIN branches b ON b.id = c.branch_id
              WHERE c.id = ? AND c.status = "active" AND c.auto_renew = 1 AND c.billing_key IS NOT NULL AND c.next_billing_date <= CURDATE()', [$contractId]);
    if (!$c) return 'ok';

    // 지난번에 응답을 못 받은 결제가 있으면 새로 결제하기 전에 실제 결과부터 확인 (이중 결제 방지)
    $p = row('SELECT * FROM payments WHERE contract_id = ? AND status = "ready" AND order_id LIKE "AR%" ORDER BY id DESC LIMIT 1', [$c['id']]);
    if ($p) {
        $res = toss_payment_by_order($p['order_id']);
        if (($res['json']['status'] ?? '') !== 'DONE' && $res['status'] !== 404 && toss_uncertain($res)) return 'wait';
    } else {
        $orderId = new_order_id('AR');
        $name = $c['bname'] . ' 비상주사무실 ' . ($c['cycle'] === 'month' ? '월' : '연') . ' 갱신';
        $pid = insert('payments', ['order_id' => $orderId, 'user_id' => $c['user_id'], 'contract_id' => $c['id'], 'order_name' => $name, 'amount' => $c['amount'], 'buyer_name' => $c['uname']]);
        $p = row('SELECT * FROM payments WHERE id = ?', [$pid]);
        $res = toss_billing_charge($c['billing_key'], $c['customer_key'], (int) $c['amount'], $orderId, $name, $c['email'], $c['uname']);
        if (toss_uncertain($res)) {
            $chk = toss_payment_by_order($orderId);
            if (($chk['json']['status'] ?? '') === 'DONE' || $chk['status'] === 404) $res = $chk; else return 'wait';
        }
    }
    if ($res['status'] === 200 && ($res['json']['status'] ?? '') === 'DONE') {
        on_payment_done((int) $p['id'], $res['json']);
        return 'ok';
    }

    update('payments', ['status' => 'failed', 'raw' => $res['raw']], 'id = ? AND status = "ready"', [$p['id']]);
    $first = $c['renew_failed_at'] ?: date('Y-m-d');
    $fails = (int) $c['renew_fails'] + 1;
    $deadline = date('Y-m-d', strtotime($first . ' +' . renew_grace_days() . ' days'));
    $ended = date('Y-m-d') >= $deadline;
    update('contracts', ['renew_fails' => $fails, 'renew_failed_at' => $first] + ($ended ? ['status' => 'ended', 'auto_renew' => 0] : []), 'id = ?', [$c['id']]);
    // 고객에게는 처음 실패한 날, 하루 전, 종료된 날에만 알림
    $lastCall = date('Y-m-d', strtotime($deadline . ' -1 day')) === date('Y-m-d');
    if ($c['uphone'] && ($fails === 1 || $lastCall || $ended)) {
        $link = url('mypage/billing.php');
        if ($ended) alimtalk('renew_ended', $c['uphone'], ['고객명' => $c['uname'], '지점명' => $c['bname']], (int) $c['user_id'], '[' . brand() . "] {$c['uname']}님, 월 이용료가 결제되지 않아 {$c['bname']} 계약이 종료됐어요. 계속 이용하시려면 문의를 남겨 주세요. " . url('inquiry.php'));
        else alimtalk('renew_failed', $c['uphone'], ['고객명' => $c['uname'], '지점명' => $c['bname'], '금액' => won($c['amount']), '기한' => $deadline, '링크' => $link], (int) $c['user_id'], '[' . brand() . "] {$c['uname']}님, {$c['bname']} 월 이용료 " . won($c['amount']) . " 결제가 실패했어요. {$deadline} 전에 카드를 바꿔 주세요. 기한이 지나면 계약이 종료돼요. $link");
    }
    if ($fails === 1 || $ended) notify_hq($ended ? 'renew_ended_hq' : 'renew_failed_hq', ['계약번호' => $c['doc_no'], '고객명' => $c['uname'], '지점명' => $c['bname']],
        $ended ? "[계약 종료] {$c['doc_no']} {$c['uname']} · {$c['bname']} · 월 이용료 미납으로 종료됐어요." : "[결제 실패] {$c['doc_no']} {$c['uname']} · {$c['bname']} · 월 이용료 결제가 실패했어요. {$deadline} 까지 매일 다시 시도해요.");
    return $ended ? 'ended' : 'fail';
}

/** 정기결제(월간) 갱신 + 만료 처리 — cron 에서 호출 */
function run_renewals(): array
{
    $log = [];
    foreach (rows('SELECT id FROM contracts WHERE status = "active" AND auto_renew = 1 AND billing_key IS NOT NULL AND next_billing_date <= CURDATE()') as $c) {
        $log[] = charge_renewal((int) $c['id']) . " contract {$c['id']}";
    }
    // 연간·자동갱신 해제 계약 만료 처리
    $n = q('UPDATE contracts SET status = "ended" WHERE status = "active" AND end_date < CURDATE() AND (auto_renew = 0 OR billing_key IS NULL)')->rowCount();
    $log[] = "ended: $n";
    return $log;
}
