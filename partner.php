<?php
/** 지사 모집 · 가입 신청 (공개) */
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$errors = []; $done = input('done') === '1';
if (is_post()) {
    csrf_check();
    $d = [
        'company_name' => trim((string) input('company_name')), 'ceo_name' => trim((string) input('ceo_name')), 'biz_no' => preg_replace('/[^0-9-]/', '', (string) input('biz_no')),
        'phone' => trim((string) input('phone')), 'email' => strtolower(trim((string) input('email'))), 'region' => (string) input('region'),
        'space_address' => trim((string) input('space_address')), 'space_detail' => trim((string) input('space_detail')),
        'space_type' => in_array(input('space_type'), ['owned', 'lease', 'sublease'], true) ? input('space_type') : 'lease',
        'room_count' => max(0, (int) input('room_count')), 'has_meeting_room' => input('has_meeting_room') ? 1 : 0, 'message' => trim((string) input('message')),
    ];
    if ($d['company_name'] === '' || $d['ceo_name'] === '') $errors[] = '상호와 대표자명을 입력해 주세요.';
    if (!preg_match('/^0\d{8,10}$/', preg_replace('/\D/', '', $d['phone']))) $errors[] = '연락처를 정확히 입력해 주세요.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = '이메일을 정확히 입력해 주세요. 승인되면 이 주소로 지사 계정이 만들어져요.';
    if (!in_array($d['region'], regions(), true) || $d['space_address'] === '') $errors[] = '운영할 공간의 지역과 주소를 입력해 주세요.';
    if (!input('agree')) $errors[] = '개인정보 수집·이용에 동의해 주세요.';
    if (input('website') !== '') $errors[] = '잘못된 요청입니다.';
    if (!$errors) {
        $d['biz_file'] = save_upload($_FILES['biz_file'] ?? [], 'partner');
        $d['lease_file'] = save_upload($_FILES['lease_file'] ?? [], 'partner');
        $id = insert('partner_applications', $d);
        alimtalk('partner_apply', $d['phone'], ['대표자명' => $d['ceo_name'], '지사명' => $d['company_name']], null, "[" . brand() . "] {$d['company_name']} 지사 신청이 접수됐어요. 서류 확인 후 2영업일 안에 연락드릴게요.");
        if ($hq = setting('partner_notify_phone')) alimtalk('partner_new', $hq, ['지사명' => $d['company_name'], '지역' => $d['region']], null, "[지사 신청] {$d['region']} {$d['company_name']} ({$d['ceo_name']}) · 관리자 › 지사 관리에서 확인");
        redirect('/partner.php?done=1');
    }
}
$fee = rtrim(rtrim(number_format((float) setting('partner_default_fee', '30'), 2), '0'), '.');
page_head('지사 모집', '빈 사무실·공간을 비상주사무실 지점으로 운영해 보세요. 계약·결제·고객 응대는 본사 시스템이 맡습니다.');
?>
<section class="page-hero"><div class="wrap"><h1>지사 모집</h1><p>사무실 한편이 비어 있다면, 그 주소로 비상주 고객을 받아 보세요. 계약과 결제, 고객 응대는 본사 시스템이 알아서 합니다.</p></div></section>

<section class="sec wrap pt-why" style="padding-top:56px">
  <div class="pt-why-grid">
    <div><b>지사가 하는 일</b><p>주소지 사용 승낙, 도착한 우편물 사진 찍어 올리기, 세무서 실사 오면 안내하기. 이게 전부예요.</p></div>
    <div><b>본사가 하는 일</b><p>홈페이지 노출, 온라인 계약서·전자서명, 카드·계좌 결제, 우편물 알림톡, 갱신 결제와 만료 안내까지.</p></div>
    <div><b>정산</b><p>결제액에서 결제 수수료와 본사 수수료(기본 <?= e($fee) ?>%)를 뺀 금액을 매달 <?= (int) setting('partner_pay_day', '10') ?>일에 보내드려요. 정산서는 지사 화면에서 건별로 볼 수 있어요.</p></div>
  </div>
  <ol class="pt-steps">
    <li><b>신청</b><span>아래 양식 작성</span></li>
    <li><b>검토</b><span>2영업일 안에 연락</span></li>
    <li><b>승인</b><span>지사 계정이 바로 만들어져요</span></li>
    <li><b>계약서 서명</b><span>지사 화면에서 온라인으로</span></li>
    <li><b>지점 공개</b><span>서명 즉시 사이트에 노출</span></li>
  </ol>
</section>

<section class="wrap" style="max-width:720px;padding-bottom:80px" id="apply">
  <h2 class="h2" style="font-size:30px">지사 가입 신청</h2>
  <?php if ($done): ?>
    <div class="box" style="margin-top:20px"><b>신청이 접수됐어요.</b><p style="margin:8px 0 0">서류를 확인하고 2영업일 안에 남겨 주신 연락처로 연락드릴게요. 승인되면 지사 계정 비밀번호를 정하는 링크가 카카오톡과 메일로 갑니다.</p></div>
  <?php else: ?>
  <form method="post" enctype="multipart/form-data" class="box" style="margin-top:20px">
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
    <div class="row2">
      <div class="field"><label for="cn">상호 (사업자명)</label><input id="cn" class="inp" name="company_name" value="<?= e(input('company_name')) ?>" required></div>
      <div class="field"><label for="ce">대표자명</label><input id="ce" class="inp" name="ceo_name" value="<?= e(input('ceo_name')) ?>" required></div>
    </div>
    <div class="row2">
      <div class="field"><label for="bn">사업자등록번호</label><input id="bn" class="inp" name="biz_no" inputmode="numeric" placeholder="000-00-00000" value="<?= e(input('biz_no')) ?>"></div>
      <div class="field"><label for="ph">연락처</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e(input('phone')) ?>" required></div>
    </div>
    <div class="field"><label for="em">이메일 (지사 계정 아이디가 돼요)</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email')) ?>" required></div>
    <div class="row2">
      <div class="field"><label for="rg">지역</label><select id="rg" class="inp" name="region" required><option value="">선택</option><?php foreach (regions() as $r): ?><option <?= input('region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="st">공간 형태</label><select id="st" class="inp" name="space_type"><option value="lease">임차</option><option value="owned">자가</option><option value="sublease">전대 (임대인 동의 필요)</option></select></div>
    </div>
    <div class="field"><label for="ad">공간 주소</label><input id="ad" class="inp" name="space_address" placeholder="도로명 주소" value="<?= e(input('space_address')) ?>" required></div>
    <div class="row2">
      <div class="field"><label for="dt">상세 주소</label><input id="dt" class="inp" name="space_detail" placeholder="예: 3층 302호" value="<?= e(input('space_detail')) ?>"></div>
      <div class="field"><label for="rc">받을 수 있는 업체 수 (대략)</label><input id="rc" class="inp" type="number" min="0" name="room_count" value="<?= e(input('room_count')) ?>"></div>
    </div>
    <label class="chk"><input type="checkbox" name="has_meeting_room" value="1" <?= input('has_meeting_room') ? 'checked' : '' ?>> 고객이 쓸 수 있는 회의실이 있어요</label>
    <div class="row2">
      <div class="field"><label for="f1">사업자등록증 (선택)</label><input id="f1" class="inp" type="file" name="biz_file" accept=".pdf,image/*"></div>
      <div class="field"><label for="f2">임대차계약서 (선택)</label><input id="f2" class="inp" type="file" name="lease_file" accept=".pdf,image/*"></div>
    </div>
    <div class="field"><label for="ms">남기실 말씀 (선택)</label><textarea id="ms" class="inp" name="message" placeholder="운영 중인 업종, 상주 인원, 우편물 받을 수 있는 시간 등"><?= e(input('message')) ?></textarea></div>
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <label class="chk"><input type="checkbox" name="agree" value="1"> 지사 심사와 계약을 위한 개인정보(이름·연락처·이메일·사업자 정보) 수집·이용에 동의합니다. 승인되지 않으면 1년 뒤 파기합니다.</label>
    <button class="btn btn-navy btn-block" style="margin-top:12px">신청하기</button>
  </form>
  <?php endif; ?>
</section>
<?php page_foot(); ?>
