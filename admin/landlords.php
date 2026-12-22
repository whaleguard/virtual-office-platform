<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require dirname(__DIR__) . '/inc/landlord.php';
require_admin();
$id = (int) input('id');
$pendingSpaces = (int) val('SELECT COUNT(*) FROM branches WHERE landlord_id IS NOT NULL AND review_status = "pending"');
$tab = in_array(input('tab'), ['new', 'settle', 'spaces', 'list'], true) ? input('tab') : ($pendingSpaces ? 'spaces' : 'list');
$month = preg_match('/^\d{4}-\d{2}$/', (string) input('m')) ? input('m') : date('Y-m', strtotime(date('Y-m-01') . ' -1 month'));
$allBranches = rows('SELECT b.id, b.name, b.landlord_id, l.name lname FROM branches b LEFT JOIN landlords l ON l.id = b.landlord_id ORDER BY b.region, b.sort, b.id');

if (is_post()) {
    csrf_check();
    $ids = array_map('intval', (array) ($_POST['branches'] ?? []));
    $share = ['share_type' => in_array(input('share_type'), ['none', 'percent', 'fixed'], true) ? input('share_type') : 'percent', 'share_value' => max(0, (int) input('share_value'))];
    switch (input('act')) {
        case 'create':
            try {
                if (!filter_var(input('email'), FILTER_VALIDATE_EMAIL) || trim((string) input('name')) === '') throw new RuntimeException('이름과 이메일을 확인해 주세요.');
                [$lid] = landlord_create(['name' => trim((string) input('name')), 'company_name' => (string) input('company_name'), 'biz_no' => (string) input('biz_no'), 'phone' => (string) input('phone'), 'email' => (string) input('email')] + $share, $ids);
                flash('등록했어요. 건물주에게 비밀번호 설정 링크를 카톡·메일로 보냈어요. 서명 전인 지사 지점은 사이트에서 잠시 숨겨져요.');
                redirect('/admin/landlords.php?id=' . $lid);
            } catch (Throwable $e) { flash($e->getMessage(), 'err'); redirect('/admin/landlords.php?tab=new'); }
        case 'save':
            $l = row('SELECT * FROM landlords WHERE id = ?', [$id]);
            if ($l) {
                update('landlords', $share + ['phone' => (string) input('phone'), 'company_name' => (string) input('company_name'), 'biz_no' => (string) input('biz_no'), 'status' => in_array(input('status'), ['pending', 'active', 'ended'], true) ? input('status') : 'active', 'memo' => (string) input('memo')], 'id = ?', [$id]);
                $before = array_map('intval', array_column(rows('SELECT id FROM branches WHERE landlord_id = ?', [$id]), 'id'));
                foreach (array_diff($before, $ids) as $b) { update('branches', ['landlord_id' => null], 'id = ?', [$b]); branch_sync_active($b); }
                foreach (array_diff($ids, $before) as $b) { update('branches', ['landlord_id' => $id], 'id = ?', [$b]); branch_sync_active($b); }
                foreach ((array) ($_POST['capacity'] ?? []) as $b => $cap) if (in_array((int) $b, $ids, true)) update('branches', ['capacity' => (int) $cap ?: null], 'id = ?', [(int) $b]);
                flash('저장했어요. 바뀐 정산 방식은 집계 중인 정산부터 적용돼요.');
            }
            redirect('/admin/landlords.php?id=' . $id);
        case 'resend':
            $u = row('SELECT * FROM users WHERE landlord_id = ? AND role = "landlord"', [$id]);
            if ($u) {
                $t = bin2hex(random_bytes(24));
                q('DELETE FROM password_resets WHERE user_id = ?', [$u['id']]);
                insert('password_resets', ['token' => hash('sha256', $t), 'user_id' => $u['id'], 'expires_at' => date('Y-m-d H:i:s', time() + 7 * 86400)]);
                $link = url('/reset.php?t=' . $t);
                alimtalk('landlord_invite', $u['phone'], ['건물주명' => $u['name'], '링크' => $link], (int) $u['id'], "[" . brand() . "] 건물주 화면 비밀번호 설정 링크예요. $link");
                send_mail($u['email'], '[' . brand() . '] 건물주 화면 비밀번호 설정', '<p><a href="' . e($link) . '">' . e($link) . '</a></p>');
                flash('비밀번호 설정 링크를 다시 보냈어요.');
            }
            redirect('/admin/landlords.php?id=' . $id);
        case 'approve':
            try {
                landlord_space_approve((int) input('bid'), ['name' => input('name'), 'room_prefix' => input('room_prefix'), 'price_personal_year' => input('price_personal_year'), 'price_corp_year' => input('price_corp_year'), 'price_personal_month' => input('price_personal_month'), 'price_corp_month' => input('price_corp_month')] + $share);
                flash('승인했어요. 지점이 사이트에 공개됐고 건물주에게 알렸어요.');
            } catch (Throwable $e) { flash($e->getMessage(), 'err'); }
            redirect('/admin/landlords.php?tab=spaces');
        case 'reject':
            landlord_space_reject((int) input('bid'), trim((string) input('reason')) ?: '공간 조건이 맞지 않아요');
            flash('반려하고 건물주에게 안내했어요.'); redirect('/admin/landlords.php?tab=spaces');
        case 'sign_resend':
            $sg = row('SELECT * FROM landlord_tenant_signs WHERE id = ? AND status = "pending"', [(int) input('sid')]);
            if ($sg) { landlord_request_sign((int) $sg['contract_id'], true); flash('건물주에게 서명 링크를 다시 보냈어요.'); }
            redirect('/admin/landlords.php?id=' . $id);
        case 'build': flash(landlord_settle_build($month) . '명 정산을 다시 계산했어요.'); redirect('/admin/landlords.php?tab=settle&m=' . $month);
        case 'confirm': flash(landlord_settle_confirm((int) input('sid')) ? '확정하고 건물주에게 알렸어요.' : '집계중인 정산만 확정할 수 있어요.'); redirect('/admin/landlords.php?tab=settle&m=' . $month);
        case 'transfer':
            $s = row('SELECT s.*, l.name, l.phone FROM landlord_settlements s JOIN landlords l ON l.id = s.landlord_id WHERE s.id = ? AND s.status = "confirmed"', [(int) input('sid')]);
            if ($s) {
                update('landlord_settlements', ['status' => 'transferred', 'transferred_at' => date('Y-m-d H:i:s')], 'id = ?', [$s['id']]);
                alimtalk('landlord_paid', $s['phone'], ['건물주명' => $s['name'], '정산월' => $s['month'], '정산금' => won($s['share'])], null, "[" . brand() . "] {$s['name']}님, {$s['month']} 정산금 " . won($s['share']) . " 이체를 마쳤어요.");
                flash('지급 완료로 처리하고 건물주에게 알렸어요.');
            }
            redirect('/admin/landlords.php?tab=settle&m=' . $month);
    }
}

function lo_branch_picker(array $all, int $lid): string
{
    $h = '<div class="lo-pick">';
    foreach ($all as $b) {
        $mine = (int) $b['landlord_id'] === $lid && $lid; $other = $b['landlord_id'] && !$mine;
        $h .= '<label class="chk" style="margin:4px 0"><input type="checkbox" name="branches[]" value="' . (int) $b['id'] . '"' . ($mine ? ' checked' : '') . '> ' . e($b['name']) . ($other ? ' <small class="muted">(현재 ' . e($b['lname']) . ')</small>' : '') . '</label>';
    }
    return $h . '</div>';
}
function lo_share_fields(array $l): string
{
    return '<div class="field"><label for="stp">정산 방식</label>' . ad_sel('share_type', ['percent' => '결제액의 %', 'fixed' => '지점당 월 고정액(원)', 'none' => '정산 없음'], $l['share_type'] ?? 'percent', 'id="stp"') . '</div>'
        . '<div class="field"><label for="sv">값 (% 또는 원)</label><input id="sv" class="inp" type="number" min="0" name="share_value" value="' . (int) ($l['share_value'] ?? 10) . '"></div>';
}

if ($id) {
    $l = row('SELECT * FROM landlords WHERE id = ?', [$id]);
    if (!$l) redirect('/admin/landlords.php');
    $u = row('SELECT * FROM users WHERE landlord_id = ? AND role = "landlord"', [$id]);
    $brs = landlord_branches($id);
    $statBy = array_column(landlord_branch_stats($id, date('Y-m')), null, 'id');
    $signs = rows('SELECT s.*, c.room_no, c.company_name, c.ceo_name FROM landlord_tenant_signs s JOIN contracts c ON c.id = s.contract_id WHERE s.landlord_id = ? ORDER BY s.status = "pending" DESC, s.id DESC LIMIT 30', [$id]);
    $refName = $l['referrer_partner_id'] ? val('SELECT company_name FROM partners WHERE id = ?', [$l['referrer_partner_id']]) : '';
    $sts = rows('SELECT * FROM landlord_settlements WHERE landlord_id = ? ORDER BY month DESC LIMIT 12', [$id]);
    ad_head('건물주 · ' . $l['name'], 'landlords');
    ?>
    <div class="mp-head"><h1><?= e($l['name']) ?> <small class="muted" style="font-size:16px"><?= e($l['company_name']) ?></small></h1><div class="ad-actions"><a class="btn btn-sm btn-navy" href="/owner/?lid=<?= $id ?>">건물주 화면으로 보기</a><a class="btn btn-sm btn-line" href="/admin/landlords.php">목록</a></div></div>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>건물주 정보</h2>
        <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="save"><input type="hidden" name="id" value="<?= $id ?>">
          <div class="field"><label>로그인 계정</label><div><?= $u ? e($u['email']) . ($u['password_hash'] ? '' : ' <span class="badge badge-amber">비밀번호 미설정</span>') . ($u['last_login_at'] ? ' · 최근 접속 ' . date_kr($u['last_login_at'], 'm.d H:i') : '') : '-' ?></div></div>
          <?php if ($refName): ?><div class="field"><label>소개한 지사</label><div><?= e($refName) ?></div></div><?php endif; ?>
          <div class="field"><label>제휴 파트너 약관</label><div><?= $l['terms_agreed_at'] ? '동의 ' . date_kr($l['terms_agreed_at'], 'Y.m.d H:i') . ($l['terms_version'] === partner_terms_version() ? '' : ' <span class="badge badge-amber">이전 약관</span>') : '<span class="err">아직 동의 전</span>' ?></div></div>
          <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" value="<?= e($l['phone']) ?>"></div>
          <div class="field"><label for="cn">법인·상호 (선택)</label><input id="cn" class="inp" name="company_name" value="<?= e($l['company_name']) ?>"></div>
          <div class="field"><label for="bz">사업자번호 (선택)</label><input id="bz" class="inp" name="biz_no" value="<?= e($l['biz_no']) ?>"></div>
          <?= lo_share_fields($l) ?>
          <div class="field"><label>연결 지점</label><?= lo_branch_picker($allBranches, $id) ?></div>
          <?php if ($brs): ?><div class="field"><label>지점별 수용 업체 수</label><div><?php foreach ($brs as $b): ?><div style="display:flex;gap:8px;align-items:center;margin-bottom:6px"><span style="min-width:140px"><?= e($b['name']) ?></span><input class="inp" type="number" min="0" name="capacity[<?= (int) $b['id'] ?>]" value="<?= e((string) $b['capacity']) ?>" style="width:100px" aria-label="<?= e($b['name']) ?> 수용 업체 수"></div><?php endforeach; ?><p class="hint" style="margin:0">비우면 입점률을 표시하지 않아요.</p></div></div><?php endif; ?>
          <div class="field"><label for="ls">상태</label><?= ad_sel('status', ['pending' => '공간 검토 중', 'active' => '이용중', 'ended' => '종료 (정산 중단)'], $l['status'], 'id="ls"') ?></div>
          <div class="field"><label>정산 계좌</label><div><?= $l['bank'] ? e($l['bank'] . ' ' . $l['account_masked'] . ' (' . $l['holder'] . ')') : '<span class="err">미등록</span>' ?></div></div>
          <div class="field"><label for="mo">메모</label><textarea id="mo" class="inp" name="memo" rows="2"><?= e($l['memo']) ?></textarea></div>
          <button class="btn btn-navy">저장</button>
        </form>
        <?php if ($u): ?><form method="post" style="margin-top:10px"><?= csrf_field() ?><input type="hidden" name="act" value="resend"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn-sm btn-line">비밀번호 설정 링크 다시 보내기</button></form><?php endif; ?>
      </section>
      <section class="panel" style="margin-top:0"><h2>지점 · 승낙서 · 이번 달</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php foreach ($brs as $i => $b): ?><tr><td><b><?= e($b['name']) ?></b><br><small class="muted"><?= e($b['address']) ?> · <?= $b['active'] ? '사이트 노출' : '숨김' ?></small></td><td><?= ['approved' => '<span class="badge badge-green">승인</span>', 'pending' => '<a class="badge badge-amber" href="?tab=spaces">승인 대기</a>', 'rejected' => '<span class="badge badge-red">반려</span>'][$b['review_status']] ?></td><td style="text-align:right">입점 <b><?= (int) ($statBy[$b['id']]['tenants'] ?? 0) ?></b> · <?= won($statBy[$b['id']]['gross'] ?? 0) ?></td></tr><?php endforeach; ?></tbody></table>
        <h2 style="margin-top:24px">고객 계약 서명 <?= $signs && array_filter($signs, fn($x) => $x['status'] === 'pending') ? '<span class="badge badge-amber">대기 ' . count(array_filter($signs, fn($x) => $x['status'] === 'pending')) . '</span>' : '' ?></h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php if (!$signs): ?><tr><td class="empty">아직 서명 요청이 없어요.</td></tr><?php endif; ?><?php foreach ($signs as $sg): ?><tr><td><?= e($sg['room_no']) ?> <?= e($sg['company_name'] ?: $sg['ceo_name']) ?></td><td><?= $sg['status'] === 'signed' ? '<span class="badge badge-green">' . date_kr($sg['signed_at'], 'y.m.d') . ' 서명</span>' : '<span class="badge badge-amber">대기 · ' . date_kr($sg['created_at'], 'm.d') . ' 요청</span>' ?></td><td style="text-align:right"><?php if ($sg['status'] === 'pending'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="sign_resend"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="sid" value="<?= (int) $sg['id'] ?>"><button class="btn btn-sm btn-line">링크 다시 보내기</button></form><?php endif; ?></td></tr><?php endforeach; ?></tbody></table>
        <h2 style="margin-top:24px">정산</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php if (!$sts): ?><tr><td class="empty">정산 내역이 없어요.</td></tr><?php endif; ?><?php foreach ($sts as $s): ?><tr><td><a class="link-u" href="?tab=settle&m=<?= e($s['month']) ?>"><?= e($s['month']) ?></a></td><td><?= won($s['gross']) ?></td><td style="text-align:right"><b><?= won($s['share']) ?></b></td><td><?= badge($s['status']) ?></td></tr><?php endforeach; ?></tbody></table>
      </section>
    </div>
    <?php ad_foot(); exit;
}

ad_head('건물주', 'landlords');
?>
<div class="mp-head"><h1>건물주</h1><div class="ad-actions"><a class="btn btn-sm btn-navy" href="?tab=new">건물주 등록</a></div></div>
<div class="tabs" style="margin-top:8px"><a class="<?= $tab === 'spaces' ? 'on' : '' ?>" href="?tab=spaces">공간 승인<?= $pendingSpaces ? ' ' . $pendingSpaces : '' ?></a><a class="<?= $tab === 'list' ? 'on' : '' ?>" href="?tab=list">건물주 목록</a><a class="<?= $tab === 'settle' ? 'on' : '' ?>" href="?tab=settle">건물주 정산</a><a class="<?= $tab === 'new' ? 'on' : '' ?>" href="?tab=new">본사가 직접 등록</a></div>
<?php if ($tab === 'spaces'):
    $sp = rows('SELECT b.*, l.name lname, l.phone lphone, l.email lemail, l.company_name lcompany, l.share_type, l.share_value, l.status lstatus, l.terms_agreed_at lterms, p.company_name refname FROM branches b JOIN landlords l ON l.id = b.landlord_id LEFT JOIN partners p ON p.id = l.referrer_partner_id WHERE b.review_status = "pending" ORDER BY b.id');
    $codes = ['서울' => 'SE', '경기' => 'GG', '부산' => 'BU', '대전' => 'DJ', '인천' => 'IC', '대구' => 'DG', '충북' => 'CB', '세종' => 'SJ', '전북' => 'JB', '경남' => 'GN', '충남' => 'CN', '광주' => 'GJ', '경북' => 'GB', '강원' => 'GW', '울산' => 'US', '제주' => 'JJ'];
?>
<p class="hint" style="margin-top:12px">건물주가 <a class="link-u" href="/owner/join.php" target="_blank" rel="noopener">공간 등록 페이지</a>에서 직접 가입하며 올린 공간이에요. 승인하면 바로 사이트 '지점 찾기'에 공개되고 계약을 받을 수 있어요.</p>
<?php if (!$sp): ?><div class="panel empty">승인할 공간이 없어요.</div><?php endif; ?>
<?php foreach ($sp as $b): $sug = ($codes[$b['region']] ?? 'P') . chr(65 + $b['id'] % 26); ?>
<section class="panel"><div class="cols">
  <div><h2><?= e($b['name']) ?></h2>
    <dl class="pt-dl">
      <dt>건물주</dt><dd><a class="link-u" href="?id=<?= (int) $b['landlord_id'] ?>"><?= e($b['lname']) ?></a><?= $b['lcompany'] ? ' · ' . e($b['lcompany']) : '' ?><br><small class="muted"><?= e(phone_fmt($b['lphone'])) ?> · <?= e($b['lemail']) ?></small></dd>
      <dt>주소</dt><dd><?= e($b['region']) ?> · <?= e($b['address'] . ' ' . $b['address_detail']) ?></dd>
      <dt>규모</dt><dd>수용 약 <?= (int) $b['capacity'] ?>곳 · 회의실 <?= $b['has_meeting_room'] ? '있음' : '없음' ?></dd>
      <dt>서류·사진</dt><dd><?= $b['ownership_file'] ? '<a class="link-u" target="_blank" href="' . e($b['ownership_file']) . '">소유 확인 서류</a>' : '<span class="muted">서류 없음</span>' ?> · <?= $b['image'] ? '<a class="link-u" target="_blank" href="' . e($b['image']) . '">사진</a>' : '<span class="muted">사진 없음</span>' ?></dd>
      <?php if ($b['refname']): ?><dt>소개 지사</dt><dd><?= e($b['refname']) ?></dd><?php endif; ?>
      <dt>제휴 약관</dt><dd><?= $b['lterms'] ? '동의 ' . date_kr($b['lterms'], 'Y.m.d H:i') : '<span class="err">미동의</span>' ?></dd>
      <dt>소개</dt><dd><?= nl2br(e((string) $b['description'])) ?: '-' ?></dd>
      <dt>신청일</dt><dd><?= date_kr($b['created_at'], 'Y.m.d H:i') ?></dd>
    </dl></div>
  <div>
    <form method="post" class="ad-form"><?= csrf_field() ?><input type="hidden" name="act" value="approve"><input type="hidden" name="bid" value="<?= (int) $b['id'] ?>">
      <div class="field"><label for="bn<?= (int) $b['id'] ?>">지점 이름</label><input id="bn<?= (int) $b['id'] ?>" class="inp" name="name" value="<?= e($b['name']) ?>" required></div>
      <div class="field"><label for="rp<?= (int) $b['id'] ?>">호수 접두어 (영문)</label><input id="rp<?= (int) $b['id'] ?>" class="inp" name="room_prefix" value="<?= e($sug) ?>" maxlength="4" pattern="[A-Za-z]{1,4}" required></div>
      <div class="field"><label>가격 (개인/법인 연간)</label><div style="display:flex;gap:6px"><input class="inp" type="number" name="price_personal_year" value="<?= (int) $b['price_personal_year'] ?>" aria-label="개인 연간"><input class="inp" type="number" name="price_corp_year" value="<?= (int) $b['price_corp_year'] ?>" aria-label="법인 연간"></div></div>
      <div class="field"><label>가격 (개인/법인 월간)</label><div style="display:flex;gap:6px"><input class="inp" type="number" name="price_personal_month" value="<?= (int) $b['price_personal_month'] ?>" aria-label="개인 월간"><input class="inp" type="number" name="price_corp_month" value="<?= (int) $b['price_corp_month'] ?>" aria-label="법인 월간"></div></div>
      <?= lo_share_fields(['share_type' => $b['share_type'], 'share_value' => $b['share_value']]) ?>
      <button class="btn btn-navy">승인하고 공개</button>
    </form>
    <form method="post" class="pt-inline" style="margin-top:12px" data-confirm="반려하고 안내할까요?"><?= csrf_field() ?><input type="hidden" name="act" value="reject"><input type="hidden" name="bid" value="<?= (int) $b['id'] ?>"><input class="inp" name="reason" placeholder="반려 사유 (건물주에게 전달)" style="flex:1"><button class="btn btn-sm btn-line">반려</button></form>
  </div>
</div></section>
<?php endforeach; ?>
<?php elseif ($tab === 'new'): ?>
<section class="panel" style="max-width:720px"><h2>건물주 등록</h2>
  <p class="hint">건물주가 직접 가입하지 않고 본사가 대신 등록할 때 써요. 이미 있는 지점을 연결하면 비밀번호 설정 링크가 카톡·메일로 가요.</p>
  <form method="post" class="ad-form" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="act" value="create">
    <div class="field"><label for="n">이름</label><input id="n" class="inp" name="name" required></div>
    <div class="field"><label for="cn">법인·상호 (선택)</label><input id="cn" class="inp" name="company_name"></div>
    <div class="field"><label for="bz">사업자번호 (선택)</label><input id="bz" class="inp" name="biz_no"></div>
    <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" required></div>
    <div class="field"><label for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" required></div>
    <?= lo_share_fields([]) ?>
    <div class="field"><label>건물에 있는 지점</label><?= lo_branch_picker($allBranches, 0) ?></div>
    <button class="btn btn-navy">등록하고 안내 보내기</button>
  </form>
</section>
<?php elseif ($tab === 'settle'):
    $list = rows('SELECT s.*, l.name, l.bank, l.account_masked, l.account_enc, l.holder FROM landlord_settlements s JOIN landlords l ON l.id = s.landlord_id WHERE s.month = ? ORDER BY s.share DESC', [$month]);
    if (input('csv')) {
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=landlord_payout_' . $month . '.csv');
        echo "\xEF\xBB\xBF건물주,은행,예금주,계좌번호,결제건수,결제금액,환불,PG수수료,정산대상,기준,지난환불공제,정산금,지급예정일,상태\n";
        foreach ($list as $s) echo implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string) $v) . '"', [$s['name'], $s['bank'], $s['holder'], $s['account_enc'] ? decrypt_str($s['account_enc']) : '', $s['pay_count'], $s['gross'], $s['refund'], $s['pg_fee'], $s['net'], $s['basis'], $s['adjust'], $s['share'], $s['pay_date'], status_label($s['status'])[0]])) . "\n";
        exit;
    }
    $prev = date('Y-m', strtotime($month . '-01 -1 month')); $next = date('Y-m', strtotime($month . '-01 +1 month'));
?>
<div class="filters" style="margin-top:12px;align-items:center"><a class="btn btn-sm btn-line" href="?tab=settle&m=<?= $prev ?>" aria-label="이전 달">←</a><b style="font-size:18px"><?= e($month) ?></b><a class="btn btn-sm btn-line" href="?tab=settle&m=<?= $next ?>" aria-label="다음 달">→</a>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="build"><input type="hidden" name="m" value="<?= e($month) ?>"><button class="btn btn-sm btn-line">지금 다시 계산</button></form><a class="btn btn-sm btn-line" href="?tab=settle&m=<?= e($month) ?>&csv=1">이체용 CSV</a></div>
<p class="hint">본사가 건물주에게 직접 지급해요(약관 제9조). 정산 대상 = 결제액 − 환불 − PG 수수료(<?= e(setting('partner_pg_rate', '3.0')) ?>%). 자동 처리: 매일 집계 · 30일 환불 기간이 지난 뒤 익익월 1일 확정 + 건물주 알림 · <?= (int) setting('landlord_pay_day', '5') ?>일까지 CSV로 이체하고 '지급 완료'. 이 달 지급일: <b><?= date_kr(landlord_pay_date($month), 'Y.m.d') ?></b></p>
<div class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>건물주</th><th>결제 건수</th><th>결제 금액</th><th>환불</th><th>PG</th><th>정산 대상</th><th>기준</th><th>정산금</th><th>계좌</th><th>상태</th><th></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="11" class="empty">이 달 정산이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $s): ?><tr><td><a class="link-u" href="?id=<?= (int) $s['landlord_id'] ?>"><b><?= e($s['name']) ?></b></a></td><td><?= (int) $s['pay_count'] ?></td><td><?= won($s['gross']) ?></td><td><?= $s['refund'] ? '−' . won($s['refund']) : '-' ?></td><td>−<?= won($s['pg_fee']) ?></td><td><?= won($s['net']) ?></td><td class="muted"><?= e($s['basis']) ?></td><td><b><?= won($s['share']) ?></b><?= $s['adjust'] ? '<br><small class="muted" title="' . e($s['adjust_note']) . '">지난 환불 ' . won($s['adjust']) . '</small>' : '' ?></td><td><?= $s['bank'] ? e($s['bank'] . ' ' . $s['account_masked']) : '<span class="err">미등록</span>' ?></td><td><?= badge($s['status']) ?></td>
  <td><?php if ($s['status'] === 'draft'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="confirm"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-line">확정</button></form>
  <?php elseif ($s['status'] === 'confirmed'): ?><form method="post" data-confirm="이체를 마쳤나요?"><?= csrf_field() ?><input type="hidden" name="act" value="transfer"><input type="hidden" name="m" value="<?= e($month) ?>"><input type="hidden" name="sid" value="<?= (int) $s['id'] ?>"><button class="btn btn-sm btn-navy">지급 완료</button></form>
  <?php else: ?><small class="muted"><?= date_kr($s['transferred_at'], 'm.d') ?></small><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php else:
    $list = rows('SELECT l.*, (SELECT COUNT(*) FROM branches b WHERE b.landlord_id = l.id) nb, (SELECT COUNT(*) FROM landlord_tenant_signs s WHERE s.landlord_id = l.id AND s.status = "pending") ns, (SELECT COUNT(*) FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE b.landlord_id = l.id AND c.status = "active") nt FROM landlords l ORDER BY l.status, l.id DESC');
?>
<div class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>건물주</th><th>연락처</th><th>지점</th><th>서명 대기</th><th>입점 업체</th><th>정산 방식</th><th>상태</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7" class="empty">등록된 건물주가 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $l): ?><tr><td><a class="link-u" href="?id=<?= (int) $l['id'] ?>"><b><?= e($l['name']) ?></b></a><?= $l['company_name'] ? '<br><small class="muted">' . e($l['company_name']) . '</small>' : '' ?></td><td><?= e(phone_fmt($l['phone'])) ?></td><td><?= (int) $l['nb'] ?></td><td><?= $l['ns'] ? '<span class="badge badge-amber">' . (int) $l['ns'] . '건</span>' : '-' ?></td><td><?= (int) $l['nt'] ?></td><td><?= e(landlord_share_label($l)) ?></td><td><?= ['active' => '<span class="badge badge-green">이용중</span>', 'pending' => '<span class="badge badge-amber">검토 중</span>', 'ended' => '<span class="badge badge-gray">종료</span>'][$l['status']] ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php endif; ?>
<?php ad_foot(); ?>
