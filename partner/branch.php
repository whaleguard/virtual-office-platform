<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner();
$list = rows('SELECT * FROM branches WHERE partner_id = ? ORDER BY id', [$p['id']]);
if (is_post()) {
    csrf_check();
    $b = row('SELECT * FROM branches WHERE id = ? AND partner_id = ?', [(int) input('id'), $p['id']]);
    if ($b) {
        $d = ['address_detail' => trim((string) input('address_detail')), 'description' => trim((string) input('description')), 'has_meeting_room' => input('has_meeting_room') ? 1 : 0];
        if ($img = save_upload($_FILES['image'] ?? [], 'branch', ['jpg', 'jpeg', 'png', 'webp'])) $d['image'] = $img;
        update('branches', $d, 'id = ?', [$b['id']]);
        flash('지점 정보를 저장했어요. 사이트에 바로 반영돼요.');
    }
    redirect('/partner/branch.php');
}
pt_head('지점 정보', 'branch', $p);
?>
<div class="mp-head"><h1>지점 정보</h1></div>
<p class="hint" style="margin-top:-8px">사진과 소개 문구는 지점 찾기 화면에 그대로 나가요. 주소·가격 변경은 계약서와 정산에 걸려 있어서 본사에 요청해 주세요.</p>
<?php foreach ($list as $b): ?>
<section class="panel">
  <div class="panel-head"><h2><?= e($b['name']) ?></h2><?= $b['active'] ? '<span class="badge badge-green">사이트 노출중</span>' : '<span class="badge badge-gray">비공개 · 계약서 서명 후 공개</span>' ?></div>
  <form method="post" enctype="multipart/form-data" class="ad-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
    <div class="field"><label>주소</label><div><?= e($b['address']) ?></div></div>
    <div class="field"><label for="dt<?= (int) $b['id'] ?>">상세 주소 (층·호)</label><input id="dt<?= (int) $b['id'] ?>" class="inp" name="address_detail" value="<?= e($b['address_detail']) ?>"></div>
    <div class="field"><label>호수 접두어</label><div><?= e($b['room_prefix']) ?> (예: <?= e($b['room_prefix']) ?>-001)</div></div>
    <div class="field"><label>가격 (VAT 포함)</label><div>개인 연 <?= won($b['price_personal_year']) ?> · 법인 연 <?= won($b['price_corp_year']) ?> · 개인 월 <?= won($b['price_personal_month']) ?> · 법인 월 <?= won($b['price_corp_month']) ?></div></div>
    <div class="field"><label for="ds<?= (int) $b['id'] ?>">소개 문구</label><textarea id="ds<?= (int) $b['id'] ?>" class="inp" name="description" placeholder="예: 초량역 1번 출구 3분. 평일 9시~6시 상주, 등기 대리 수령 가능."><?= e((string) $b['description']) ?></textarea></div>
    <div class="field"><label for="im<?= (int) $b['id'] ?>">지점 사진</label><div><?php if ($b['image']): ?><img src="<?= e($b['image']) ?>" alt="" style="max-width:220px;border-radius:12px;display:block;margin-bottom:8px"><?php endif; ?><input id="im<?= (int) $b['id'] ?>" class="inp" type="file" name="image" accept="image/*"></div></div>
    <label class="chk"><input type="checkbox" name="has_meeting_room" value="1" <?= $b['has_meeting_room'] ? 'checked' : '' ?>> 고객이 쓸 수 있는 회의실 있음</label>
    <button class="btn btn-navy">저장</button>
  </form>
</section>
<?php endforeach; ?>
<?php pt_foot(); ?>
