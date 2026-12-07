<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
if (is_post()) {
    csrf_check();
    $acct = preg_replace('/\D/', '', (string) input('account'));
    if (input('bank') === '' || input('holder') === '' || strlen($acct) < 8) { flash('은행·예금주·계좌번호를 확인해 주세요.', 'err'); }
    else {
        q('REPLACE INTO payout_accounts (user_id, bank, holder, account_masked, account_enc) VALUES (?,?,?,?,?)', [$uid, input('bank'), input('holder'), str_repeat('*', max(0, strlen($acct) - 4)) . substr($acct, -4), encrypt_str($acct)]);
        flash('정산 계좌를 저장했어요.');
    }
    redirect('/mypage/settlements.php');
}
$y = (int) input('y', date('Y')); $m = (int) input('m', 0);
$where = 'r.referrer_id = ? AND YEAR(r.created_at) = ?'; $p = [$uid, $y];
if ($m) { $where .= ' AND MONTH(r.created_at) = ?'; $p[] = $m; }
$list = rows("SELECT r.*, pm.order_name, pm.paid_at FROM referral_rewards r JOIN payments pm ON pm.id = r.payment_id WHERE $where ORDER BY r.id DESC", $p);
$sched = (int) val('SELECT COALESCE(SUM(reward),0) FROM referral_rewards WHERE referrer_id = ? AND status = "scheduled"', [$uid]);
$carried = (int) val('SELECT COALESCE(SUM(reward),0) FROM referral_rewards WHERE referrer_id = ? AND status = "carried"', [$uid]);
$paid = (int) val('SELECT COALESCE(SUM(reward),0) FROM referral_rewards WHERE referrer_id = ? AND status = "paid"', [$uid]);
$acc = row('SELECT * FROM payout_accounts WHERE user_id = ?', [$uid]);
mp_head('정산 내역', 'settlements');
?>
<div class="mp-head"><h1>정산 내역</h1></div>
<p class="hint" style="margin-top:-12px">정산은 결제월의 익익월 5일에 지급돼요. (예: 6월 결제 → 8월 지급) 지급 기준액 <?= won((int) setting('payout_min', '10000')) ?> 미만은 다음 달로 이월됩니다.</p>
<div class="kpis"><div class="kpi"><div class="l">정산 예정액</div><div class="v"><?= won($sched) ?></div></div><div class="kpi"><div class="l">이월 정산금</div><div class="v"><?= won($carried) ?></div></div><div class="kpi"><div class="l">정산 완료액</div><div class="v"><?= won($paid) ?></div></div></div>
<section class="panel">
  <div class="panel-head"><h2>정산 계좌</h2><?php if ($acc): ?><span class="muted" style="font-size:14px"><?= e($acc['bank']) ?> <?= e($acc['account_masked']) ?> (<?= e($acc['holder']) ?>)</span><?php endif; ?></div>
  <form method="post" class="filters" style="margin:0"><?= csrf_field() ?>
    <div><label class="lbl" for="bk">은행</label><input id="bk" class="inp" name="bank" value="<?= e($acc['bank'] ?? '') ?>" required></div>
    <div><label class="lbl" for="hd">예금주</label><input id="hd" class="inp" name="holder" value="<?= e($acc['holder'] ?? $u['name']) ?>" required></div>
    <div><label class="lbl" for="ac">계좌번호</label><input id="ac" class="inp" name="account" inputmode="numeric" placeholder="<?= $acc ? '변경 시 입력' : '' ?>" required></div>
    <button class="btn btn-sm btn-navy"><?= $acc ? '변경' : '등록' ?></button>
  </form>
  <p class="hint" style="margin:8px 0 0">계좌번호는 암호화되어 저장됩니다. 사업소득(3.3%) 원천징수 후 지급될 수 있어요.</p>
</section>
<section class="panel">
  <form class="filters"><div><label class="lbl" for="yy">연도</label><select id="yy" class="inp" name="y"><?php for ($i = (int) date('Y'); $i >= (int) date('Y') - 3; $i--): ?><option <?= $i === $y ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?></select></div>
    <div><label class="lbl" for="mm">월</label><select id="mm" class="inp" name="m"><option value="0">전체</option><?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $i === $m ? 'selected' : '' ?>><?= $i ?>월</option><?php endfor; ?></select></div>
    <button class="btn btn-sm btn-navy">조회</button><a class="btn btn-sm btn-line" href="?">초기화</a></form>
  <div class="hint" style="margin-bottom:8px">총 <?= count($list) ?>건</div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>상태</th><th>사유</th><th>상품</th><th>결제일</th><th>지급월</th><th>결제금액</th><th>정산금액</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="7" class="empty">정산 내역이 없습니다.</td></tr><?php endif; ?>
  <?php foreach ($list as $r): ?><tr><td><?= badge($r['status']) ?></td><td class="muted"><?= e($r['reason'] ?: '추천 결제') ?></td><td><?= e($r['order_name']) ?></td><td><?= date_kr($r['paid_at']) ?></td><td><?= e($r['pay_month']) ?></td><td><?= won($r['pay_amount']) ?></td><td><b><?= won($r['reward']) ?></b></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php mp_foot(); ?>
