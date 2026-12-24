<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin();
$isAdmin = $me['role'] === 'admin';
$id = (int) input('id');

/** 입력값 확인. 고칠 게 있으면 안내 문구 */
$check = function (string $email, string $name, string $phone, int $self = 0): string {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) return '이메일 형식을 확인해 주세요.';
    if (val('SELECT 1 FROM users WHERE email = ? AND id <> ?', [$email, $self])) return '이미 쓰고 있는 이메일이에요.';
    if ($name === '') return '이름을 입력해 주세요.';
    if ($phone !== '' && !preg_match('/^0\d{8,10}$/', $phone)) return '연락처를 확인해 주세요.';
    return '';
};

if (is_post()) {
    csrf_check();
    $act = (string) input('act');
    if ($act === 'create') {
        $email = strtolower((string) input('email')); $phone = preg_replace('/\D/', '', (string) input('phone'));
        if ($er = $check($email, (string) input('name'), $phone)) { flash($er, 'err'); redirect('/admin/members.php?new=1&' . http_build_query(['email' => $email, 'name' => input('name'), 'phone' => input('phone')])); }
        unset($_COOKIE['vop_ref']); // 관리자 브라우저에 남은 추천 링크가 붙지 않게
        $pw = temp_password();
        $id = create_user(['email' => $email, 'password' => $pw, 'name' => input('name'), 'phone' => phone_fmt($phone)]);
        temp_password_notice($email, $pw);
        flash('회원을 등록했어요.'); redirect('/admin/members.php?id=' . $id);
    }
    $t = row('SELECT * FROM users WHERE id = ?', [$id]);
    if (!$t) redirect('/admin/members.php');
    // 직원은 관리자·직원 계정을 건드릴 수 없음. 본인 계정은 '내 계정'에서
    $locked = $t['status'] === 'withdrawn' || (!$isAdmin && in_array($t['role'], ['admin', 'staff'], true));
    if ($act === 'memo') {
        update('users', ['admin_memo' => trim((string) input('admin_memo')) ?: null], 'id = ?', [$id]); flash('메모를 저장했어요.');
    } elseif ($locked) {
        flash('이 계정은 바꿀 수 없어요.', 'err');
    } elseif ($act === 'save') {
        $email = $isAdmin ? strtolower((string) input('email')) : $t['email']; $phone = preg_replace('/\D/', '', (string) input('phone'));
        if ($er = $check($email, (string) input('name'), $phone, $id)) flash($er, 'err');
        else { update('users', ['email' => $email, 'name' => input('name'), 'phone' => phone_fmt($phone), 'marketing_agree' => input('marketing') ? 1 : 0], 'id = ?', [$id]); flash('회원 정보를 저장했어요.'); }
    } elseif ($id === (int) $me['id']) {
        flash('내 계정은 여기서 차단하거나 비밀번호를 초기화할 수 없어요. 오른쪽 위 내 계정에서 바꿔 주세요.', 'err');
    } elseif ($act === 'block') {
        $to = $t['status'] === 'active' ? 'blocked' : 'active';
        update('users', ['status' => $to], 'id = ?', [$id]); flash($to === 'blocked' ? '차단했어요. 이제 로그인할 수 없어요.' : '차단을 풀었어요.');
    } elseif ($act === 'temp_pw' && $isAdmin) {
        $pw = temp_password(); set_password($id, $pw); temp_password_notice($t['email'], $pw);
    } elseif ($act === 'withdraw' && $isAdmin && $t['role'] === 'user') {
        if (withdraw_user($id)) flash('탈퇴 처리했어요. 계약과 결제 기록은 남아 있어요.');
        else flash('진행 중인 계약이 있어서 탈퇴 처리할 수 없어요. 계약을 먼저 종료해 주세요.', 'err');
    }
    redirect('/admin/members.php?id=' . $id);
}

if (input('new')) {
    ad_head('회원 직접 등록', 'members');
    ?>
    <div class="mp-head"><h1>회원 직접 등록</h1><a class="btn btn-sm btn-line" href="/admin/members.php">목록</a></div>
    <section class="panel" style="margin-top:0;max-width:640px">
      <p class="hint" style="margin:0 0 16px">전화나 방문으로 가입하는 손님을 대신 등록해요. 등록하면 임시 비밀번호가 한 번 보여요.</p>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="create">
        <div class="field"><label for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email')) ?>" autocomplete="off" required></div>
        <div class="row2"><div class="field"><label for="nm">이름</label><input id="nm" class="inp" name="name" value="<?= e(input('name')) ?>" required></div>
        <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e(input('phone')) ?>" placeholder="010-0000-0000"></div></div>
        <button class="btn btn-navy">등록</button>
      </form>
    </section>
    <?php ad_foot(); exit;
}

if ($id) {
    $u = row('SELECT u.*, r.email ref_email, r.id ref_id FROM users u LEFT JOIN users r ON r.id = u.referred_by WHERE u.id = ?', [$id]);
    if (!$u) redirect('/admin/members.php');
    $cs = rows('SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? ORDER BY c.id DESC', [$id]);
    $pays = rows('SELECT * FROM payments WHERE user_id = ? AND status <> "ready" ORDER BY id DESC LIMIT 10', [$id]);
    $ms = rows('SELECT * FROM mails WHERE user_id = ? ORDER BY id DESC LIMIT 5', [$id]);
    $qs = rows('SELECT * FROM inquiries WHERE user_id = ? OR (email <> "" AND email = ?) ORDER BY id DESC LIMIT 5', [$id, $u['email']]);
    $paySum = (int) val('SELECT COALESCE(SUM(amount - refunded_amount),0) FROM payments WHERE user_id = ? AND status = "done"', [$id]);
    $refN = (int) val('SELECT COUNT(*) FROM users WHERE referred_by = ?', [$id]);
    $gone = $u['status'] === 'withdrawn'; $self = $id === (int) $me['id'];
    $locked = $gone || (!$isAdmin && in_array($u['role'], ['admin', 'staff'], true));
    $dis = $locked ? 'disabled' : '';
    ad_head('회원 ' . ($u['name'] ?: $u['email']), 'members');
    ?>
    <div class="mp-head"><h1><?= e($u['name'] ?: '(이름 없음)') ?> <?= user_status_badge($u['status']) ?><?php if ($u['role'] !== 'user'): ?> <span class="badge badge-gray"><?= e(role_label($u['role'])) ?></span><?php endif; ?></h1><a class="btn btn-sm btn-line" href="/admin/members.php">목록</a></div>
    <?= temp_password_box() ?>
    <div class="cols">
      <div>
      <section class="panel" style="margin-top:0"><h2>회원 정보</h2>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="save">
          <div class="field full"><label for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" value="<?= e($u['email']) ?>" <?= $isAdmin ? $dis : 'disabled' ?>></div>
          <div class="field"><label for="n">이름</label><input id="n" class="inp" name="name" value="<?= e($u['name']) ?>" <?= $dis ?>></div>
          <div class="field"><label for="p">연락처</label><input id="p" class="inp" name="phone" inputmode="tel" value="<?= e(phone_fmt($u['phone'])) ?>" <?= $dis ?>></div>
          <label class="chk full" style="margin-top:0"><input type="checkbox" name="marketing" value="1" <?= $u['marketing_agree'] ? 'checked' : '' ?> <?= $dis ?>> 마케팅 수신 동의</label>
          <?php if (!$locked): ?><div class="full"><button class="btn btn-sm btn-navy">저장</button></div><?php endif; ?>
        </form>
        <dl class="detail" style="margin-top:20px"><dt>가입</dt><dd><?= date_kr($u['created_at'], 'Y.m.d H:i') ?> · <?= e(['kakao' => '카카오', 'naver' => '네이버', 'google' => '구글'][$u['provider']] ?? '이메일') ?></dd><dt>최근 로그인</dt><dd><?= date_kr($u['last_login_at'], 'Y.m.d H:i') ?></dd><dt>누적 결제</dt><dd><?= won($paySum) ?></dd><dt>추천인</dt><dd><?= $u['ref_id'] ? '<a class="link-u" href="?id=' . (int) $u['ref_id'] . '">' . e($u['ref_email']) . '</a>' : '-' ?></dd><dt>추천 코드</dt><dd><?= e($u['ref_code']) ?> · <?= $refN ?>명 가입</dd></dl>
      </section>
      <section class="panel"><h2>관리 메모</h2><p class="hint" style="margin:4px 0 10px">손님에게는 보이지 않아요.</p>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="memo"><textarea class="inp" name="admin_memo" aria-label="관리 메모" style="min-height:90px"><?= e((string) $u['admin_memo']) ?></textarea><button class="btn btn-sm btn-line" style="margin-top:10px">메모 저장</button></form>
      </section>
      <?php if (!$locked && !$self): ?>
      <section class="panel"><h2>계정 관리</h2>
        <?php if ($isAdmin): ?><form method="post" class="ad-act" data-confirm="지금 비밀번호를 못 쓰게 돼요. 한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="temp_pw"><div><b>임시 비밀번호 만들기</b><small>손님이 비밀번호를 잊었을 때 써요.</small></div><button type="submit" class="btn btn-sm btn-line">만들기</button></form><?php endif; ?>
        <form method="post" class="ad-act" data-confirm="한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="block"><div><b><?= $u['status'] === 'active' ? '로그인 차단' : '차단 풀기' ?></b><small><?= $u['status'] === 'active' ? '계약은 그대로 두고 로그인만 막아요.' : '다시 로그인할 수 있게 해요.' ?></small></div><button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-danger' : 'btn-line' ?>"><?= $u['status'] === 'active' ? '차단' : '차단 풀기' ?></button></form>
        <?php if ($isAdmin && $u['role'] === 'user'): ?><form method="post" class="ad-act" data-confirm="되돌릴 수 없어요. 한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="withdraw"><div><b>탈퇴 처리</b><small>이름·연락처·이메일을 지워요. 계약과 결제 기록은 남아요.</small></div><button type="submit" class="btn btn-sm btn-danger">탈퇴</button></form><?php endif; ?>
      </section>
      <?php elseif ($self): ?><p class="hint" style="margin-top:14px">내 비밀번호는 <a class="link-u" href="/admin/account.php">내 계정</a>에서 바꿔요.</p><?php endif; ?>
      </div>
      <div>
      <section class="panel" style="margin-top:0"><h2>계약</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($cs as $c): ?><tr><td><a class="link-u" href="/admin/contracts.php?id=<?= (int) $c['id'] ?>"><?= e($c['doc_no']) ?></a><br><small class="muted"><?= e($c['company_name'] ?: $c['ceo_name']) ?></small></td><td><?= e($c['bname'] . ' ' . $c['room_no']) ?><br><small class="muted"><?= date_kr($c['start_date'], 'y.m.d') ?>~<?= date_kr($c['end_date'], 'y.m.d') ?></small></td><td><?= badge($c['status']) ?></td></tr><?php endforeach; ?><?php if (!$cs): ?><tr><td class="empty">계약이 없어요.</td></tr><?php endif; ?></tbody></table>
      </section>
      <section class="panel"><h2>최근 결제</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($pays as $p): ?><tr><td><?= date_kr($p['paid_at'] ?: $p['created_at'], 'y.m.d') ?></td><td><?= e($p['order_name']) ?></td><td><?= won($p['amount']) ?></td><td><?= badge($p['status']) ?></td></tr><?php endforeach; ?><?php if (!$pays): ?><tr><td class="empty">결제가 없어요.</td></tr><?php endif; ?></tbody></table>
      </section>
      <section class="panel"><h2>최근 우편물</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($ms as $m): ?><tr><td><?= date_kr($m['created_at'], 'y.m.d') ?></td><td><?= e($m['sender'] ?: '발신인 없음') ?></td><td><?= $m['is_read'] ? '확인함' : '안 읽음' ?></td></tr><?php endforeach; ?><?php if (!$ms): ?><tr><td class="empty">우편물이 없어요.</td></tr><?php endif; ?></tbody></table>
      </section>
      <?php if ($qs): ?><section class="panel"><h2>문의</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($qs as $q): ?><tr><td><?= date_kr($q['created_at'], 'y.m.d') ?></td><td><?= e(mb_strimwidth((string) $q['body'], 0, 60, '…')) ?></td></tr><?php endforeach; ?></tbody></table>
      </section><?php endif; ?>
      </div>
    </div>
    <?php ad_foot(); exit;
}

$tab = in_array(input('tab'), ['active', 'none', 'blocked', 'withdrawn', 'landlord', 'partner'], true) ? input('tab') : '';
$has = 'EXISTS (SELECT 1 FROM contracts c WHERE c.user_id = u.id AND c.status = "active")';
$tabs = [
    '' => ['전체 손님', 'u.role = "user" AND u.status <> "withdrawn"'],
    'active' => ['계약중', "u.role = \"user\" AND u.status <> \"withdrawn\" AND $has"],
    'none' => ['계약 없음', "u.role = \"user\" AND u.status <> \"withdrawn\" AND NOT $has"],
    'blocked' => ['차단', 'u.status = "blocked"'],
    'withdrawn' => ['탈퇴', 'u.status = "withdrawn"'],
    'landlord' => ['건물주', 'u.role = "landlord" AND u.status <> "withdrawn"'],
    'partner' => ['지사', 'u.role = "partner" AND u.status <> "withdrawn"'],
];
$w = $tabs[$tab][1]; $p = [];
if (($q = (string) input('q')) !== '') {
    $or = ['u.email LIKE ?', 'u.name LIKE ?', 'EXISTS (SELECT 1 FROM contracts c WHERE c.user_id = u.id AND (c.company_name LIKE ? OR c.ceo_name LIKE ?))'];
    $p = ["%$q%", "%$q%", "%$q%", "%$q%"];
    if ($d = preg_replace('/\D/', '', $q)) { $or[] = 'REPLACE(u.phone, "-", "") LIKE ?'; $p[] = "%$d%"; }
    $w .= ' AND (' . implode(' OR ', $or) . ')';
}
$sel = 'SELECT u.*, (SELECT COUNT(*) FROM contracts c WHERE c.user_id = u.id AND c.status = "active") ac, (SELECT COALESCE(SUM(amount - refunded_amount),0) FROM payments y WHERE y.user_id = u.id AND y.status = "done") paid';
if (input('csv')) {
    if (!$isAdmin) { flash('회원 명단은 관리자만 내려받을 수 있어요.', 'err'); redirect('/admin/members.php'); }
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=members_' . date('Ymd') . '.csv');
    // 엑셀이 = + - @ 로 시작하는 값을 수식으로 실행하지 않게 앞에 ' 를 붙임
    $cell = fn($v) => '"' . str_replace('"', '""', preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'" . $v : (string) $v) . '"';
    echo "\xEF\xBB\xBF이름,이메일,연락처,상태,계약중,누적결제,마케팅동의,가입일,최근로그인\n";
    foreach (rows("$sel FROM users u WHERE $w ORDER BY u.id DESC", $p) as $u)
        echo implode(',', array_map($cell, [$u['name'], $u['email'], $u['phone'], ['active' => '정상', 'blocked' => '차단', 'withdrawn' => '탈퇴'][$u['status']], $u['ac'], $u['paid'], $u['marketing_agree'] ? '동의' : '', $u['created_at'], $u['last_login_at']])) . "\n";
    exit;
}
$page = max(1, (int) input('page', 1)); $per = 30;
$total = (int) val("SELECT COUNT(*) FROM users u WHERE $w", $p);
$list = rows("$sel FROM users u WHERE $w ORDER BY u.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $p);
$newM = (int) val('SELECT COUNT(*) FROM users WHERE role = "user" AND status <> "withdrawn" AND created_at >= ?', [date('Y-m-01')]);
$qs = array_filter(['tab' => $tab, 'q' => $q], fn($v) => $v !== '');
ad_head('회원', 'members');
?>
<div class="mp-head"><h1>회원 <small class="muted" style="font-size:15px;font-weight:500">이번 달 새로 가입 <?= number_format($newM) ?>명</small></h1><div class="ad-actions"><?php if ($isAdmin): ?><a class="btn btn-sm btn-line" href="?<?= e(http_build_query($qs + ['csv' => 1])) ?>">엑셀용 내려받기</a><?php endif; ?><a class="btn btn-sm btn-navy" href="?new=1">회원 직접 등록</a></div></div>
<nav class="ad-seg" aria-label="회원 구분"><?php foreach ($tabs as $k => [$l, $cond]): ?><a href="/admin/members.php<?= $k ? '?tab=' . $k : '' ?>" class="<?= $k === $tab ? 'on' : '' ?>"><?= $l ?> <span><?= number_format((int) val("SELECT COUNT(*) FROM users u WHERE $cond")) ?></span></a><?php endforeach; ?></nav>
<form class="filters"><?php if ($tab): ?><input type="hidden" name="tab" value="<?= e($tab) ?>"><?php endif; ?><input class="inp" name="q" value="<?= e($q) ?>" placeholder="이름, 상호, 연락처, 이메일" aria-label="회원 검색" style="width:280px"><button class="btn btn-sm btn-navy">검색</button><?php if ($q !== ''): ?><a class="btn btn-sm btn-line" href="/admin/members.php<?= $tab ? '?tab=' . e($tab) : '' ?>">지우기</a><?php endif; ?></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>이름</th><th>이메일</th><th>연락처</th><th>계약중</th><th>누적 결제</th><th>가입일</th><th>최근 로그인</th><th>상태</th></tr></thead><tbody>
<?php foreach ($list as $u): ?><tr><td><a class="link-u" href="?id=<?= (int) $u['id'] ?>"><?= e($u['name'] ?: '(이름 없음)') ?></a></td><td><?= $u['status'] === 'withdrawn' ? '-' : e($u['email']) ?></td><td><?= e(phone_fmt($u['phone']) ?: '-') ?></td><td><?= $u['ac'] ? '<b>' . (int) $u['ac'] . '건</b>' : '-' ?></td><td><?= $u['paid'] ? won($u['paid']) : '-' ?></td><td><?= date_kr($u['created_at'], 'y.m.d') ?></td><td><?= date_kr($u['last_login_at'], 'y.m.d H:i') ?></td><td><?= user_status_badge($u['status']) ?></td></tr><?php endforeach; ?>
<?php if (!$list): ?><tr><td colspan="8" class="empty"><?= $q !== '' ? '찾는 회원이 없어요.' : '아직 회원이 없어요.' ?></td></tr><?php endif; ?>
</tbody></table></div><?= paginate($total, $per, $page, '/admin/members.php' . ($qs ? '?' . http_build_query($qs) : '')) ?></div>
<?php ad_foot(); ?>
