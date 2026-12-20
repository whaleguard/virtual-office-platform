<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$t = (string) input('t');
$r = $t ? row('SELECT * FROM password_resets WHERE token = ? AND expires_at > NOW()', [hash('sha256', $t)]) : null;
$err = '';
if ($r && is_post()) {
    csrf_check();
    if (mb_strlen((string) input('password')) < 8) $err = '비밀번호는 8자 이상이어야 해요.';
    elseif (input('password') !== input('password2')) $err = '비밀번호가 서로 달라요.';
    else {
        update('users', ['password_hash' => password_hash((string) input('password'), PASSWORD_DEFAULT)], 'id = ?', [$r['user_id']]);
        q('DELETE FROM password_resets WHERE user_id = ?', [$r['user_id']]);
        flash('비밀번호를 바꿨어요. 새 비밀번호로 로그인하세요.');
        $role = val('SELECT role FROM users WHERE id = ?', [$r['user_id']]);
        redirect(['partner' => '/partner/login.php', 'landlord' => '/owner/login.php'][$role] ?? '/login.php');
    }
}
page_head('비밀번호 재설정');
?>
<div class="auth">
  <h1>비밀번호 재설정</h1>
  <?php if (!$r): ?><p>링크가 만료되었거나 올바르지 않아요.</p><a class="btn btn-navy btn-block" href="/forgot.php">다시 요청하기</a>
  <?php else: ?>
  <?php if ($err): ?><p class="err"><?= e($err) ?></p><?php endif; ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
    <div class="field"><label for="p1">새 비밀번호</label><input id="p1" class="inp" type="password" name="password" minlength="8" required></div>
    <div class="field"><label for="p2">새 비밀번호 확인</label><input id="p2" class="inp" type="password" name="password2" required></div>
    <button class="btn btn-navy btn-block">변경하기</button></form>
  <?php endif; ?>
</div>
<?php page_foot(); ?>
