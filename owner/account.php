<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$l = require_landlord();
if (is_post()) {
    csrf_check();
    $acct = preg_replace('/\D/', '', (string) input('account'));
    if (input('bank') === '' || input('holder') === '' || strlen($acct) < 8) flash('은행·예금주·계좌번호를 확인해 주세요.', 'err');
    else { update('landlords', ['bank' => input('bank'), 'holder' => input('holder'), 'account_masked' => str_repeat('*', max(0, strlen($acct) - 4)) . substr($acct, -4), 'account_enc' => encrypt_str($acct)], 'id = ?', [$l['id']]); flash('정산 계좌를 저장했어요.'); }
    redirect('/owner/account.php');
}
lo_head('정산 계좌', 'account', $l);
?>
<div class="mp-head"><h1>정산 계좌</h1></div>
<section class="panel" style="margin-top:0">
  <div class="panel-head"><h2>정산금 받을 계좌</h2><?php if ($l['bank']): ?><span class="muted" style="font-size:14px"><?= e($l['bank']) ?> <?= e($l['account_masked']) ?> (<?= e($l['holder']) ?>)</span><?php else: ?><span class="badge badge-red">미등록</span><?php endif; ?></div>
  <form method="post" class="filters" style="margin:0"><?= csrf_field() ?>
    <div><label class="lbl" for="bk">은행</label><input id="bk" class="inp" name="bank" value="<?= e($l['bank']) ?>" required></div>
    <div><label class="lbl" for="hd">예금주</label><input id="hd" class="inp" name="holder" value="<?= e($l['holder'] ?: $l['name']) ?>" required></div>
    <div><label class="lbl" for="ac">계좌번호</label><input id="ac" class="inp" name="account" inputmode="numeric" placeholder="<?= $l['bank'] ? '바꿀 때만 입력' : '' ?>" required></div>
    <button class="btn btn-sm btn-navy"><?= $l['bank'] ? '변경' : '등록' ?></button>
  </form>
  <p class="hint" style="margin:8px 0 0">계좌번호는 암호화해서 저장해요. 연락처·정산 방식 변경은 본사에 말씀해 주세요.</p>
</section>
<?php lo_foot(); ?>
