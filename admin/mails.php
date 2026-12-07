<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

if (is_post()) {
    csrf_check();
    $act = input('act');
    if ($act === 'register') {
        $c = row('SELECT c.*, u.phone uphone, u.name uname FROM contracts c JOIN users u ON u.id = c.user_id WHERE c.id = ? AND c.status = "active"', [(int) input('contract_id')]);
        if (!$c) { flash('계약중인 계약을 선택하세요.', 'err'); redirect('/admin/mails.php'); }
        $photo = !empty($_FILES['photo']['name']) ? save_upload($_FILES['photo'], 'mails', ['jpg', 'jpeg', 'png', 'webp']) : null;
        $mid = insert('mails', ['contract_id' => $c['id'], 'user_id' => $c['user_id'], 'branch_id' => $c['branch_id'], 'sender' => input('sender'), 'mail_type' => in_array(input('mail_type'), ['normal', 'registered', 'parcel'], true) ? input('mail_type') : 'normal', 'photo' => $photo, 'memo' => input('memo')]);
        $phone = $c['uphone'] ?: $c['ceo_phone'];
        if ($phone && input('notify', '1')) {
            alimtalk('mail_arrived', $phone, ['고객명' => $c['uname'] ?: $c['ceo_name'], '상호' => $c['company_name'] ?: $c['ceo_name'], '발신인' => input('sender') ?: '미상', '종류' => ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'][input('mail_type')] ?? '일반', '링크' => url('mypage/mails.php')], (int) $c['user_id']);
            update('mails', ['notified_at' => date('Y-m-d H:i:s')], 'id = ?', [$mid]);
        }
        flash('우편물을 등록했어요' . ($phone ? ' (알림 발송)' : ' (연락처 없음)') . '.');
        redirect('/admin/mails.php?last=' . $c['id']);
    }
    if ($act === 'done') {
        $m = row('SELECT * FROM mails WHERE id = ?', [(int) input('id')]);
        if ($m) {
            $scan = !empty($_FILES['scan']['name']) ? save_upload($_FILES['scan'], 'scans') : null;
            update('mails', ['request_status' => 'done', 'scan_file' => $scan ?: $m['scan_file'], 'memo' => input('memo', $m['memo'])], 'id = ?', [$m['id']]);
            flash('처리 완료로 표시했어요.');
        }
        redirect('/admin/mails.php?tab=req');
    }
}

$tab = input('tab', 'reg');
$contractId = (int) input('contract');
$q = trim((string) input('q'));
$found = [];
if ($q !== '') $found = rows('SELECT c.id, c.room_no, c.company_name, c.ceo_name, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.status = "active" AND (c.room_no LIKE ? OR c.company_name LIKE ? OR c.ceo_name LIKE ?) ORDER BY b.sort LIMIT 20', ["%$q%", "%$q%", "%$q%"]);
$sel = $contractId ? row('SELECT c.id, c.room_no, c.company_name, c.ceo_name, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$contractId]) : null;
$reqs = rows('SELECT m.*, c.room_no, c.company_name, c.ceo_name, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE m.request_status = "requested" ORDER BY m.id');
$where = '1=1'; $p = [];
if ($contractId) { $where = 'm.contract_id = ?'; $p[] = $contractId; }
$recent = rows("SELECT m.*, c.room_no, c.company_name, c.ceo_name, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE $where ORDER BY m.id DESC LIMIT 50", $p);
$reqLabel = ['scan' => '스캔', 'forward' => '착불 발송', 'discard' => '폐기'];
ad_head('우편물', 'mails');
?>
<h1>우편물</h1>
<div class="tabs"><a class="<?= $tab === 'reg' ? 'on' : '' ?>" href="?tab=reg">우편물 등록</a><a class="<?= $tab === 'req' ? 'on' : '' ?>" href="?tab=req">고객 요청 (<?= count($reqs) ?>)</a></div>
<?php if ($tab === 'reg'): ?>
<div class="cols">
  <section class="panel">
    <h2>1. 수신 계약 찾기</h2>
    <form class="filters" style="margin-top:12px"><input type="hidden" name="tab" value="reg"><input class="inp" name="q" value="<?= e($q) ?>" placeholder="호수 · 상호 · 대표자명" autofocus><button class="btn btn-sm btn-navy">찾기</button></form>
    <?php foreach ($found as $f): ?><a class="br-item" href="?tab=reg&contract=<?= (int) $f['id'] ?>" style="padding:10px 0"><span><b><?= e($f['bname'] . ' ' . $f['room_no']) ?></b><br><small class="muted"><?= e(($f['company_name'] ?: '-') . ' · ' . $f['ceo_name']) ?></small></span><span class="btn btn-sm btn-line">선택</span></a><?php endforeach; ?>
    <?php if ($q !== '' && !$found): ?><div class="empty">결과 없음</div><?php endif; ?>
  </section>
  <section class="panel">
    <h2>2. 우편물 정보</h2>
    <?php if (!$sel): ?><div class="empty">먼저 계약을 선택하세요.</div><?php else: ?>
    <p style="margin:8px 0 12px"><b><?= e($sel['bname'] . ' ' . $sel['room_no']) ?></b> · <?= e(($sel['company_name'] ?: '-') . ' · ' . $sel['ceo_name']) ?></p>
    <form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="act" value="register"><input type="hidden" name="contract_id" value="<?= (int) $sel['id'] ?>">
      <div class="field"><label for="ph">봉투 사진</label><input id="ph" class="inp" type="file" name="photo" accept="image/*" capture="environment"></div>
      <div class="row2"><div class="field"><label for="sd">발신인</label><input id="sd" class="inp" name="sender" placeholder="예) 부산진세무서"></div><div class="field"><label for="mt">종류</label><?= ad_sel('mail_type', ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'], 'normal', 'id="mt"') ?></div></div>
      <div class="field"><label for="me">메모</label><input id="me" class="inp" name="memo"></div>
      <label class="chk"><input type="checkbox" name="notify" value="1" checked> 카카오 알림톡 발송</label>
      <button class="btn btn-gold btn-block">등록</button>
    </form>
    <?php endif; ?>
  </section>
</div>
<?php else: ?>
<section class="panel"><h2>처리 대기 요청</h2>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>요청</th><th>지점·호수</th><th>고객</th><th>발신인</th><th>발송 주소</th><th>처리</th></tr></thead><tbody>
  <?php if (!$reqs): ?><tr><td colspan="6" class="empty">대기 중인 요청이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($reqs as $m): ?><tr><td><span class="badge badge-amber"><?= $reqLabel[$m['request']] ?? $m['request'] ?></span></td><td><?= e($m['bname'] . ' ' . $m['room_no']) ?></td><td><?= e(($m['company_name'] ?: '') . ' ' . $m['ceo_name']) ?></td><td><?= e($m['sender']) ?></td><td><?= e($m['forward_address'] ?: '-') ?></td>
    <td><form method="post" enctype="multipart/form-data" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="done"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><?php if ($m['request'] === 'scan'): ?><input class="inp" type="file" name="scan" accept="application/pdf,image/*" aria-label="스캔 파일" required><?php else: ?><input class="inp" name="memo" placeholder="송장번호 등"><?php endif; ?><button class="btn btn-sm btn-navy">완료</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<section class="panel"><h2>최근 등록 <?= $sel ? '(' . e($sel['bname'] . ' ' . $sel['room_no']) . ')' : '' ?></h2>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>사진</th><th>지점·호수</th><th>고객</th><th>발신인</th><th>종류</th><th>읽음</th><th>알림</th><th>등록</th></tr></thead><tbody>
  <?php foreach ($recent as $m): ?><tr><td><?php if ($m['photo']): ?><img class="mailthumb" src="<?= e($m['photo']) ?>" alt=""><?php endif; ?></td><td><?= e($m['bname'] . ' ' . $m['room_no']) ?></td><td><?= e(($m['company_name'] ?: '') . ' ' . $m['ceo_name']) ?></td><td><?= e($m['sender']) ?></td><td><?= ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'][$m['mail_type']] ?></td><td><?= $m['is_read'] ? '읽음' : '-' ?></td><td><?= $m['notified_at'] ? '발송' : '-' ?></td><td><?= date_kr($m['created_at'], 'm.d H:i') ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php ad_foot(); ?>
