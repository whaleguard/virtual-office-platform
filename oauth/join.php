<?php
/** 간편 가입 마지막 단계: 약관 동의 + 연락처 */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
require __DIR__ . '/common.php';
$n = $_SESSION['oauth_new'] ?? null;
if (!$n || $n['at'] < time() - 1800) { unset($_SESSION['oauth_new']); redirect('/login.php'); }
$errors = [];
if (is_post()) {
    csrf_check();
    $email = $n['email'] ?: strtolower((string) input('email'));
    $phone = preg_replace('/\D/', '', (string) input('phone'));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = '이메일 형식을 확인해 주세요.';
    elseif (val('SELECT 1 FROM users WHERE email = ?', [$email])) $errors[] = '이미 가입된 이메일이에요. 이메일로 로그인해 주세요.';
    if (input('name') === '') $errors[] = '이름을 입력해 주세요.';
    if (!preg_match('/^01\d{8,9}$/', $phone)) $errors[] = '휴대폰 번호를 확인해 주세요.';
    if (!input('agree_terms') || !input('agree_privacy')) $errors[] = '필수 약관에 동의해 주세요.';
    if (!$errors) {
        $id = create_user(['email' => $email, 'name' => input('name'), 'phone' => phone_fmt($phone), 'marketing' => input('marketing'), 'provider' => $n['provider'], 'provider_id' => $n['provider_id']]);
        login_user($id);
        flash('가입을 환영해요!');
        oauth_go();
    }
}
$f = fn(string $k) => is_post() ? (string) input($k) : (string) ($n[$k] ?? '');
page_head('회원가입 마무리', '', ['head' => '<meta name="robots" content="noindex">']);
?>
<div class="auth">
  <h1>거의 다 됐어요</h1>
  <p class="muted" style="margin:-12px 0 20px;font-size:15px"><?= e(['kakao' => '카카오', 'naver' => '네이버', 'google' => '구글'][$n['provider']]) ?> 계정으로 가입합니다. 우편물 알림을 받을 연락처만 확인해 주세요.</p>
  <?php foreach ($errors as $er): ?><p class="err" role="alert"><?= e($er) ?></p><?php endforeach; ?>
  <form method="post"><?= csrf_field() ?>
    <div class="field"><label for="em">이메일</label><input id="em" class="inp" type="email" name="email" value="<?= e($f('email')) ?>" <?= $n['email'] ? 'readonly' : 'required' ?>></div>
    <div class="field"><label for="nm">이름</label><input id="nm" class="inp" name="name" value="<?= e($f('name')) ?>" required></div>
    <div class="field"><label for="ph">휴대폰</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e($f('phone')) ?>" placeholder="010-0000-0000" required></div>
    <label class="chk"><input type="checkbox" name="agree_terms" value="1"> <span>(필수) <a class="link-u" href="/terms.php" target="_blank">이용약관</a>에 동의합니다</span></label>
    <label class="chk"><input type="checkbox" name="agree_privacy" value="1"> <span>(필수) <a class="link-u" href="/privacy.php" target="_blank">개인정보 수집·이용</a>에 동의합니다</span></label>
    <label class="chk"><input type="checkbox" name="marketing" value="1"> <span>(선택) 이벤트·혜택 알림 수신에 동의합니다</span></label>
    <button class="btn btn-gold btn-block" style="margin-top:12px">가입하기</button>
  </form>
</div>
<?php page_foot(); ?>
