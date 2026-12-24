<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
$id = (int) input('id');

if (is_post()) {
    csrf_check();
    $c = row('SELECT * FROM contracts WHERE id = ?', [$id]);
    if ($c) {
        switch (input('act')) {
            case 'save':
                update('contracts', [
                    'company_name' => input('company_name'), 'ceo_name' => input('ceo_name'), 'ceo_phone' => input('ceo_phone'), 'ceo_birth' => input('ceo_birth'), 'ceo_address' => input('ceo_address'),
                    'room_no' => input('room_no'), 'end_date' => input('end_date') ?: null, 'next_billing_date' => input('next_billing_date') ?: null,
                    'auto_renew' => input('auto_renew') ? 1 : 0, 'industries' => input('industries'),
                ], 'id = ?', [$id]);
                flash('저장했어요.'); break;
            case 'status':
                $st = input('status');
                if (in_array($st, ['pending', 'paid', 'active', 'ended', 'cancelled', 'refunded'], true)) {
                    $d = ['status' => $st];
                    if ($st === 'active' && !$c['start_date']) { // 온라인 서명 없이 시작하는 계약: 오늘부터로 기간을 채움
                        $next = next_period_start(date('Y-m-d'), $c['cycle'] === 'month' ? 1 : 12);
                        $d += ['start_date' => date('Y-m-d'), 'end_date' => date('Y-m-d', strtotime($next . ' -1 day')), 'next_billing_date' => $next];
                    }
                    if ($st === 'active' && $c['renew_fails']) $d += ['renew_fails' => 0, 'renew_failed_at' => null];
                    update('contracts', $d, 'id = ?', [$id]); flash('상태를 변경했어요.');
                }
                break;
            case 'refund':
                $p = row('SELECT * FROM payments WHERE id = ? AND contract_id = ? AND status = "done"', [(int) input('payment_id'), $id]);
                $amt = (int) input('amount');
                $left = $p ? (int) $p['amount'] - (int) $p['refunded_amount'] : 0;
                $acc = null;
                if ($p && $p['method'] === '가상계좌') { // 무통장입금은 돌려받을 계좌가 있어야 환불됨
                    $acc = ['bank' => (string) input('rf_bank'), 'accountNumber' => substr(preg_replace('/\D/', '', (string) input('rf_account')), 0, 20), 'holderName' => mb_substr((string) input('rf_holder'), 0, 60)];
                    if (!isset(toss_banks()[$acc['bank']]) || $acc['accountNumber'] === '' || $acc['holderName'] === '') { flash('무통장입금 결제는 환불받을 은행·계좌번호·예금주를 모두 적어 주세요.', 'err'); break; }
                }
                if ($p && $p['payment_key'] && $amt > 0 && $amt <= $left) {
                    $res = toss_cancel($p['payment_key'], (string) input('reason', '고객 요청 환불'), $amt === $left ? null : $amt, (int) $p['refunded_amount'], $acc);
                    if ($res['status'] === 200) {
                        apply_refund((int) $p['id'], ($res['json'] ?? []) + ['balanceAmount' => $left - $amt], $res['raw']);
                        if (input('end_contract')) update('contracts', ['status' => 'refunded', 'auto_renew' => 0], 'id = ?', [$id]);
                        flash(won($amt) . ' 환불 완료');
                    } else flash('환불 실패: ' . ($res['json']['message'] ?? $res['status']), 'err');
                } else flash('환불할 결제나 금액을 확인하세요.', 'err');
                break;
            case 'manual_paid': // 무통장 수기 확인 등
                $p = row('SELECT * FROM payments WHERE contract_id = ? AND status IN ("ready","waiting_deposit") ORDER BY id DESC LIMIT 1', [$id]);
                if ($p) { update('payments', ['method' => '수기확인'], 'id = ?', [$p['id']]); on_payment_done((int) $p['id']); flash('결제 완료로 처리했어요.'); }
                break;
        }
    }
    redirect('/admin/contracts.php?id=' . $id);
}

if ($id) {
    $c = row('SELECT c.*, b.name bname, u.email, u.name uname, u.phone uphone FROM contracts c JOIN branches b ON b.id = c.branch_id JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$id]);
    if (!$c) redirect('/admin/contracts.php');
    $pays = rows('SELECT * FROM payments WHERE contract_id = ? ORDER BY id DESC', [$id]);
    $mails = (int) val('SELECT COUNT(*) FROM mails WHERE contract_id = ?', [$id]);
    ad_head('계약 ' . $c['doc_no'], 'contracts');
    ?>
    <div class="mp-head"><h1>계약 <?= e($c['doc_no']) ?> <?= badge($c['status']) ?></h1><div class="ad-actions"><?php if (in_array($c['status'], ['active', 'ended'], true)): ?><a class="btn btn-sm btn-line" target="_blank" href="/contract/doc.php?id=<?= $id ?>">계약서</a><?php endif; ?><a class="btn btn-sm btn-line" href="/admin/mails.php?contract=<?= $id ?>">우편물 (<?= $mails ?>)</a><a class="btn btn-sm btn-line" href="/admin/contracts.php">목록</a></div></div>
    <?php $ls = row('SELECT s.*, l.name lname FROM landlord_tenant_signs s JOIN landlords l ON l.id = s.landlord_id WHERE s.contract_id = ?', [$id]); if ($ls): ?><p class="hint" style="margin:-8px 0 12px">건물주(<a class="link-u" href="/admin/landlords.php?id=<?= (int) $ls['landlord_id'] ?>"><?= e($ls['lname']) ?></a>) 주소지 사용 승낙: <?= $ls['status'] === 'signed' ? '<b>' . date_kr($ls['signed_at'], 'Y.m.d H:i') . ' 서명 완료</b>' : '<b>서명 대기</b> (' . date_kr($ls['created_at'], 'm.d') . ' 요청)' ?></p><?php endif; ?>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>계약 정보</h2>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label>회원</label><div><a class="link-u" href="/admin/members.php?id=<?= (int) $c['user_id'] ?>"><?= e($c['uname'] . ' · ' . $c['email']) ?></a></div></div>
          <div class="field"><label>지점 · 유형 · 주기</label><div><?= e($c['bname']) ?> · <?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?> · <?= $c['cycle'] === 'month' ? '월간' : '연간' ?> · <?= won($c['amount']) ?><?= $c['discount'] ? ' (할인 ' . won($c['discount']) . ')' : '' ?></div></div>
          <div class="field"><label for="a1">상호명</label><input id="a1" class="inp" name="company_name" value="<?= e($c['company_name']) ?>"></div>
          <div class="field"><label for="a2">대표자명</label><input id="a2" class="inp" name="ceo_name" value="<?= e($c['ceo_name']) ?>"></div>
          <div class="field"><label for="a3">대표자 연락처</label><input id="a3" class="inp" name="ceo_phone" value="<?= e($c['ceo_phone']) ?>"></div>
          <div class="field"><label for="a4">생년월일</label><input id="a4" class="inp" name="ceo_birth" value="<?= e($c['ceo_birth']) ?>"></div>
          <div class="field full"><label for="a5">대표자 주소</label><input id="a5" class="inp" name="ceo_address" value="<?= e($c['ceo_address']) ?>"></div>
          <div class="field full"><label for="a6">업종</label><input id="a6" class="inp" name="industries" value="<?= e($c['industries']) ?>"></div>
          <div class="field"><label for="a7">호수</label><input id="a7" class="inp" name="room_no" value="<?= e($c['room_no']) ?>"></div>
          <div class="field"><label>시작일</label><div><?= date_kr($c['start_date']) ?></div></div>
          <div class="field"><label for="a8">종료일</label><input id="a8" class="inp" type="date" name="end_date" value="<?= e((string) $c['end_date']) ?>"></div>
          <div class="field"><label for="a9">다음 결제일</label><input id="a9" class="inp" type="date" name="next_billing_date" value="<?= e((string) $c['next_billing_date']) ?>"></div>
          <label class="chk full"><input type="checkbox" name="auto_renew" value="1" <?= $c['auto_renew'] ? 'checked' : '' ?>> 자동 갱신 <?= $c['billing_key'] ? '(카드 등록됨)' : '' ?></label>
          <?php if ($c['renew_fails']): ?><p class="full err">월 이용료 결제 실패 <?= (int) $c['renew_fails'] ?>번 (처음 실패 <?= date_kr($c['renew_failed_at']) ?>)</p><?php endif; ?>
          <?php if ($c['cancel_reason']): ?><p class="full err">해지 요청 사유: <?= e($c['cancel_reason']) ?></p><?php endif; ?>
          <div class="full"><button class="btn btn-navy btn-sm">저장</button></div>
        </form>
      </section>
      <section class="panel" style="margin-top:0">
        <h2>상태 변경</h2>
        <form method="post" class="filters" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="status"><input type="hidden" name="id" value="<?= $id ?>"><?= ad_sel('status', ['pending' => '결제대기', 'paid' => '서명대기', 'active' => '계약중', 'ended' => '종료', 'cancelled' => '취소', 'refunded' => '환불'], $c['status']) ?><button class="btn btn-sm btn-line">변경</button></form>
        <?php if ($c['status'] === 'pending'): ?><form method="post" style="margin-top:8px"><?= csrf_field() ?><input type="hidden" name="act" value="manual_paid"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-sm btn-gold">입금 수기 확인 → 결제 완료 처리</button></form><?php endif; ?>
        <h2 style="margin-top:24px">결제 내역</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody>
        <?php foreach ($pays as $p): ?><tr><td><?= e($p['order_id']) ?><br><small class="muted"><?= date_kr($p['paid_at'] ?: $p['created_at'], 'Y.m.d H:i') ?> · <?= e($p['method'] ?: '-') ?></small></td><td><?= won($p['amount']) ?><?php if ($p['refunded_amount'] && $p['status'] === 'done'): ?><br><small class="err">환불 <?= won($p['refunded_amount']) ?></small><?php endif; ?></td><td><?= badge($p['status']) ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php $refundable = array_filter($pays, fn($p) => $p['status'] === 'done' && $p['payment_key']); if ($refundable): ?>
        <h2 style="margin-top:24px">환불</h2>
        <form method="post" style="margin-top:12px" data-confirm="환불을 실행할까요? 한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="act" value="refund"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label>결제 건</label><select class="inp" name="payment_id"><?php foreach ($refundable as $p): ?><option value="<?= (int) $p['id'] ?>"><?= e($p['order_id'] . ' · ' . ($p['method'] ?: '-') . ' · 환불 가능 ' . won($p['amount'] - $p['refunded_amount'])) ?></option><?php endforeach; ?></select></div>
          <div class="row2"><div class="field"><label for="ra">환불 금액</label><input id="ra" class="inp" type="number" name="amount" value="<?= (int) (reset($refundable)['amount'] - reset($refundable)['refunded_amount']) ?>"></div><div class="field"><label for="rr">사유</label><input id="rr" class="inp" name="reason" value="사업자등록 반려"></div></div>
          <?php if (in_array('가상계좌', array_column($refundable, 'method'), true)): ?>
          <div class="row2"><div class="field"><label for="rb">환불받을 은행 (무통장입금만)</label><?= ad_sel('rf_bank', ['' => '선택'] + toss_banks(), '', 'id="rb"') ?></div><div class="field"><label for="rn">계좌번호</label><input id="rn" class="inp" name="rf_account" inputmode="numeric" autocomplete="off"></div></div>
          <div class="field"><label for="rh">예금주</label><input id="rh" class="inp" name="rf_holder" autocomplete="off"></div>
          <?php endif; ?>
          <label class="chk"><input type="checkbox" name="end_contract" value="1" checked> 계약도 환불 상태로 종료 (일부만 환불하고 계속 이용하면 끄세요)</label>
          <button type="submit" class="btn btn-sm btn-danger">환불 실행 (토스페이먼츠 취소)</button>
        </form>
        <?php endif; ?>
      </section>
    </div>
    <?php ad_foot(); exit;
}

$where = ['1=1']; $p = [];
if ($st = input('st')) { $where[] = 'c.status = ?'; $p[] = $st; } else { $where[] = 'c.status <> "pending"'; }
if ($br = (int) input('br')) { $where[] = 'c.branch_id = ?'; $p[] = $br; }
if ($qq = input('q')) { $where[] = '(c.doc_no LIKE ? OR c.ceo_name LIKE ? OR c.company_name LIKE ? OR c.room_no LIKE ? OR u.email LIKE ? OR c.ceo_phone LIKE ?)'; for ($i = 0; $i < 6; $i++) $p[] = "%$qq%"; }
if (input('exp')) { $where[] = 'c.status = "active" AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)'; }
$page = max(1, (int) input('page', 1)); $per = 30;
$sqlW = implode(' AND ', $where);
$total = (int) val("SELECT COUNT(*) FROM contracts c JOIN users u ON u.id = c.user_id WHERE $sqlW", $p);
$list = rows("SELECT c.*, b.name bname, u.email FROM contracts c JOIN branches b ON b.id = c.branch_id JOIN users u ON u.id = c.user_id WHERE $sqlW ORDER BY c.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
if (input('csv')) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=contracts_' . date('Ymd') . '.csv');
    echo "\xEF\xBB\xBF계약번호,상태,지점,호수,유형,상호,대표자,연락처,이메일,주기,금액,시작,종료\n";
    foreach (rows("SELECT c.*, b.name bname, u.email FROM contracts c JOIN branches b ON b.id = c.branch_id JOIN users u ON u.id = c.user_id WHERE $sqlW ORDER BY c.id DESC", $p) as $c)
        echo implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string) $v) . '"', [$c['doc_no'], status_label($c['status'])[0], $c['bname'], $c['room_no'], $c['biz_type'], $c['company_name'], $c['ceo_name'], $c['ceo_phone'], $c['email'], $c['cycle'], $c['amount'], $c['start_date'], $c['end_date']])) . "\n";
    exit;
}
$branches = ['' => '전체 지점'] + array_column(rows('SELECT id, name FROM branches ORDER BY sort'), 'name', 'id');
ad_head('계약', 'contracts');
?>
<div class="mp-head"><h1>계약 (<?= number_format($total) ?>)</h1><a class="btn btn-sm btn-line" href="?<?= e(http_build_query(array_merge($_GET, ['csv' => 1]))) ?>">CSV 내려받기</a></div>
<form class="filters"><?= ad_sel('st', ['' => '전체 (결제대기 제외)', 'pending' => '결제대기', 'paid' => '서명대기', 'active' => '계약중', 'ended' => '종료', 'cancelled' => '취소', 'refunded' => '환불'], input('st')) ?><?= ad_sel('br', $branches, input('br')) ?><input class="inp" name="q" value="<?= e(input('q')) ?>" placeholder="계약번호·대표·상호·호수·이메일·연락처"><label class="chk" style="margin:0"><input type="checkbox" name="exp" value="1" <?= input('exp') ? 'checked' : '' ?>> 30일 내 만료</label><button class="btn btn-sm btn-navy">검색</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>계약번호</th><th>상태</th><th>지점·호수</th><th>상호/대표</th><th>이메일</th><th>주기</th><th>금액</th><th>기간</th><th>신청일</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="9" class="empty">계약이 없습니다.</td></tr><?php endif; ?>
<?php foreach ($list as $c): ?><tr><td><a class="link-u" href="?id=<?= (int) $c['id'] ?>"><?= e($c['doc_no']) ?></a></td><td><?= badge($c['status']) ?></td><td><?= e($c['bname']) ?><br><small class="muted"><?= e($c['room_no']) ?></small></td><td><?= e($c['company_name'] ?: '-') ?><br><small><?= e($c['ceo_name']) ?></small></td><td><?= e($c['email']) ?></td><td><?= $c['cycle'] === 'month' ? '월' : '연' ?></td><td><?= won($c['amount']) ?></td><td><?= date_kr($c['start_date'], 'y.m.d') ?>~<?= date_kr($c['end_date'], 'y.m.d') ?></td><td><?= date_kr($c['created_at'], 'y.m.d') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= paginate($total, $per, $page, '/admin/contracts.php?' . http_build_query(array_filter(['st' => input('st'), 'br' => input('br'), 'q' => input('q'), 'exp' => input('exp')]))) ?></div>
<?php ad_foot(); ?>
