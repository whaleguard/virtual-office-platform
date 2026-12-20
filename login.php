<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$next = input('next', '/mypage/');
if (!preg_match('#^/[^/]#', $next)) $next = '/mypage/';
if (user()) redirect($next);
$err = '';
if (is_post()) {
    csrf_check();
    $key = 'login_fail_' . md5(client_ip());
    if (($_SESSION[$key] ?? 0) >= 8) { $err = '로그인 시도가 너무 많아요. 잠시 후 다시 시도해 주세요.'; }
    else {
        $u = row('SELECT * FROM users WHERE email = ? AND status = "active"', [strtolower(input('email'))]);
        if ($u && $u['password_hash'] && password_verify((string) input('password'), $u['password_hash'])) {
            unset($_SESSION[$key]);
            login_user((int) $u['id']);
            redirect($next === '/mypage/' ? (['partner' => '/partner/', 'landlord' => '/owner/'][$u['role']] ?? $next) : $next);
        }
        $_SESSION[$key] = ($_SESSION[$key] ?? 0) + 1;
        $err = '이메일 또는 비밀번호가 맞지 않아요.';
    }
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
  <div class="divider">간편 로그인</div>
  <div class="social">
    <a class="btn btn-kakao" href="/oauth/kakao.php?next=<?= e(urlencode($next)) ?>">카카오로 시작하기</a>
    <a class="btn btn-naver" href="/oauth/naver.php?next=<?= e(urlencode($next)) ?>">네이버로 시작하기</a>
  </div>
</div>
<?php page_foot(); ?>
