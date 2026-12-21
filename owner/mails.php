<?php
/**
 * 건물주 우편물: 휴대폰으로 사진 찍어 올리면
 *   글자 인식(OCR) → 못 찾으면 AI → 받는 고객을 확실히 찾은 것만 바로 등록 + 고객 알림톡(자동 전달)
 *   못 찾거나 애매한 것은 본사 우편물 화면(사진으로 한 번에 등록)에 넘겨 사람이 확인
 *   계약이 끝난 고객 우편물은 알림 없이 본사 보관함으로
 */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
require_once dirname(__DIR__) . '/inc/ai_mail.php';
$l = require_landlord();
ai_mail_table();
$ids = landlord_branch_ids((int) $l['id'], true); $in = implode(',', $ids);
$isHq = $l['_viewer']['role'] !== 'landlord';

if (is_post()) {
    csrf_check();
    if (input('act') === 'upload' && !$isHq) {
        @set_time_limit(300);
        $contracts = rows("SELECT c.id, c.user_id, c.branch_id, c.room_no, c.company_name, c.ceo_name, c.ceo_phone, c.status, c.end_date, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.branch_id IN ($in) AND c.status IN ('active','ended','cancelled','refunded') ORDER BY c.status = 'active' DESC, c.room_no");
        $sent = $hq = $box = 0;
        $files = $_FILES['photos'] ?? null;
        if ($files && is_array($files['name'])) foreach (array_keys($files['name']) as $i) {
            if ($sent + $hq + $box >= 20) break;
            $path = save_upload(['name' => $files['name'][$i], 'type' => $files['type'][$i], 'tmp_name' => $files['tmp_name'][$i], 'error' => $files['error'][$i], 'size' => $files['size'][$i]], 'mails', ['jpg', 'jpeg', 'png', 'webp']);
            if (!$path) continue;
            $sid = insert('mail_scans', ['photo' => $path, 'landlord_id' => $l['id'], 'ai_note' => '건물주 사진']);
            $r = mail_scan_ready() && $contracts ? mail_scan_read($path, $contracts) : ['contract_id' => 0, 'sender' => '', 'mail_type' => 'normal', 'recipient' => '', 'confidence' => 'none', 'note' => '자동 판독이 꺼져 있어 본사가 확인해요.'];
            $hit = $r['contract_id'] ? (array_values(array_filter($contracts, fn($c) => (int) $c['id'] === (int) $r['contract_id']))[0] ?? null) : null;
            $upd = ['contract_id' => $hit['id'] ?? null, 'sender' => mb_substr((string) $r['sender'], 0, 120), 'mail_type' => $r['mail_type'], 'ai_recipient' => mb_substr((string) $r['recipient'], 0, 160), 'ai_confidence' => $r['confidence'], 'ai_note' => mb_substr('건물주 사진 · ' . $r['note'], 0, 255)];
            if ($hit && $hit['status'] !== 'active') { update('mail_scans', $upd + ['status' => 'archived'], 'id = ?', [$sid]); $box++; continue; }
            if ($hit && in_array($r['confidence'], ['high', 'medium'], true)) {
                $c = row('SELECT c.*, u.phone uphone, u.name uname FROM contracts c JOIN users u ON u.id = c.user_id WHERE c.id = ?', [$hit['id']]);
                $mid = mail_register_and_notify($c, $path, $upd['sender'], $r['mail_type'], '건물주 사진 자동 등록', true);
                update('mail_scans', $upd + ['status' => 'registered', 'mail_id' => $mid], 'id = ?', [$sid]); $sent++; continue;
            }
            update('mail_scans', $upd, 'id = ?', [$sid]); $hq++;
        }
        $msg = [];
        if ($sent) $msg[] = "{$sent}건은 받는 고객을 찾아 바로 알림을 보냈어요";
        if ($hq) $msg[] = "{$hq}건은 본사가 확인해서 전달할게요";
        if ($box) $msg[] = "{$box}건은 계약이 끝난 고객 우편물이라 보관함으로 보냈어요";
        flash($msg ? implode('. ', $msg) . '.' : '올릴 사진을 선택하세요.', $msg ? 'ok' : 'err');
    }
    if (input('act') === 'mail_done' && !$isHq) {
        $m = row("SELECT * FROM mails WHERE id = ? AND branch_id IN ($in) AND request_status = 'requested'", [(int) input('id')]);
        if ($m) {
            $d = ['request_status' => 'done'];
            if ($m['request'] === 'scan' && ($f = save_upload($_FILES['scan'] ?? [], 'scans'))) $d['scan_file'] = $f;
            if ($m['request'] === 'scan' && empty($d['scan_file']) && !$m['scan_file']) { flash('스캔 요청은 스캔 파일(사진)을 올려야 완료돼요.', 'err'); redirect('/owner/mails.php'); }
            update('mails', $d, 'id = ?', [$m['id']]);
            flash('처리 완료로 바꿨어요. 고객 화면에도 바로 보여요.');
        }
    }
    redirect('/owner/mails.php');
}
$scans = rows('SELECT s.*, c.room_no, c.company_name, c.ceo_name FROM mail_scans s LEFT JOIN contracts c ON c.id = s.contract_id WHERE s.landlord_id = ? ORDER BY s.id DESC LIMIT 40', [$l['id']]);
$reqs = rows("SELECT m.*, c.company_name, c.ceo_name, c.room_no, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE m.branch_id IN ($in) AND m.request_status = 'requested' ORDER BY m.id", []);
$reqLabel = ['scan' => '스캔해서 보내기', 'forward' => '택배로 보내기', 'discard' => '폐기'];
$typeLabel = ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'];
$stLabel = ['registered' => ['고객에게 전달됨', 'green'], 'pending' => ['본사 확인 중', 'amber'], 'archived' => ['보관함 (계약 종료)', 'gray'], 'skipped' => ['본사에서 제외', 'gray']];
lo_head('우편물', 'mails', $l);
?>
<div class="mp-head"><h1>우편물</h1></div>
<section class="panel lo-upload" style="margin-top:0">
  <h2>도착한 우편물 사진 올리기</h2>
  <p class="hint">봉투 앞면(받는 사람·호수가 보이게)을 찍어 올려 주세요. 여러 장을 한 번에 올려도 돼요. 받는 고객을 찾으면 바로 카톡으로 알려드리고, 못 찾은 건 본사가 확인해서 전달해요.</p>
  <form method="post" enctype="multipart/form-data" class="filters" style="margin:12px 0 0"><?= csrf_field() ?><input type="hidden" name="act" value="upload">
    <label class="btn btn-line lo-file"><input type="file" name="photos[]" accept="image/*" capture="environment" multiple required> 사진 찍기 · 고르기</label>
    <button class="btn btn-navy">올리고 자동 전달</button>
  </form>
</section>
<section class="panel"><div class="panel-head"><h2>고객이 요청한 처리 <?= $reqs ? '<span class="badge badge-amber">' . count($reqs) . '</span>' : '' ?></h2></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>도착일</th><th>받는 고객</th><th>보낸 곳</th><th>요청</th><th>보낼 주소</th><th></th></tr></thead><tbody>
  <?php if (!$reqs): ?><tr><td colspan="6" class="empty">처리할 요청이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($reqs as $m): ?><tr><td><?= date_kr($m['created_at'], 'm.d') ?></td><td><?= e($m['bname']) ?> <b><?= e($m['room_no']) ?></b> <?= e($m['company_name'] ?: $m['ceo_name']) ?></td><td><?= e($m['sender']) ?> · <?= $typeLabel[$m['mail_type']] ?></td><td><b><?= e($reqLabel[$m['request']] ?? $m['request']) ?></b></td><td class="muted"><?= e((string) $m['forward_address']) ?></td>
    <td><form method="post" enctype="multipart/form-data" class="pt-inline"><?= csrf_field() ?><input type="hidden" name="act" value="mail_done"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><?php if ($m['request'] === 'scan'): ?><input class="inp" type="file" name="scan" accept=".pdf,image/*" aria-label="스캔 파일"><?php endif; ?><button class="btn btn-sm btn-navy">처리 완료</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel"><h2>올린 사진</h2>
  <div class="lo-scans"><?php if (!$scans): ?><div class="empty">아직 올린 사진이 없어요.</div><?php endif; ?>
  <?php foreach ($scans as $s): [$sl, $sc] = $stLabel[$s['status']] ?? [$s['status'], 'gray']; ?>
    <div class="lo-scan"><img src="<?= e($s['photo']) ?>" alt="" loading="lazy"><div><span class="badge badge-<?= $sc ?>"><?= e($sl) ?></span><b><?= $s['contract_id'] ? e($s['room_no'] . ' ' . mask_name($s['company_name'] ?: $s['ceo_name'])) : '받는 고객 확인 중' ?></b><small class="muted"><?= date_kr($s['created_at'], 'm.d H:i') ?><?= $s['sender'] ? ' · ' . e($s['sender']) : '' ?></small></div></div>
  <?php endforeach; ?></div>
</section>
<?php lo_foot(); ?>
