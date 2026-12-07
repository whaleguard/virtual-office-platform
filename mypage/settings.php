<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$errors = [];
if (is_post()) {
    csrf_check();
    if (input('act') === 'password') {
        if ($u['password_hash'] && !password_verify((string) input('current'), $u['password_hash'])) $errors[] = '현재 비밀번호가 맞지 않아요.';
        elseif (mb_strlen((string) input('new')) < 8) $errors[] = '새 비밀번호는 8자 이상이어야 해요.';
        else { update('users', ['password_hash' => password_hash((string) input('new'), PASSWORD_DEFAULT)], 'id = ?', [$uid]); flash('비밀번호를 변경했어요.'); redirect('/mypage/settings.php'); }
    } elseif (input('act') === 'withdraw') {
        if (val('SELECT 1 FROM contracts WHERE user_id = ? AND status IN ("paid","active")', [$uid])) $errors[] = '진행 중인 계약이 있으면 탈퇴할 수 없어요. 먼저 해지해 주세요.';
        else {
            update('users', ['status' => 'withdrawn', 'email' => 'withdrawn_' . $uid . '_' . time() . '@deleted.local', 'name' => '', 'phone' => '', 'provider_id' => null, 'password_hash' => null], 'id = ?', [$uid]);
            logout_user(); session_start(); flash('탈퇴가 완료되었어요. 그동안 이용해 주셔서 감사합니다.'); redirect('/');
        }
    } else {
        $phone = preg_replace('/\D/', '', (string) input('phone'));
        if (input('name') === '') $errors[] = '이름을 입력해 주세요.';
        if ($phone !== '' && !preg_match('/^01\d{8,9}$/', $phone)) $errors[] = '휴대폰 번호를 확인해 주세요.';
        if (!$errors) { update('users', ['name' => input('name'), 'phone' => phone_fmt($phone), 'marketing_agree' => input('marketing') ? 1 : 0], 'id = ?', [$uid]); flash('저장했어요.'); redirect('/mypage/settings.php'); }
    }
}
mp_head('설정', 'settings');
?>
<div class="mp-head"><h1>설정</h1><a class="btn btn-line" href="/logout.php">로그아웃</a></div>
<?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
<section class="panel" style="margin-top:0;max-width:640px">
  <h2>계정 정보</h2>
  <form method="post" style="margin-top:16px"><?= csrf_field() ?>
    <div class="field"><label for="em">이메일</label><input id="em" class="inp" value="<?= e($u['email']) ?>" disabled><span class="hint">이메일은 변경할 수 없습니다.<?= $u['provider'] ? ' (' . e($u['provider']) . ' 간편로그인 연결됨)' : '' ?></span></div>
    <div class="field"><label for="nm">이름</label><input id="nm" class="inp" name="name" value="<?= e($u['name']) ?>" required></div>
    <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e($u['phone']) ?>"><span class="hint">우편물 도착 알림톡이 이 번호로 발송됩니다.</span></div>
    <label class="chk"><input type="checkbox" name="marketing" value="1" <?= $u['marketing_agree'] ? 'checked' : '' ?>> 마케팅 수신 동의 — 이벤트, 프로모션 등 마케팅 정보를 받습니다.</label>
    <button class="btn btn-navy">저장</button>
  </form>
</section>
<section class="panel" style="max-width:640px">
  <h2><?= $u['password_hash'] ? '비밀번호 변경' : '비밀번호 설정' ?></h2>
  <form method="post" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="act" value="password">
    <?php if ($u['password_hash']): ?><div class="field"><label for="cu">현재 비밀번호</label><input id="cu" class="inp" type="password" name="current" autocomplete="current-password" required></div><?php endif; ?>
    <div class="field"><label for="nw">새 비밀번호</label><input id="nw" class="inp" type="password" name="new" minlength="8" autocomplete="new-password" required></div>
    <button class="btn btn-line">변경</button>
  </form>
</section>
<section class="panel" style="max-width:640px">
  <h2>회원 탈퇴</h2><p class="hint">진행 중인 계약이 없을 때 탈퇴할 수 있어요. 결제·계약 기록은 관계 법령에 따라 보관됩니다.</p>
  <form method="post" data-confirm="정말 탈퇴할까요? 한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="act" value="withdraw"><button type="submit" class="btn btn-sm btn-danger">탈퇴하기</button></form>
</section>
<?php mp_foot(); ?>
