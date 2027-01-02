<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require dirname(__DIR__) . '/inc/partner.php';
require_admin();
$appId = (int) input('app'); $id = (int) input('id');
$spaceLabel = ['owned' => '자가', 'lease' => '임차', 'sublease' => '전대'];

if (is_post()) {
    csrf_check();
    switch (input('act')) {
        case 'review':
            q('UPDATE partner_applications SET status = "reviewing", admin_memo = ? WHERE id = ? AND status IN ("new","reviewing")', [(string) input('admin_memo'), $appId]);
            flash('메모를 저장했어요.'); redirect('/admin/partners.php?app=' . $appId);
        case 'approve':
            try {
                [$pid, $link] = partner_approve($appId, ['fee_rate' => (float) input('fee_rate'), 'branch_name' => input('branch_name'), 'room_prefix' => input('room_prefix'), 'start_date' => input('start_date'), 'years' => (int) input('years')]);
                flash('승인했어요. 지사 계정과 지점(비공개)이 만들어졌고, 비밀번호 설정 링크를 카톡·메일로 보냈어요. 서명하면 지점이 자동 공개돼요.');
                redirect('/admin/partners.php?id=' . $pid);
            } catch (Throwable $e) { flash($e->getMessage(), 'err'); redirect('/admin/partners.php?app=' . $appId); }
        case 'reject':
            $a = row('SELECT * FROM partner_applications WHERE id = ? AND status IN ("new","reviewing")', [$appId]);
            if ($a) {
                update('partner_applications', ['status' => 'rejected', 'reject_reason' => (string) input('reject_reason'), 'reviewed_at' => date('Y-m-d H:i:s')], 'id = ?', [$appId]);
                alimtalk('partner_rejected', $a['phone'], ['대표자명' => $a['ceo_name'], '사유' => (string) input('reject_reason')], null, "[" . brand() . "] {$a['company_name']} 지사 신청 결과를 안내드려요. 이번에는 함께하기 어렵게 됐습니다. 사유: " . input('reject_reason'));
                flash('반려하고 신청자에게 안내를 보냈어요.');
            }
            redirect('/admin/partners.php');
        case 'save':
            $p = row('SELECT * FROM partners WHERE id = ?', [$id]);
            if ($p) {
                $st = in_array(input('status'), ['pending_sign', 'active', 'suspended', 'ended'], true) ? input('status') : $p['status'];
                if ($st === 'active' && !$p['signed_at']) $st = 'pending_sign';
                update('partners', ['fee_rate' => (float) input('fee_rate'), 'start_date' => input('start_date') ?: null, 'end_date' => input('end_date') ?: null, 'status' => $st, 'memo' => (string) input('memo'), 'phone' => (string) input('phone')], 'id = ?', [$id]);
                if ($st !== $p['status']) foreach (rows('SELECT id FROM branches WHERE partner_id = ?', [$id]) as $b) branch_sync_active((int) $b['id']);
                flash('저장했어요.' . ($st !== $p['status'] ? ' 지점 노출도 ' . ($st === 'active' ? '켰어요.' : '껐어요.') : '') . ((float) input('fee_rate') !== (float) $p['fee_rate'] ? ' 바뀐 수수료는 집계 중인 정산부터 적용돼요.' : ''));
            }
            redirect('/admin/partners.php?id=' . $id);
        case 'resend':
            $u = row('SELECT * FROM users WHERE partner_id = ? AND role = "partner"', [$id]);
            if ($u) {
                $t = bin2hex(random_bytes(24));
                q('DELETE FROM password_resets WHERE user_id = ?', [$u['id']]);
                insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $u['id'], 'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
                $link = url('/reset.php?t=' . $t);
                alimtalk('partner_approved', $u['phone'], ['대표자명' => $u['name'], '지사명' => '', '링크' => $link], (int) $u['id'], "[" . brand() . "] 지사 관리 화면 비밀번호 설정 링크예요. $link");
                send_mail($u['email'], '[' . brand() . '] 지사 비밀번호 설정 링크', '<p><a href="' . e($link) . '">' . e($link) . '</a></p>');
                flash('비밀번호 설정 링크를 다시 보냈어요.');
            }
            redirect('/admin/partners.php?id=' . $id);
    }
}

if ($appId) {
    $a = row('SELECT * FROM partner_applications WHERE id = ?', [$appId]);
    if (!$a) redirect('/admin/partners.php');
    ad_head('지사 신청 · ' . $a['company_name'], 'partners');
    $sugPrefix = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $a['company_name']) ?: ''), 0, 2)) ?: 'P';
    ?>
    <div class="mp-head"><h1><?= e($a['company_name']) ?> <?= badge($a['status']) ?></h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="/admin/partners.php">목록</a></div></div>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>신청 내용</h2>
        <dl class="pt-dl">
          <dt>신청일</dt><dd><?= date_kr($a['created_at'], 'Y.m.d H:i') ?></dd>
          <dt>대표자</dt><dd><?= e($a['ceo_name']) ?> · <?= e(phone_fmt($a['phone'])) ?> · <?= e($a['email']) ?></dd>
          <dt>사업자번호</dt><dd><?= e($a['biz_no'] ?: '-') ?></dd>
          <dt>공간</dt><dd><?= e($a['region']) ?> · <?= e($a['space_address'] . ' ' . $a['space_detail']) ?><br><small class="muted"><?= $spaceLabel[$a['space_type']] ?> · 수용 약 <?= (int) $a['room_count'] ?>개 업체 · 회의실 <?= $a['has_meeting_room'] ? '있음' : '없음' ?></small></dd>
          <dt>서류</dt><dd><?= $a['biz_file'] ? '<a class="link-u" target="_blank" href="' . e($a['biz_file']) . '">사업자등록증</a>' : '<span class="muted">사업자등록증 없음</span>' ?> · <?= $a['lease_file'] ? '<a class="link-u" target="_blank" href="' . e($a['lease_file']) . '">임대차계약서</a>' : '<span class="muted">임대차계약서 없음</span>' ?></dd>
          <dt>남긴 말</dt><dd><?= nl2br(e((string) $a['message'])) ?: '-' ?></dd>
        </dl>
        <?php if (in_array($a['status'], ['new', 'reviewing'], true)): ?>
        <form method="post" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="review"><input type="hidden" name="app" value="<?= $appId ?>"><div class="field"><label for="mm">검토 메모 (본사만 봄)</label><textarea id="mm" class="inp" name="admin_memo" rows="2"><?= e($a['admin_memo']) ?></textarea></div><button class="btn btn-sm btn-line">검토중으로 표시하고 메모 저장</button></form>
        <?php elseif ($a['status'] === 'rejected'): ?><p class="hint">반려 사유: <?= e($a['reject_reason']) ?></p>
        <?php else: ?><p><a class="btn btn-sm btn-navy" href="/admin/partners.php?id=<?= (int) $a['partner_id'] ?>">지사 보기</a></p><?php endif; ?>
      </section>
      <?php if (in_array($a['status'], ['new', 'reviewing'], true)): ?>
      <section class="panel" style="margin-top:0"><h2>승인하기</h2>
        <p class="hint">승인하면 지사 계정 · 지점(비공개)이 바로 만들어지고 비밀번호 설정 링크가 카톡·메일로 나가요. 지사가 계약서에 서명하면 지점이 자동으로 사이트에 공개됩니다.</p>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="approve"><input type="hidden" name="app" value="<?= $appId ?>">
          <div class="field"><label for="bn">지점 이름</label><input id="bn" class="inp" name="branch_name" value="<?= e($a['region'] . ' ' . preg_replace('/\s*(주식회사|\(주\))\s*/u', '', $a['company_name']) . '점') ?>" required></div>
          <div class="field"><label for="rp">호수 접두어 (영문)</label><input id="rp" class="inp" name="room_prefix" value="<?= e($sugPrefix) ?>" maxlength="4" pattern="[A-Za-z]{1,4}" required></div>
          <div class="field"><label for="fr">본사 수수료 (%)</label><input id="fr" class="inp" type="number" step="0.5" min="0" max="100" name="fee_rate" value="<?= e(setting('partner_default_fee', '30')) ?>" required></div>
          <div class="field"><label for="sd">계약 시작일</label><input id="sd" class="inp" type="date" name="start_date" value="<?= date('Y-m-d') ?>"></div>
          <div class="field"><label for="yr">계약 기간</label><?= ad_sel('years', ['1' => '1년', '2' => '2년', '3' => '3년'], '2', 'id="yr"') ?></div>
          <button class="btn btn-navy">승인하고 계정 만들기</button>
        </form>
        <form method="post" style="margin-top:20px;border-top:1px solid var(--line);padding-top:16px" data-confirm="반려하고 신청자에게 안내를 보낼까요?"><?= csrf_field() ?><input type="hidden" name="act" value="reject"><input type="hidden" name="app" value="<?= $appId ?>">
          <div class="field"><label for="rr">반려 사유 (신청자에게 전달)</label><input id="rr" class="inp" name="reject_reason" placeholder="예: 해당 지역에 이미 지점이 있어요" required></div>
          <button class="btn btn-sm btn-line">반려</button>
        </form>
      </section>
      <?php endif; ?>
    </div>
    <?php ad_foot(); exit;
}

if ($id) {
    $p = row('SELECT * FROM partners WHERE id = ?', [$id]);
    if (!$p) redirect('/admin/partners.php?tab=list');
    $u = row('SELECT * FROM users WHERE partner_id = ? AND role = "partner"', [$id]);
    $brs = rows('SELECT b.*, (SELECT COUNT(*) FROM contracts c WHERE c.branch_id = b.id AND c.status = "active") n FROM branches b WHERE b.partner_id = ?', [$id]);
    $sts = rows('SELECT * FROM partner_settlements WHERE partner_id = ? ORDER BY month DESC LIMIT 12', [$id]);
    ad_head('지사 · ' . $p['company_name'], 'partners');
    ?>
    <div class="mp-head"><h1><?= e($p['company_name']) ?> <span class="badge badge-<?= $p['status'] === 'active' ? 'green' : ($p['status'] === 'pending_sign' ? 'amber' : 'gray') ?>"><?= e(partner_status_label($p['status'])) ?></span></h1><div class="ad-actions"><a class="btn btn-sm btn-navy" href="/partner/?pid=<?= $id ?>">지사 화면으로 보기</a><a class="btn btn-sm btn-line" href="/admin/partners.php?tab=list">목록</a></div></div>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>지사 정보</h2>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label>대표 · 사업자</label><div><?= e($p['ceo_name']) ?> · <?= e($p['biz_no'] ?: '-') ?> · 코드 <?= e($p['code']) ?></div></div>
          <div class="field"><label>로그인 계정</label><div><?= $u ? e($u['email']) . ($u['password_hash'] ? '' : ' <span class="badge badge-amber">비밀번호 미설정</span>') . ($u['last_login_at'] ? ' · 최근 접속 ' . date_kr($u['last_login_at'], 'm.d H:i') : '') : '-' ?></div></div>
          <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" value="<?= e($p['phone']) ?>"></div>
          <div class="field"><label for="fr">본사 수수료 (%)</label><input id="fr" class="inp" type="number" step="0.5" min="0" max="100" name="fee_rate" value="<?= e($p['fee_rate']) ?>"></div>
          <div class="field"><label for="sd">계약 기간</label><div style="display:flex;flex-wrap:wrap;gap:8px"><input id="sd" class="inp" type="date" name="start_date" value="<?= e((string) $p['start_date']) ?>"><input class="inp" type="date" name="end_date" value="<?= e((string) $p['end_date']) ?>" aria-label="계약 종료일"></div></div>
          <div class="field"><label for="st">상태</label><?= ad_sel('status', ['pending_sign' => '계약서 서명 대기', 'active' => '운영중', 'suspended' => '일시 정지 (지점 숨김)', 'ended' => '계약 종료 (지점 숨김)'], $p['status'], 'id="st"') ?></div>
          <div class="field"><label>계약서 서명</label><div><?= $p['signed_at'] ? e($p['sign_name']) . ' · ' . date_kr($p['signed_at'], 'Y.m.d H:i') . ' · IP ' . e((string) $p['sign_ip']) : '<span class="muted">서명 전</span>' ?></div></div>
          <div class="field"><label>정산 계좌</label><div><?= $p['bank'] ? e($p['bank'] . ' ' . $p['account_masked'] . ' (' . $p['holder'] . ')') : '<span class="err">미등록</span>' ?></div></div>
          <div class="field"><label for="mo">메모</label><textarea id="mo" class="inp" name="memo" rows="2"><?= e($p['memo']) ?></textarea></div>
          <button class="btn btn-navy">저장</button>
        </form>
        <?php if ($u && !$p['signed_at']): ?><form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="act" value="resend"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-sm btn-line">비밀번호 설정 링크 다시 보내기</button></form><?php endif; ?>
      </section>
      <section class="panel" style="margin-top:0"><h2>지점</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($brs as $b): ?><tr><td><a class="link-u" href="/admin/crud.php?t=branches&id=<?= (int) $b['id'] ?>"><?= e($b['name']) ?></a><br><small class="muted"><?= e($b['address'] . ' ' . $b['address_detail']) ?></small></td><td><?= $b['active'] ? '<span class="badge badge-green">노출</span>' : '<span class="badge badge-gray">숨김</span>' ?></td><td style="text-align:right">계약중 <b><?= (int) $b['n'] ?></b></td></tr><?php endforeach; ?></tbody></table>
        <h2 style="margin-top:24px">정산</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php if (!$sts): ?><tr><td class="empty">정산 내역이 없어요.</td></tr><?php endif; ?><?php foreach ($sts as $s): ?><tr><td><a class="link-u" href="/admin/partner_settle.php?m=<?= e($s['month']) ?>"><?= e($s['month']) ?></a></td><td><?= (int) $s['pay_count'] ?>건</td><td style="text-align:right"><b><?= won($s['payout']) ?></b></td><td><?= badge($s['status']) ?></td></tr><?php endforeach; ?></tbody></table>
      </section>
    </div>
    <?php ad_foot(); exit;
}

$tab = input('tab') === 'list' ? 'list' : 'apps';
$newCnt = (int) val('SELECT COUNT(*) FROM partner_applications WHERE status IN ("new","reviewing")');
ad_head('지사 관리', 'partners');
?>
<div class="mp-head"><h1>지사 관리</h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="/partner.php" target="_blank" rel="noopener">지사 모집 페이지 ↗</a></div></div>
<div class="tabs" style="margin-top:8px"><a class="<?= $tab === 'apps' ? 'on' : '' ?>" href="?">가입 신청<?= $newCnt ? ' ' . $newCnt : '' ?></a><a class="<?= $tab === 'list' ? 'on' : '' ?>" href="?tab=list">지사 목록</a></div>
<?php if ($tab === 'apps'):
    $st = (string) input('st', 'open');
    $w = $st === 'open' ? 'status IN ("new","reviewing")' : (in_array($st, ['approved', 'rejected'], true) ? 'status = "' . $st . '"' : '1');
    $apps = rows("SELECT * FROM partner_applications WHERE $w ORDER BY id DESC LIMIT 100");
?>
<div class="filters" style="margin-top:12px"><?php foreach (['open' => '처리 전', 'approved' => '승인', 'rejected' => '반려', 'all' => '전체'] as $k => $v): ?><a class="btn btn-sm <?= $st === $k ? 'btn-navy' : 'btn-line' ?>" href="?st=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></div>
<div class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>신청일</th><th>상호</th><th>대표자</th><th>연락처</th><th>지역 · 주소</th><th>서류</th><th>상태</th></tr></thead><tbody>
<?php if (!$apps): ?><tr><td colspan="7" class="empty">신청이 없어요. 지사 모집 페이지에서 들어온 신청이 여기에 쌓여요.</td></tr><?php endif; ?>
<?php foreach ($apps as $a): ?><tr><td><?= date_kr($a['created_at'], 'y.m.d') ?></td><td><a class="link-u" href="?app=<?= (int) $a['id'] ?>"><b><?= e($a['company_name']) ?></b></a></td><td><?= e($a['ceo_name']) ?></td><td><?= e(phone_fmt($a['phone'])) ?></td><td><?= e($a['region']) ?> · <span class="muted"><?= e($a['space_address']) ?></span></td><td><?= ($a['biz_file'] ? '사업자' : '') . ($a['biz_file'] && $a['lease_file'] ? ' · ' : '') . ($a['lease_file'] ? '임대차' : '') ?: '<span class="muted">없음</span>' ?></td><td><?= badge($a['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php else:
    $list = rows('SELECT p.*, (SELECT COUNT(*) FROM branches b WHERE b.partner_id = p.id) nb, (SELECT COUNT(*) FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE b.partner_id = p.id AND c.status = "active") nc, (SELECT payout FROM partner_settlements s WHERE s.partner_id = p.id AND s.month = ?) cur FROM partners p ORDER BY p.status = "active" DESC, p.id DESC', [date('Y-m')]);
?>
<div class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>지사</th><th>대표</th><th>지점</th><th>계약중</th><th>수수료</th><th>계약 기간</th><th>이번 달 예상 정산</th><th>상태</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="8" class="empty">아직 지사가 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $p): ?><tr><td><a class="link-u" href="?id=<?= (int) $p['id'] ?>"><b><?= e($p['company_name']) ?></b></a></td><td><?= e($p['ceo_name']) ?></td><td><?= (int) $p['nb'] ?></td><td><?= (int) $p['nc'] ?></td><td><?= e(rtrim(rtrim($p['fee_rate'], '0'), '.')) ?>%</td><td><?= date_kr($p['start_date'], 'y.m.d') ?> ~ <?= date_kr($p['end_date'], 'y.m.d') ?></td><td><?= won($p['cur'] ?? 0) ?></td><td><span class="badge badge-<?= $p['status'] === 'active' ? 'green' : ($p['status'] === 'pending_sign' ? 'amber' : 'gray') ?>"><?= e(partner_status_label($p['status'])) ?></span></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php ad_foot(); ?>
