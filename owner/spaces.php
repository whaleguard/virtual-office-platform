<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
require dirname(__DIR__) . '/inc/owner_space_form.php';
$l = require_landlord();
$isHq = $l['_viewer']['role'] !== 'landlord';
if (is_post() && !$isHq) {
    csrf_check();
    if (input('act') === 'add') {
        $sp = owner_space_input();
        if (is_string($sp)) flash($sp, 'err');
        else { landlord_add_space((int) $l['id'], $sp); if ($hq = setting('partner_notify_phone')) alimtalk('landlord_space_new', $hq, ['건물주명' => $l['name'], '주소' => $sp['address']], null, "[공간 등록] {$l['name']} · {$sp['address']}"); flash('공간을 등록했어요. 본사가 확인하고 승인하면 사이트에 공개돼요.'); }
    }
    if (input('act') === 'edit') {
        $b = row('SELECT * FROM branches WHERE id = ? AND landlord_id = ?', [(int) input('id'), $l['id']]);
        if ($b) {
            $d = ['address_detail' => trim((string) input('address_detail')), 'description' => trim((string) input('description')), 'has_meeting_room' => input('has_meeting_room') ? 1 : 0, 'capacity' => ((int) input('capacity')) ?: null];
            if ($img = save_upload($_FILES['image'] ?? [], 'branch', ['jpg', 'jpeg', 'png', 'webp'])) $d['image'] = $img;
            update('branches', $d, 'id = ?', [$b['id']]);
            flash('저장했어요.');
        }
    }
    redirect('/owner/spaces.php');
}
$list = landlord_branches((int) $l['id']);
$rv = ['approved' => ['사이트 공개중', 'green'], 'pending' => ['본사 확인 중', 'amber'], 'rejected' => ['승인 안 됨', 'red']];
lo_head('내 공간', 'spaces', $l);
?>
<div class="mp-head"><h1>내 공간</h1></div>
<p class="hint" style="margin-top:-8px">사진과 소개 문구는 사이트 '지점 찾기'에 그대로 나가요. 주소·가격은 계약서와 정산에 걸려 있어 본사에서 바꿔요.</p>
<?php foreach ($list as $b): [$rl, $rc] = $rv[$b['review_status']]; ?>
<section class="panel">
  <div class="panel-head"><h2><?= e($b['name']) ?></h2><span class="badge badge-<?= $rc ?>"><?= $rl ?></span></div>
  <?php if ($b['review_status'] === 'rejected'): ?><p class="err">사유: <?= e($b['review_note']) ?></p><?php endif; ?>
  <form method="post" enctype="multipart/form-data" class="ad-form"><?= csrf_field() ?><input type="hidden" name="act" value="edit"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
    <div class="field"><label>주소</label><div><?= e($b['address']) ?></div></div>
    <div class="field"><label for="dt<?= (int) $b['id'] ?>">상세 주소</label><input id="dt<?= (int) $b['id'] ?>" class="inp" name="address_detail" value="<?= e($b['address_detail']) ?>"></div>
    <div class="field"><label for="cp<?= (int) $b['id'] ?>">받을 수 있는 업체 수</label><input id="cp<?= (int) $b['id'] ?>" class="inp" type="number" min="0" name="capacity" value="<?= e((string) $b['capacity']) ?>"></div>
    <?php if ($b['review_status'] === 'approved'): ?><div class="field"><label>호수 · 가격</label><div><?= e($b['room_prefix']) ?>-001부터 · 개인 연 <?= won($b['price_personal_year']) ?> · 법인 연 <?= won($b['price_corp_year']) ?></div></div><?php endif; ?>
    <div class="field"><label for="ds<?= (int) $b['id'] ?>">소개 문구</label><textarea id="ds<?= (int) $b['id'] ?>" class="inp" name="description"><?= e((string) $b['description']) ?></textarea></div>
    <div class="field"><label for="im<?= (int) $b['id'] ?>">공간 사진</label><div><?php if ($b['image']): ?><img src="<?= e($b['image']) ?>" alt="" style="max-width:220px;border-radius:12px;display:block;margin-bottom:8px"><?php endif; ?><input id="im<?= (int) $b['id'] ?>" class="inp" type="file" name="image" accept="image/*"></div></div>
    <label class="chk"><input type="checkbox" name="has_meeting_room" value="1" <?= $b['has_meeting_room'] ? 'checked' : '' ?>> 고객이 쓸 수 있는 회의실 있음</label>
    <button class="btn btn-navy">저장</button>
  </form>
</section>
<?php endforeach; ?>
<details class="panel" <?= $list ? '' : 'open' ?>><summary style="cursor:pointer;font-weight:700;font-size:18px">+ 공간 추가 등록</summary>
  <form method="post" enctype="multipart/form-data" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="act" value="add"><?= owner_space_fields() ?><button class="btn btn-navy" style="margin-top:8px">등록 신청</button></form>
</details>
<?php lo_foot(); ?>
