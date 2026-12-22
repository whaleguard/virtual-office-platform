<?php
require dirname(__DIR__) . '/inc/boot.php';
$u = user();
if ($u && $u['role'] === 'landlord') redirect('/owner/');
$err = '';
if (is_post()) {
    csrf_check();
    if (password_login((string) input('email'), (string) input('password'), ['landlord'], $err)) redirect('/owner/');
}
$f = flash();
?><!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>건물주 로그인 · <?= e(brand()) ?></title>
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css"><link rel="stylesheet" href="/assets/css/app.css?v=11"></head>
<body style="background:var(--bg2)"><div class="auth"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>" height="30" style="display:block;margin:0 auto 20px"><h1>건물주 로그인</h1>
<?php if ($f): ?><p class="hint" role="status"><?= e($f['msg']) ?></p><?php endif; ?><?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="field"><label for="e">이메일</label><input id="e" class="inp" type="email" name="email" required></div><div class="field"><label for="p">비밀번호</label><input id="p" class="inp" type="password" name="password" required></div><button class="btn btn-navy btn-block">로그인</button></form>
<p class="hint" style="text-align:center;margin-top:16px"><a class="link-u" href="/forgot.php">비밀번호를 잊으셨나요?</a> · <a class="link-u" href="/owner/join.php">건물주 가입</a> · <a class="link-u" href="/login.php">손님 로그인</a></p></div></body></html>
