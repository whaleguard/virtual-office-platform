<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin(); $id = (int) $me['id'];
if (is_post()) {
    csrf_check();
    $ok = $me['password_hash'] && password_verify((string) input('current'), $me['password_hash']);
    if (login_blocked($me['email'])) flash('시도가 너무 많아요. 15분 뒤에 다시 해 주세요.', 'err');
    elseif (!$ok) { login_failed($me['email']); flash('지금 비밀번호가 맞지 않아요.', 'err'); }
    elseif (input('act') === 'password') {
        $new = (string) input('new');
        if (mb_strlen($new) < 10) flash('새 비밀번호는 10자 이상으로 정해 주세요.', 'err');
        elseif ($new !== (string) input('new2')) flash('새 비밀번호 두 칸이 서로 달라요.', 'err');
        elseif ($new === (string) input('current')) flash('지금 비밀번호와 다른 것으로 정해 주세요.', 'err');
        else { set_password($id, $new); flash('비밀번호를 바꿨어요. 다른 기기에서는 다시 로그인해야 해요.'); }
    } else {
        $email = strtolower((string) input('email')); $phone = preg_replace('/\D/', '', (string) input('phone'));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) flash('이메일 형식을 확인해 주세요.', 'err');
        elseif (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $id])) flash('이미 쓰고 있는 이메일이에요.', 'err');
        elseif (input('name') === '') flash('이름을 입력해 주세요.', 'err');
        else { update('users', ['email' => $email, 'name' => input('name'), 'phone' => phone_fmt($phone)], 'id = ?', [$id]); flash('내 정보를 저장했어요.' . ($email !== $me['email'] ? ' 다음부터 새 이메일로 로그인하세요.' : '')); }
    }
    redirect('/admin/account.php');
}
ad_head('내 계정', 'account');
?>
<h1>내 계정</h1>
<div class="cols" style="margin-top:20px">
  <section class="panel" style="margin-top:0"><h2>비밀번호 바꾸기</h2>
    <form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="act" value="password"><input type="hidden" name="u" value="<?= e($me['email']) ?>" autocomplete="username">
      <div class="field"><label for="c1">지금 비밀번호</label><input id="c1" class="inp" type="password" name="current" autocomplete="current-password" required></div>
      <div class="field"><label for="n1">새 비밀번호</label><input id="n1" class="inp" type="password" name="new" minlength="10" autocomplete="new-password" required><span class="hint">10자 이상</span></div>
      <div class="field"><label for="n2">새 비밀번호 한 번 더</label><input id="n2" class="inp" type="password" name="new2" minlength="10" autocomplete="new-password" required></div>
      <button class="btn btn-navy">비밀번호 바꾸기</button>
    </form>
  </section>
  <section class="panel" style="margin-top:0"><h2>내 정보</h2>
    <form method="post" style="margin-top:14px"><?= csrf_field() ?><input type="hidden" name="act" value="info">
      <div class="field"><label for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" value="<?= e($me['email']) ?>" required></div>
      <div class="row2"><div class="field"><label for="nm">이름</label><input id="nm" class="inp" name="name" value="<?= e($me['name']) ?>" required></div>
      <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e($me['phone']) ?>"></div></div>
      <div class="field"><label for="c2">확인용 지금 비밀번호</label><input id="c2" class="inp" type="password" name="current" autocomplete="current-password" required></div>
      <button class="btn btn-line">저장</button>
    </form>
  </section>
</div>
<?php ad_foot(); ?>
