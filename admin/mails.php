<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
require_once dirname(__DIR__) . '/inc/ai_mail.php';
ai_mail_table();
$activeContracts = fn() => rows('SELECT c.id, c.user_id, c.branch_id, c.room_no, c.company_name, c.ceo_name, c.ceo_phone, c.status, c.end_date, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.status IN ("active", "ended", "cancelled", "refunded") ORDER BY c.status = "active" DESC, b.sort, c.room_no');

if (is_post()) {
    csrf_check();
    $act = input('act');
    if ($act === 'ai_upload') {
        $n = 0;
        $files = $_FILES['photos'] ?? null;
        if ($files && is_array($files['name'])) {
            foreach (array_keys($files['name']) as $i) {
                if ($n >= 30) break;
                $one = ['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]];
                $path = save_upload($one, 'mails', ['jpg', 'jpeg', 'png', 'webp']);
                if ($path) { insert('mail_scans', ['photo' => $path]); $n++; }
            }
        }
        flash($n ? "사진 {$n}장을 올렸어요. " . (mail_scan_ready() ? '받는 고객을 자동으로 찾는 중이에요.' : '받는 고객을 골라 주세요.') : '올릴 사진을 선택하세요.', $n ? 'ok' : 'err');
        redirect('/admin/mails.php?tab=ai');
    }
    if ($act === 'ai_read') {
        $s = row('SELECT * FROM mail_scans WHERE id = ? AND status = "pending"', [(int) input('id')]);
        if (!$s) json_out(['ok' => false]);
        $all = $activeContracts();
        $r = mail_scan_read($s['photo'], $all);
        $hit = $r['contract_id'] ? (array_values(array_filter($all, fn($c) => (int) $c['id'] === $r['contract_id']))[0] ?? null) : null;
        $r['ended'] = $hit && $hit['status'] !== 'active';
        if ($r['ended']) $r['note'] = '계약 종료 업체예요 (' . ($hit['end_date'] ?: '종료') . '). 알림 없이 보관함으로 보내요. ' . $r['note'];
        update('mail_scans', ['contract_id' => $r['contract_id'] ?: null, 'sender' => $r['sender'], 'mail_type' => $r['mail_type'], 'ai_recipient' => $r['recipient'], 'ai_confidence' => $r['confidence'], 'ai_note' => $r['note'] ?: '-'], 'id = ?', [$s['id']]);
        json_out(['ok' => (bool) $r['contract_id']] + $r);
    }
    if ($act === 'ai_confirm') {
        $sent = 0; $skipped = 0; $archived = 0;
        foreach ((array) ($_POST['scan'] ?? []) as $sid => $f) {
            $s = row('SELECT * FROM mail_scans WHERE id = ? AND status = "pending"', [(int) $sid]);
            if (!$s) continue;
            $type = in_array($f['mail_type'] ?? '', ['normal', 'registered', 'parcel'], true) ? $f['mail_type'] : 'normal';
            $sender = mb_substr(trim((string) ($f['sender'] ?? '')), 0, 120);
            $do = $f['do'] ?? '';
            if ($do === 'skip') { update('mail_scans', ['status' => 'skipped'], 'id = ?', [$s['id']]); $skipped++; continue; }
            if ($do === 'archive') { update('mail_scans', ['status' => 'archived', 'contract_id' => ((int) ($f['contract_id'] ?? 0)) ?: null, 'sender' => $sender, 'mail_type' => $type], 'id = ?', [$s['id']]); $archived++; continue; }
            if ($do !== 'send') continue;
            $c = row('SELECT c.*, u.phone uphone, u.name uname FROM contracts c JOIN users u ON u.id = c.user_id WHERE c.id = ?', [(int) ($f['contract_id'] ?? 0)]);
            if (!$c) continue;
            if ($c['status'] !== 'active') { update('mail_scans', ['status' => 'archived', 'contract_id' => $c['id'], 'sender' => $sender, 'mail_type' => $type], 'id = ?', [$s['id']]); $archived++; continue; }
            $mid = mail_register_and_notify($c, $s['photo'], $sender, $type, 'AI 사진 등록', !empty($f['notify']));
            update('mail_scans', ['status' => 'registered', 'contract_id' => $c['id'], 'sender' => $sender, 'mail_type' => $type, 'mail_id' => $mid], 'id = ?', [$s['id']]);
            $sent++;
        }
        flash("우편물 {$sent}건을 등록하고 알림을 보냈어요." . ($archived ? " 보관함으로 {$archived}건." : '') . ($skipped ? " 삭제 {$skipped}건." : ''));
        redirect('/admin/mails.php?tab=ai');
    }
    if ($act === 'archive_handle') {
        $st = input('state');
        if (in_array($st, ['returned', 'discarded', 'picked', 'kept'], true)) update('mail_scans', ['archive_state' => $st, 'handled_at' => date('Y-m-d H:i:s')], 'id = ? AND status = "archived"', [(int) input('id')]);
        flash('처리 상태를 저장했어요.');
        redirect('/admin/mails.php?tab=box');
    }
    if ($act === 'register') {
        $c = row('SELECT c.*, u.phone uphone, u.name uname FROM contracts c JOIN users u ON u.id = c.user_id WHERE c.id = ? AND c.status = "active"', [(int) input('contract_id')]);
        if (!$c) { flash('계약중인 계약을 선택하세요.', 'err'); redirect('/admin/mails.php'); }
        $photo = !empty($_FILES['photo']['name']) ? save_upload($_FILES['photo'], 'mails', ['jpg', 'jpeg', 'png', 'webp']) : null;
        $type = in_array(input('mail_type'), ['normal', 'registered', 'parcel'], true) ? input('mail_type') : 'normal';
        mail_register_and_notify($c, (string) $photo, input('sender'), $type, input('memo'), (bool) input('notify', ''));
        $phone = $c['uphone'] ?: $c['ceo_phone'];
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

$tab = input('tab', 'ai');
$contractId = (int) input('contract');
$q = trim((string) input('q'));
$found = [];
if ($q !== '') $found = rows('SELECT c.id, c.room_no, c.company_name, c.ceo_name, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.status = "active" AND (c.room_no LIKE ? OR c.company_name LIKE ? OR c.ceo_name LIKE ?) ORDER BY b.sort LIMIT 20', ["%$q%", "%$q%", "%$q%"]);
$sel = $contractId ? row('SELECT c.id, c.room_no, c.company_name, c.ceo_name, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ?', [$contractId]) : null;
$reqs = rows('SELECT m.*, c.room_no, c.company_name, c.ceo_name, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE m.request_status = "requested" ORDER BY m.id');
$where = '1=1'; $p = [];
if ($contractId) { $where = 'm.contract_id = ?'; $p[] = $contractId; }
$recent = rows("SELECT m.*, c.room_no, c.company_name, c.ceo_name, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE $where ORDER BY m.id DESC LIMIT 50", $p);
$scans = $tab === 'ai' ? rows('SELECT * FROM mail_scans WHERE status = "pending" ORDER BY id') : [];
$aiOn = mail_scan_ready();
$box = $tab === 'box' ? rows('SELECT s.*, c.room_no, c.company_name, c.ceo_name, c.status cstatus, c.end_date, b.name bname FROM mail_scans s LEFT JOIN contracts c ON c.id = s.contract_id LEFT JOIN branches b ON b.id = c.branch_id WHERE s.status = "archived" ORDER BY s.archive_state != "", s.id DESC LIMIT 200') : [];
$boxCount = (int) val('SELECT COUNT(*) FROM mail_scans WHERE status = "archived" AND archive_state = ""');
$scanCount = (int) val('SELECT COUNT(*) FROM mail_scans WHERE status = "pending"');
$reqLabel = ['scan' => '스캔', 'forward' => '착불 발송', 'discard' => '폐기'];
ad_head('우편물', 'mails');
?>
<h1>우편물</h1>
<div class="tabs"><a class="<?= $tab === 'ai' ? 'on' : '' ?>" href="?tab=ai">사진으로 한 번에 등록<?= $scanCount ? ' (' . $scanCount . ')' : '' ?></a><a class="<?= $tab === 'reg' ? 'on' : '' ?>" href="?tab=reg">한 건씩 등록</a><a class="<?= $tab === 'box' ? 'on' : '' ?>" href="?tab=box">보관함 (계약 종료·미분류)<?= $boxCount ? ' (' . $boxCount . ')' : '' ?></a><a class="<?= $tab === 'req' ? 'on' : '' ?>" href="?tab=req">고객 요청 (<?= count($reqs) ?>)</a></div>
<?php if ($tab === 'ai'): $ac = $activeContracts(); ?>
<section class="panel ai-up">
  <div class="ai-up-in">
    <div>
      <h2>우편물 사진을 한 번에 올리세요</h2>
      <p class="muted">봉투 앞면(받는 사람이 보이게)을 찍어 여러 장 올리면, 글자 인식(OCR)으로 호수·상호를 읽어 받는 고객을 찾아 둡니다. 못 찾은 것만 AI가 한 번 더 보고, 그래도 못 찾으면 미분류로 남겨요. 확인 후 <b>등록</b>을 누르면 고객에게 카카오 알림톡이 가고, 알림톡이 안 되면 문자로 대신 보내요.</p>
      <?php if (!$aiOn): ?><p class="ai-off">자동 판독이 꺼져 있어요. 사이트 설정 › 우편물 자동 분류에 구글 Vision 키를 넣으면 켜집니다. 지금은 받는 고객을 직접 골라 주세요.</p><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data" class="ai-drop"><?= csrf_field() ?><input type="hidden" name="act" value="ai_upload">
      <label for="photos" class="ai-drop-box"><b>사진 선택 · 촬영</b><small>여러 장 한 번에 (최대 30장)</small></label>
      <input id="photos" class="ai-file" type="file" name="photos[]" accept="image/*" multiple required onchange="var l=this.previousElementSibling.querySelector('small');if(l)l.textContent=this.files.length?this.files.length+'장 선택됨':'여러 장 한 번에 (최대 30장)'">
      <button class="btn btn-gold btn-block">올리기</button>
    </form>
  </div>
</section>
<section class="panel">
  <h2>확인하고 알림 보내기 <small class="muted">(<?= count($scans) ?>건)</small></h2>
  <?php if (!$scans): ?><div class="empty">확인할 사진이 없어요.</div><?php else: ?>
  <form method="post" id="ai-form"><?= csrf_field() ?><input type="hidden" name="act" value="ai_confirm">
  <div class="ai-list">
  <?php $endedIds = array_map('intval', array_column(array_filter($ac, fn($c) => $c['status'] !== 'active'), 'id')); foreach ($scans as $s): $isEnded = $s['contract_id'] && in_array((int) $s['contract_id'], $endedIds, true); $def = $isEnded ? 'archive' : ($s['contract_id'] ? 'send' : 'hold'); $pend = $aiOn && $s['ai_note'] === ''; $cf = ['high' => ['badge-green', '일치'], 'medium' => ['badge-amber', '확인 필요'], 'low' => ['badge-amber', '확인 필요'], 'none' => ['badge-red', '미분류']][$s['ai_confidence']]; ?>
    <div class="ai-row" data-scan="<?= (int) $s['id'] ?>"<?= $pend ? ' data-pending' : '' ?>>
      <a href="<?= e($s['photo']) ?>" target="_blank" rel="noopener"><img class="ai-ph" src="<?= e($s['photo']) ?>" alt="우편물 사진 <?= (int) $s['id'] ?>"></a>
      <div class="ai-read">
        <div class="ai-st"><?php if ($isEnded): ?><span class="badge badge-amber">계약 종료</span> <?php endif; ?><?php if ($pend): ?><span class="badge badge-gray">판독 중…</span><?php elseif ($aiOn || $s['ai_note']): ?><span class="badge <?= $cf[0] ?>"><?= $cf[1] ?></span><?php else: ?><span class="badge badge-gray">직접 선택</span><?php endif; ?></div>
        <div class="ai-rcpt"><?= $s['ai_recipient'] !== '' ? '받는 사람: <b>' . e($s['ai_recipient']) . '</b>' : '' ?></div>
        <div class="ai-note muted"><?= e($s['ai_note']) ?></div>
      </div>
      <div class="ai-fields">
        <select class="inp" name="scan[<?= (int) $s['id'] ?>][contract_id]" aria-label="받는 고객"><option value="">받는 고객 선택 (미분류)</option><?php foreach (['active' => '계약중', 'ended' => '계약 종료'] as $gk => $gl): ?><optgroup label="<?= $gl ?>"><?php foreach ($ac as $c): if (($c['status'] === 'active') !== ($gk === 'active')) continue; ?><option value="<?= (int) $c['id'] ?>"<?= (int) $s['contract_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['bname'] . ' ' . $c['room_no'] . ' · ' . ($c['company_name'] ?: $c['ceo_name'])) ?></option><?php endforeach; ?></optgroup><?php endforeach; ?></select>
        <div class="row2"><input class="inp" name="scan[<?= (int) $s['id'] ?>][sender]" value="<?= e($s['sender']) ?>" placeholder="발신처" aria-label="발신처"><?= ad_sel('scan[' . (int) $s['id'] . '][mail_type]', ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'], $s['mail_type'], 'aria-label="종류"') ?></div>
        <div class="ai-do">
          <label class="radio"><input type="radio" name="scan[<?= (int) $s['id'] ?>][do]" value="send"<?= $def === 'send' ? ' checked' : '' ?>> 등록·알림</label>
          <label class="radio"><input type="radio" name="scan[<?= (int) $s['id'] ?>][do]" value="hold"<?= $def === 'hold' ? ' checked' : '' ?>> 보류</label>
          <label class="radio"><input type="radio" name="scan[<?= (int) $s['id'] ?>][do]" value="archive"<?= $def === 'archive' ? ' checked' : '' ?>> 보관함</label>
          <label class="radio"><input type="radio" name="scan[<?= (int) $s['id'] ?>][do]" value="skip"> 삭제</label>
          <label class="chk"><input type="checkbox" name="scan[<?= (int) $s['id'] ?>][notify]" value="1" checked> 알림</label>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
  <div class="ai-foot"><span class="muted">등록·알림을 고른 건만 고객에게 알림이 가요. 계약 종료 업체는 알림 없이 보관함으로 가요. 보류는 이 목록에 그대로 남아요.</span><button class="btn btn-gold">선택한 우편물 등록하고 알림 보내기</button></div>
  </form>
  <script>
  (function(){
    var rows = Array.prototype.slice.call(document.querySelectorAll('.ai-row[data-pending]'));
    var tok = document.querySelector('#ai-form input[name=_csrf]');
    var names = {normal:'일반', registered:'등기', parcel:'택배'};
    function next(){
      var r = rows.shift(); if (!r) return;
      var id = r.getAttribute('data-scan'), fd = new FormData();
      fd.append('act','ai_read'); fd.append('id',id); if (tok) fd.append('_csrf', tok.value);
      fetch(location.pathname, {method:'POST', body:fd, credentials:'same-origin'}).then(function(x){return x.json();}).then(function(j){
        var st = r.querySelector('.ai-st'), sel = r.querySelector('select[name$="[contract_id]"]');
        var lv = j.contract_id ? (j.confidence === 'high' ? ['badge-green','일치'] : ['badge-amber','확인 필요']) : ['badge-red','미분류'];
        st.innerHTML = '<span class="badge '+lv[0]+'">'+lv[1]+'</span>';
        var rc = r.querySelector('.ai-rcpt'); rc.textContent = ''; if (j.recipient) { rc.append('받는 사람: '); var b = document.createElement('b'); b.textContent = j.recipient; rc.append(b); }
        r.querySelector('.ai-note').textContent = j.note || '';
        if (j.ended) st.innerHTML = '<span class="badge badge-amber">계약 종료</span> ' + st.innerHTML;
        if (j.contract_id) { sel.value = String(j.contract_id); r.querySelector(j.ended ? 'input[value=archive]' : 'input[value=send]').checked = true; }
        r.querySelector('input[name$="[sender]"]').value = j.sender || '';
        r.querySelector('select[name$="[mail_type]"]').value = j.mail_type || 'normal';
      }).catch(function(){}).then(next);
    }
    next();
  })();
  </script>
  <?php endif; ?>
</section>
<?php elseif ($tab === 'box'): $stLabel = ['' => ['badge-red', '처리 전'], 'kept' => ['badge-gray', '보관 중'], 'returned' => ['badge-green', '반송함'], 'discarded' => ['badge-gray', '폐기함'], 'picked' => ['badge-green', '고객 수령']]; ?>
<section class="panel">
  <h2>보관함 <small class="muted">계약이 끝난 업체, 받는 고객을 못 찾은 우편물</small></h2>
  <p class="muted" style="margin:6px 0 0">반송·폐기·고객 수령 중 처리한 내용을 남겨 두세요. 계약 종료 업체에는 알림이 가지 않아요.</p>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>사진</th><th>구분</th><th>받는 곳</th><th>발신처</th><th>종류</th><th>도착</th><th>처리</th></tr></thead><tbody>
  <?php if (!$box): ?><tr><td colspan="7" class="empty">보관 중인 우편물이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($box as $m): $sl = $stLabel[$m['archive_state']] ?? $stLabel['']; ?><tr>
    <td><a href="<?= e($m['photo']) ?>" target="_blank" rel="noopener"><img class="mailthumb" src="<?= e($m['photo']) ?>" alt=""></a></td>
    <td><?= $m['contract_id'] ? '<span class="badge badge-amber">계약 종료</span>' : '<span class="badge badge-red">미분류</span>' ?></td>
    <td><?php if ($m['contract_id']): ?><b><?= e($m['bname'] . ' ' . $m['room_no']) ?></b><br><small class="muted"><?= e(($m['company_name'] ?: '') . ' ' . $m['ceo_name']) ?> · <?= e($m['end_date'] ? $m['end_date'] . ' 종료' : '종료') ?></small><?php else: ?><small><?= e($m['ai_recipient'] ?: '받는 사람 미확인') ?></small><?php endif; ?></td>
    <td><?= e($m['sender'] ?: '-') ?></td><td><?= ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'][$m['mail_type']] ?></td><td><?= date_kr($m['created_at'], 'm.d') ?></td>
    <td><span class="badge <?= $sl[0] ?>"><?= $sl[1] ?></span>
      <form method="post" class="filters" style="margin:6px 0 0"><?= csrf_field() ?><input type="hidden" name="act" value="archive_handle"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><?= ad_sel('state', ['kept' => '보관 중', 'returned' => '반송함', 'discarded' => '폐기함', 'picked' => '고객 수령'], $m['archive_state'] ?: 'kept', 'aria-label="처리 상태"') ?><button class="btn btn-sm btn-line">저장</button></form></td>
  </tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php elseif ($tab === 'reg'): ?>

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
