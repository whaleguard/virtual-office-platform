<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin();
$id = (int) input('id');
if (is_post()) {
    csrf_check();
    $t = row('SELECT * FROM users WHERE id = ?', [$id]);
    if ($t) {
        $data = ['name' => input('name'), 'phone' => input('phone'), 'status' => in_array(input('status'), ['active', 'blocked'], true) ? input('status') : $t['status']];
        if ($me['role'] === 'admin' && in_array(input('role'), ['user', 'staff', 'admin'], true) && (int) $t['id'] !== (int) $me['id']) $data['role'] = input('role');
        update('users', $data, 'id = ?', [$id]);
        if (input('new_password') !== '' && $me['role'] === 'admin') update('users', ['password_hash' => password_hash((string) input('new_password'), PASSWORD_DEFAULT)], 'id = ?', [$id]);
        flash('저장했어요.');
    }
    redirect('/admin/members.php?id=' . $id);
}
if ($id) {
    $u = row('SELECT u.*, r.email ref_email FROM users u LEFT JOIN users r ON r.id = u.referred_by WHERE u.id = ?', [$id]);
    if (!$u) redirect('/admin/members.php');
    $cs = rows('SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? ORDER BY c.id DESC', [$id]);
    $paySum = (int) val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id = ? AND status = "done"', [$id]);
    $refN = (int) val('SELECT COUNT(*) FROM users WHERE referred_by = ?', [$id]);
    ad_head('회원 ' . $u['email'], 'members');
    ?>
    <div class="mp-head"><h1><?= e($u['name'] ?: '(이름 없음)') ?> <small class="muted" style="font-size:14px"><?= e($u['email']) ?></small></h1><a class="btn btn-sm btn-line" href="/admin/members.php">목록</a></div>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>회원 정보</h2>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label for="n">이름</label><input id="n" class="inp" name="name" value="<?= e($u['name']) ?>"></div>
          <div class="field"><label for="p">연락처</label><input id="p" class="inp" name="phone" value="<?= e($u['phone']) ?>"></div>
          <div class="field"><label for="s">상태</label><?= ad_sel('status', ['active' => '정상', 'blocked' => '차단'], $u['status'], 'id="s"') ?></div>
          <?php if ($me['role'] === 'admin'): ?><div class="field"><label for="r">권한</label><?= ad_sel('role', ['user' => '회원', 'staff' => '스태프', 'admin' => '관리자'], $u['role'], 'id="r"') ?></div>
          <div class="field"><label for="np">비밀번호 재설정</label><input id="np" class="inp" type="password" name="new_password" autocomplete="new-password"></div><?php endif; ?>
          <div class="full"><button class="btn btn-sm btn-navy">저장</button></div>
        </form>
        <dl class="detail" style="margin-top:16px"><dt>가입</dt><dd><?= e($u['created_at']) ?> <?= $u['provider'] ? '(' . e($u['provider']) . ')' : '' ?></dd><dt>최근 로그인</dt><dd><?= e($u['last_login_at'] ?: '-') ?></dd><dt>추천코드</dt><dd><?= e($u['ref_code']) ?> · 추천 가입 <?= $refN ?>명</dd><dt>추천인</dt><dd><?= e($u['ref_email'] ?: '-') ?></dd><dt>누적 결제</dt><dd><?= won($paySum) ?></dd><dt>마케팅 수신</dt><dd><?= $u['marketing_agree'] ? '동의' : '미동의' ?></dd></dl>
      </section>
      <section class="panel" style="margin-top:0"><h2>계약</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($cs as $c): ?><tr><td><a class="link-u" href="/admin/contracts.php?id=<?= (int) $c['id'] ?>"><?= e($c['doc_no']) ?></a></td><td><?= e($c['bname'] . ' ' . $c['room_no']) ?></td><td><?= badge($c['status']) ?></td></tr><?php endforeach; ?><?php if (!$cs): ?><tr><td class="empty">계약 없음</td></tr><?php endif; ?></tbody></table>
      </section>
    </div>
    <?php ad_foot(); exit;
}
$w = ['1=1']; $p = [];
if ($q = input('q')) { $w[] = '(email LIKE ? OR name LIKE ? OR phone LIKE ?)'; $p = ["%$q%", "%$q%", "%$q%"]; }
if ($r = input('role')) { $w[] = 'role = ?'; $p[] = $r; }
$page = max(1, (int) input('page', 1)); $per = 40;
$total = (int) val('SELECT COUNT(*) FROM users WHERE ' . implode(' AND ', $w), $p);
$list = rows('SELECT u.*, (SELECT COUNT(*) FROM contracts c WHERE c.user_id = u.id AND c.status = "active") ac FROM users u WHERE ' . implode(' AND ', $w) . " ORDER BY id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
ad_head('회원', 'members');
?>
<h1>회원 (<?= number_format($total) ?>)</h1>
<form class="filters" style="margin-top:16px"><input class="inp" name="q" value="<?= e(input('q')) ?>" placeholder="이메일·이름·연락처"><?= ad_sel('role', ['' => '전체', 'user' => '회원', 'staff' => '스태프', 'admin' => '관리자'], input('role')) ?><button class="btn btn-sm btn-navy">검색</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>이메일</th><th>이름</th><th>연락처</th><th>권한</th><th>상태</th><th>계약중</th><th>가입</th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr><td><a class="link-u" href="?id=<?= (int) $u['id'] ?>"><?= e($u['email']) ?></a></td><td><?= e($u['name']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['status']) ?></td><td><?= (int) $u['ac'] ?></td><td><?= date_kr($u['created_at'], 'y.m.d') ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= paginate($total, $per, $page, '/admin/members.php?' . http_build_query(array_filter(['q' => input('q'), 'role' => input('role')]))) ?></div>
<?php ad_foot(); ?>
