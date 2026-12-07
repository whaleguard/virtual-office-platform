<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$next = input('next', '/mypage/');
if (!preg_match('#^/[^/]#', $next)) $next = '/mypage/';
if (user()) redirect($next);
$errors = [];
if (is_post()) {
    csrf_check();
    $email = strtolower(input('email'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = '이메일 형식을 확인해 주세요.';
    elseif (val('SELECT 1 FROM users WHERE email = ?', [$email])) $errors[] = '이미 가입된 이메일이에요.';
    if (mb_strlen((string) input('password')) < 8) $errors[] = '비밀번호는 8자 이상이어야 해요.';
    if (input('password') !== input('password2')) $errors[] = '비밀번호가 서로 달라요.';
    if (input('name') === '') $errors[] = '이름을 입력해 주세요.';
    if (!preg_match('/^01\d{8,9}$/', preg_replace('/\D/', '', input('phone')))) $errors[] = '휴대폰 번호를 확인해 주세요.';
    if (!input('agree_terms') || !input('agree_privacy')) $errors[] = '필수 약관에 동의해 주세요.';
    if (!$errors) {
        $id = create_user(['email' => $email, 'password' => input('password'), 'name' => input('name'), 'phone' => phone_fmt(input('phone')), 'marketing' => input('marketing')]);
        login_user($id);
        flash('가입을 환영해요!');
        redirect($next);
    }
}
page_head('회원가입');
?>
<div class="auth">
  <h1>회원가입</h1>
  <?php foreach ($errors as $er): ?><p class="err" role="alert"><?= e($er) ?></p><?php endforeach; ?>
  <div class="social" style="margin:0 0 4px">
    <a class="btn btn-kakao" href="/oauth/kakao.php?next=<?= e(urlencode($next)) ?>">카카오로 3초 가입</a>
    <a class="btn btn-naver" href="/oauth/naver.php?next=<?= e(urlencode($next)) ?>">네이버로 가입</a>
  </div>
  <div class="divider">또는 이메일로 가입</div>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="em">이메일</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email')) ?>" required></div>
    <div class="row2">
      <div class="field"><label for="pw">비밀번호</label><input id="pw" class="inp" type="password" name="password" minlength="8" autocomplete="new-password" required></div>
      <div class="field"><label for="pw2">비밀번호 확인</label><input id="pw2" class="inp" type="password" name="password2" autocomplete="new-password" required></div>
    </div>
    <div class="row2">
      <div class="field"><label for="nm">이름</label><input id="nm" class="inp" name="name" value="<?= e(input('name')) ?>" required></div>
      <div class="field"><label for="ph">휴대폰</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e(input('phone')) ?>" placeholder="010-0000-0000" required></div>
    </div>
    <label class="chk"><input type="checkbox" name="agree_terms" value="1"> (필수) <a class="link-u" href="/terms.php" target="_blank">이용약관</a>에 동의합니다</label>
    <label class="chk"><input type="checkbox" name="agree_privacy" value="1"> (필수) <a class="link-u" href="/privacy.php" target="_blank">개인정보 수집·이용</a>에 동의합니다</label>
    <label class="chk"><input type="checkbox" name="marketing" value="1"> (선택) 이벤트·혜택 알림 수신에 동의합니다</label>
    <?php if (!empty($_COOKIE['vop_ref'])): ?><p class="hint" style="margin:8px 0">추천 링크로 가입하면 첫 결제가 <?= e(setting('referral_discount', '10')) ?>% 할인돼요.</p><?php endif; ?>
    <button class="btn btn-gold btn-block" style="margin-top:12px">가입하기</button>
  </form>
</div>
<?php page_foot(); ?>
