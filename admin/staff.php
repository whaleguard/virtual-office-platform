<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_owner_admin();
if (is_post()) {
    csrf_check();
    $act = (string) input('act');
    if ($act === 'add') {
        $email = strtolower((string) input('email')); $phone = preg_replace('/\D/', '', (string) input('phone'));
        $role = input('role') === 'admin' ? 'admin' : 'staff';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || input('name') === '') flash('이름과 이메일을 확인해 주세요.', 'err');
        elseif (val('SELECT 1 FROM users WHERE email = ?', [$email])) flash('이미 가입된 이메일이에요. 관리자용으로 다른 이메일을 써 주세요.', 'err');
        else {
            unset($_COOKIE['vop_ref']);
            $pw = temp_password();
            $nid = create_user(['email' => $email, 'password' => $pw, 'name' => input('name'), 'phone' => phone_fmt($phone)]);
            update('users', ['role' => $role], 'id = ?', [$nid]);
            temp_password_notice($email, $pw); flash(role_label($role) . ' 계정을 만들었어요.');
        }
        redirect('/admin/staff.php');
    }
    $t = row('SELECT * FROM users WHERE id = ? AND role IN ("admin","staff")', [(int) input('id')]);
    if (!$t) flash('계정을 찾지 못했어요.', 'err');
    elseif ((int) $t['id'] === (int) $me['id']) flash('내 계정은 여기서 바꿀 수 없어요.', 'err');
    elseif ($act === 'role') { $r = $t['role'] === 'admin' ? 'staff' : 'admin'; update('users', ['role' => $r], 'id = ?', [$t['id']]); flash($t['name'] . ' 계정을 ' . role_label($r) . '(으)로 바꿨어요.'); }
    elseif ($act === 'block') { $s = $t['status'] === 'active' ? 'blocked' : 'active'; update('users', ['status' => $s], 'id = ?', [$t['id']]); flash($s === 'blocked' ? '사용을 멈췄어요. 바로 로그인이 풀려요.' : '다시 쓸 수 있게 했어요.'); }
    elseif ($act === 'temp_pw') { $pw = temp_password(); set_password((int) $t['id'], $pw); temp_password_notice($t['email'], $pw); }
    redirect('/admin/staff.php');
}
$list = rows('SELECT * FROM users WHERE role IN ("admin","staff") AND status <> "withdrawn" ORDER BY role = "admin" DESC, id');
$btn = function (array $a, string $act, string $label, string $confirm, string $cls = 'btn-line'): string {
    return '<form method="post" data-confirm="' . e($confirm) . '">' . csrf_field() . '<input type="hidden" name="act" value="' . $act . '"><input type="hidden" name="id" value="' . (int) $a['id'] . '"><button type="submit" class="btn btn-sm ' . $cls . '">' . e($label) . '</button></form>';
};
ad_head('관리자 계정', 'staff');
?>
<h1>관리자 계정</h1>
<?= temp_password_box() ?>
<section class="panel"><h2>계정 <?= count($list) ?>개</h2>
  <div class="tbl-wrap"><table class="tbl" style="margin-top:8px"><thead><tr><th>이름</th><th>이메일</th><th>연락처</th><th>권한</th><th>상태</th><th>최근 로그인</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $a): $self = (int) $a['id'] === (int) $me['id']; ?><tr><td><b><?= e($a['name']) ?></b></td><td><?= e($a['email']) ?></td><td><?= e($a['phone'] ?: '-') ?></td><td><?= e(role_label($a['role'])) ?></td><td><?= $a['status'] === 'active' ? '<span class="badge badge-green">사용중</span>' : '<span class="badge badge-red">멈춤</span>' ?></td><td><?= date_kr($a['last_login_at'], 'y.m.d H:i') ?></td>
    <td><div class="ad-actions" style="justify-content:flex-end"><?php if ($self): ?><a class="btn btn-sm btn-line" href="/admin/account.php">내 비밀번호 바꾸기</a><?php else: ?><?= $btn($a, 'role', $a['role'] === 'admin' ? '직원으로' : '관리자로', '한 번 더 누르세요') ?><?= $btn($a, 'temp_pw', '임시 비밀번호', '한 번 더 누르세요') ?><?= $btn($a, 'block', $a['status'] === 'active' ? '사용 멈춤' : '다시 사용', '한 번 더 누르세요', $a['status'] === 'active' ? 'btn-danger' : 'btn-line') ?><?php endif; ?></div></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel"><h2>계정 추가</h2>
  <p class="hint" style="margin:4px 0 14px">직원은 계약, 우편물, 문의 같은 일상 업무를 볼 수 있어요. 사이트 설정, 관리자 계정, 회원 비밀번호·탈퇴·명단 내려받기는 관리자만 할 수 있어요.</p>
  <form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="add">
    <div><label class="lbl" for="nm">이름</label><input id="nm" class="inp" name="name" required></div>
    <div><label class="lbl" for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" autocomplete="off" required></div>
    <div><label class="lbl" for="ph">연락처</label><input id="ph" class="inp" name="phone" inputmode="tel"></div>
    <div><label class="lbl" for="rl">권한</label><?= ad_sel('role', ['staff' => '직원', 'admin' => '관리자'], 'staff', 'id="rl"') ?></div>
    <button class="btn btn-sm btn-navy" style="min-height:40px">추가</button>
  </form>
</section>
<?php ad_foot(); ?>
