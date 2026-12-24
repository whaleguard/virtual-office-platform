<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$done = false;
if (is_post()) {
    csrf_check();
    $u = row('SELECT * FROM users WHERE email = ? AND status = "active"', [strtolower(input('email'))]);
    if ($u && $u['password_hash'] !== null) {
        $t = bin2hex(random_bytes(32));
        q('DELETE FROM password_resets WHERE user_id = ?', [$u['id']]);
        insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $u['id'], 'expires_at' => date('Y-m-d H:i:s', time() + 3600)]);
        $link = url('reset.php?t=' . $t);
        send_mail($u['email'], '[' . brand() . '] 비밀번호 재설정', '<p>아래 링크에서 1시간 안에 비밀번호를 재설정하세요.</p><p><a href="' . e($link) . '">' . e($link) . '</a></p>');
    }
    $done = true; // 가입 여부 노출 방지
}
page_head('비밀번호 찾기');
?>
<div class="auth">
  <h1>비밀번호 찾기</h1>
  <?php if ($done): ?><p>가입된 이메일이라면 재설정 링크를 보내 드려요. 메일함과 스팸함을 확인해 주세요.</p><p class="hint">5분이 지나도 오지 않으면 <a class="link-u" href="/inquiry.php?type=general&subject=<?= rawurlencode('비밀번호 재설정') ?>">문의를 남겨 주세요</a>. 담당자가 확인하고 도와드려요.</p><a class="btn btn-navy btn-block" href="/login.php">로그인으로</a>
  <?php else: ?>
  <form method="post"><?= csrf_field() ?><div class="field"><label for="em">가입한 이메일</label><input id="em" class="inp" type="email" name="email" required></div><button class="btn btn-navy btn-block">재설정 링크 받기</button></form>
  <p class="hint" style="margin-top:12px">카카오·네이버로 가입했다면 해당 버튼으로 로그인하세요.</p>
  <?php endif; ?>
</div>
<?php page_foot(); ?>
