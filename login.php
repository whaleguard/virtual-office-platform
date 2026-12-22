<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$next = input('next', '/mypage/');
if (!preg_match('#^/[^/]#', $next)) $next = '/mypage/';
if ($me = user()) redirect($next === '/mypage/' ? home_for($me['role']) : $next);
$err = '';
if (is_post()) {
    csrf_check();
    $u = password_login((string) input('email'), (string) input('password'), null, $err);
    if ($u) redirect($next === '/mypage/' ? home_for($u['role']) : $next);
}
page_head('로그인');
?>
<div class="auth">
  <h1>로그인</h1>
  <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="next" value="<?= e($next) ?>">
    <div class="field"><label for="em">이메일</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email')) ?>" autocomplete="email" required></div>
    <div class="field"><label for="pw">비밀번호</label><input id="pw" class="inp" type="password" name="password" autocomplete="current-password" required></div>
    <button class="btn btn-navy btn-block">로그인</button>
  </form>
  <div style="display:flex;justify-content:space-between;margin-top:14px;font-size:14px"><a class="muted" href="/forgot.php">비밀번호 찾기</a><a class="link-u" href="/register.php?next=<?= e(urlencode($next)) ?>">회원가입</a></div>
  <?php if ($sb = social_buttons($next, '로 시작하기')): ?><div class="divider">간편 로그인</div>
  <div class="social"><?= $sb ?></div><?php endif; ?>
  <p class="auth-other">건물주이신가요? <a class="link-u" href="/owner/login.php">건물주 로그인</a></p>
</div>
<?php page_foot(); ?>
