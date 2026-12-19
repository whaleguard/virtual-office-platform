<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner();
$ids = partner_branch_ids((int) $p['id']); $in = in_ph($ids);

if (is_post()) {
    csrf_check();
    if (input('act') === 'mail_done') {
        $m = row("SELECT * FROM mails WHERE id = ? AND branch_id IN ($in) AND request_status = 'requested'", [(int) input('id'), ...$ids]);
        if ($m) {
            $d = ['request_status' => 'done'];
            if ($m['request'] === 'scan' && ($f = save_upload($_FILES['scan'] ?? [], 'scan'))) $d['scan_file'] = $f;
            if ($m['request'] === 'scan' && empty($d['scan_file']) && !$m['scan_file']) { flash('스캔 요청은 스캔 파일을 올려야 완료돼요.', 'err'); redirect('/partner/mails.php'); }
            update('mails', $d, 'id = ?', [$m['id']]);
            flash('처리 완료로 바꿨어요. 고객 화면에도 바로 반영돼요.');
        }
    }
    if (input('act') === 'insp') {
        $i = row("SELECT i.* FROM inspections i JOIN contracts c ON c.id = i.contract_id WHERE i.id = ? AND c.branch_id IN ($in)", [(int) input('id'), ...$ids]);
        if ($i && in_array(input('status'), ['confirmed', 'done'], true)) { update('inspections', ['status' => input('status')], 'id = ?', [$i['id']]); flash('실사 상태를 바꿨어요.'); }
    }
    redirect('/partner/mails.php');
}
$reqs = rows("SELECT m.*, c.company_name, c.ceo_name, c.room_no, b.name bname FROM mails m JOIN contracts c ON c.id = m.contract_id JOIN branches b ON b.id = m.branch_id WHERE m.branch_id IN ($in) AND m.request_status = 'requested' ORDER BY m.id", $ids);
$recent = rows("SELECT m.*, c.company_name, c.ceo_name, c.room_no FROM mails m JOIN contracts c ON c.id = m.contract_id WHERE m.branch_id IN ($in) ORDER BY m.id DESC LIMIT 20", $ids);
$insp = rows("SELECT i.*, c.company_name, c.ceo_name, c.room_no, b.name bname FROM inspections i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE c.branch_id IN ($in) AND i.visit_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) ORDER BY i.visit_date, i.visit_time", $ids);
$reqLabel = ['scan' => '스캔해서 보내기', 'forward' => '택배로 보내기', 'discard' => '폐기'];
$typeLabel = ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'];
pt_head('우편물·실사', 'mails', $p);
?>
<div class="mp-head"><h1>우편물·실사</h1></div>
<p class="hint" style="margin-top:-8px">도착한 우편물 등록(사진 촬영 → 고객 자동 알림)은 본사 우편물 화면과 같은 방식으로 지사에서도 할 수 있게 연결됩니다. 여기서는 고객 요청 처리와 실사 대응을 해요.</p>
<section class="panel"><div class="panel-head"><h2>고객이 요청한 처리 <?= $reqs ? '<span class="badge badge-amber">' . count($reqs) . '</span>' : '' ?></h2></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>도착일</th><th>받는 고객</th><th>보낸 곳</th><th>요청</th><th>보낼 주소</th><th></th></tr></thead><tbody>
  <?php if (!$reqs): ?><tr><td colspan="6" class="empty">처리할 요청이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($reqs as $m): ?><tr><td><?= date_kr($m['created_at'], 'm.d') ?></td><td><?= e($m['bname']) ?> <b><?= e($m['room_no']) ?></b> <?= e($m['company_name'] ?: $m['ceo_name']) ?></td><td><?= e($m['sender']) ?> · <?= $typeLabel[$m['mail_type']] ?></td><td><b><?= e($reqLabel[$m['request']] ?? $m['request']) ?></b></td><td class="muted"><?= e((string) $m['forward_address']) ?></td>
    <td><form method="post" enctype="multipart/form-data" class="pt-inline"><?= csrf_field() ?><input type="hidden" name="act" value="mail_done"><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><?php if ($m['request'] === 'scan'): ?><input class="inp" type="file" name="scan" accept=".pdf,image/*" aria-label="스캔 파일"><?php endif; ?><button class="btn btn-sm btn-navy">처리 완료</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel" id="insp"><h2>세무서 실사 일정</h2>
  <div class="tbl-wrap" style="margin-top:8px"><table class="tbl"><thead><tr><th>날짜</th><th>고객</th><th>세무서·담당</th><th>메모</th><th>상태</th><th></th></tr></thead><tbody>
  <?php if (!$insp): ?><tr><td colspan="6" class="empty">예정된 실사가 없어요.</td></tr><?php endif; ?>
  <?php foreach ($insp as $i): ?><tr><td><?= date_kr($i['visit_date'], 'm.d') ?> <?= e($i['visit_time']) ?></td><td><?= e($i['bname']) ?> <b><?= e($i['room_no']) ?></b> <?= e($i['company_name'] ?: $i['ceo_name']) ?></td><td><?= e($i['tax_office']) ?> <?= e($i['officer']) ?></td><td class="muted"><?= e($i['memo']) ?></td><td><?= badge($i['status']) ?></td>
    <td><?php if (in_array($i['status'], ['requested', 'confirmed'], true)): ?><form method="post" class="pt-inline"><?= csrf_field() ?><input type="hidden" name="act" value="insp"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><?php if ($i['status'] === 'requested'): ?><button class="btn btn-sm btn-line" name="status" value="confirmed">일정 확인</button><?php else: ?><button class="btn btn-sm btn-navy" name="status" value="done">실사 완료</button><?php endif; ?></form><?php endif; ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<section class="panel"><h2>최근 도착 우편물</h2>
  <div class="tbl-wrap" style="margin-top:8px"><table class="tbl"><thead><tr><th>도착일</th><th>호수</th><th>받는 고객</th><th>보낸 곳</th><th>종류</th><th>고객 확인</th></tr></thead><tbody>
  <?php if (!$recent): ?><tr><td colspan="6" class="empty">아직 등록된 우편물이 없어요.</td></tr><?php endif; ?>
  <?php foreach ($recent as $m): ?><tr><td><?= date_kr($m['created_at'], 'm.d H:i') ?></td><td><?= e($m['room_no']) ?></td><td><?= e($m['company_name'] ?: $m['ceo_name']) ?></td><td><?= e($m['sender']) ?></td><td><?= $typeLabel[$m['mail_type']] ?></td><td><?= $m['is_read'] ? '읽음' : '<span class="muted">안 읽음</span>' ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php pt_foot(); ?>
