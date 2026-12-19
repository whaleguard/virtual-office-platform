<?php
require dirname(__DIR__) . '/inc/boot.php';
$u = user();
if ($u && $u['role'] === 'partner') redirect('/partner/');
$err = '';
if (is_post()) {
    csrf_check();
    $key = 'pt_fail_' . md5(client_ip());
    if (($_SESSION[$key] ?? 0) >= 5) $err = '시도 횟수를 초과했어요. 잠시 후 다시 시도하세요.';
    else {
        $a = row('SELECT * FROM users WHERE email = ? AND role = "partner" AND status = "active"', [strtolower((string) input('email'))]);
        if ($a && $a['password_hash'] && password_verify((string) input('password'), $a['password_hash'])) { unset($_SESSION[$key]); login_user((int) $a['id']); redirect('/partner/'); }
        $_SESSION[$key] = ($_SESSION[$key] ?? 0) + 1; $err = '계정 정보가 맞지 않아요.';
    }
}
$f = flash();
?><!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>지사 로그인 · <?= e(brand()) ?></title>
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css"><link rel="stylesheet" href="/assets/css/app.css?v=9"></head>
<body style="background:var(--bg2)"><div class="auth"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>" height="30" style="display:block;margin:0 auto 20px"><h1>지사 로그인</h1>
<?php if ($f): ?><p class="hint" role="status"><?= e($f['msg']) ?></p><?php endif; ?><?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
<form method="post"><?= csrf_field() ?><div class="field"><label for="e">이메일</label><input id="e" class="inp" type="email" name="email" required></div><div class="field"><label for="p">비밀번호</label><input id="p" class="inp" type="password" name="password" required></div><button class="btn btn-navy btn-block">로그인</button></form>
<p class="hint" style="text-align:center;margin-top:16px"><a class="link-u" href="/forgot.php">비밀번호를 잊으셨나요?</a> · <a class="link-u" href="/partner.php">지사 신청</a></p></div></body></html>
