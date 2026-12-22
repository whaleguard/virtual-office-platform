<?php
/** 건물주 직접 가입 + 공간 등록 (공개) */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/landlord.php';
require dirname(__DIR__) . '/inc/owner_space_form.php';
$errors = [];
if (is_post()) {
    csrf_check();
    $d = ['name' => trim((string) input('name')), 'company_name' => trim((string) input('company_name')), 'biz_no' => preg_replace('/[^0-9-]/', '', (string) input('biz_no')),
        'phone' => trim((string) input('phone')), 'email' => strtolower(trim((string) input('email'))), 'password' => (string) input('password'), 'ref_code' => trim((string) input('ref_code'))];
    if ($d['name'] === '') $errors[] = '이름을 입력해 주세요.';
    if (!preg_match('/^0\d{8,10}$/', preg_replace('/\D/', '', $d['phone']))) $errors[] = '연락처를 정확히 입력해 주세요. 새 고객 서명 링크가 이 번호로 가요.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = '이메일을 정확히 입력해 주세요.';
    if (mb_strlen($d['password']) < 8) $errors[] = '비밀번호는 8자 이상으로 정해 주세요.';
    if (!input('terms')) $errors[] = '제휴 파트너 이용약관에 동의해 주세요.';
    if (!input('agree')) $errors[] = '개인정보 수집·이용에 동의해 주세요.';
    if (input('website') !== '') $errors[] = '잘못된 요청입니다.';
    $space = $errors ? null : owner_space_input();
    if (is_string($space)) { $errors[] = $space; $space = null; }
    if (!$errors && $space) {
        try {
            [$lid, $uid] = landlord_signup($d, $space);
            landlord_terms_agree((int) $lid);
            login_user($uid);
            flash('가입했어요. 공간을 확인하고 2영업일 안에 승인해 드릴게요. 승인되면 카톡으로 알려드려요.');
            redirect('/owner/');
        } catch (Throwable $e) { $errors[] = $e->getMessage(); }
    }
}
$share = (int) setting('landlord_default_share', '50');
page_head('건물주 공간 등록', '건물의 빈 공간을 비상주사무실 주소지로 등록하세요. 손님 모집과 계약은 본사가 합니다.');
?>
<section class="page-hero"><div class="wrap"><h1>건물주 공간 등록</h1><p>건물에 남는 공간이 있다면 비상주사무실 주소지로 등록해 보세요. 손님 모집, 계약, 결제는 본사가 하고 건물주님은 서명과 우편물 사진만 챙기시면 돼요.</p></div></section>
<section class="sec wrap pt-why" style="padding-top:56px">
  <div class="pt-why-grid">
    <div><b>건물주님이 하실 일</b><p>새 고객이 계약하면 카톡으로 오는 링크를 눌러 서명. 우편물이 오면 휴대폰으로 사진 찍어 올리기.</p></div>
    <div><b>본사가 하는 일</b><p>홈페이지에 공간 노출, 고객 모집·상담, 온라인 계약과 결제, 우편물 알림, 갱신과 만료 안내까지.</p></div>
    <div><b>정산</b><p>매달 고객 결제액에서 환불과 카드 수수료를 뺀 금액의 <?= $share ?>%를 본사가 건물주님 계좌로 보내드려요. 이번 달 매출은 다다음 달 <?= (int) setting('landlord_pay_day', '5') ?>일에 들어가요(30일 환불 기간 때문). 지점별 손님 수와 금액은 건물주 화면에서 언제든 볼 수 있어요.</p></div>
  </div>
  <ol class="pt-steps">
    <li><b>가입·공간 등록</b><span>아래 양식 작성</span></li>
    <li><b>본사 확인</b><span>2영업일 안에 승인</span></li>
    <li><b>사이트 공개</b><span>지점 찾기에 바로 노출</span></li>
    <li><b>고객 계약</b><span>계약마다 카톡 서명 링크</span></li>
    <li><b>매달 정산</b><span>본사가 바로 입금</span></li>
  </ol>
</section>
<section class="wrap" style="max-width:720px;padding-bottom:80px">
  <h2 class="h2" style="font-size:30px">가입하고 공간 등록하기</h2>
  <p class="hint">이미 가입하셨다면 <a class="link-u" href="/owner/login.php">건물주 로그인</a> 후 '내 공간'에서 추가할 수 있어요.</p>
  <form method="post" enctype="multipart/form-data" class="box" style="margin-top:16px">
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
    <h3 class="pt-form-h">건물주 정보</h3>
    <div class="row2">
      <div class="field"><label for="n">이름</label><input id="n" class="inp" name="name" value="<?= e(input('name')) ?>" required></div>
      <div class="field"><label for="ph">휴대폰 번호</label><input id="ph" class="inp" name="phone" inputmode="tel" value="<?= e(input('phone')) ?>" required></div>
    </div>
    <div class="row2">
      <div class="field"><label for="em">이메일 (로그인 아이디)</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email')) ?>" required></div>
      <div class="field"><label for="pw">비밀번호 (8자 이상)</label><input id="pw" class="inp" type="password" name="password" minlength="8" required autocomplete="new-password"></div>
    </div>
    <div class="row2">
      <div class="field"><label for="cn">법인·상호 (선택)</label><input id="cn" class="inp" name="company_name" value="<?= e(input('company_name')) ?>"></div>
      <div class="field"><label for="bz">사업자번호 (선택)</label><input id="bz" class="inp" name="biz_no" value="<?= e(input('biz_no')) ?>"></div>
    </div>
    <div class="field"><label for="rf">소개받은 지사 코드 (있으면)</label><input id="rf" class="inp" name="ref_code" value="<?= e(input('ref_code')) ?>" placeholder="예: CR"></div>
    <h3 class="pt-form-h">공간 정보</h3>
    <?= owner_space_fields() ?>
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <label class="chk"><input type="checkbox" name="terms" value="1"<?= input('terms') ? ' checked' : '' ?>> <a class="link-u" href="/owner/terms.php" target="_blank" rel="noopener">제휴 파트너 이용약관</a>을 읽었고 동의합니다. 가입 신청 후 본사가 승인하면 효력이 생겨요(약관 제5조).</label>
    <label class="chk"><input type="checkbox" name="agree" value="1"> 공간 확인과 정산을 위한 개인정보(이름·연락처·이메일·사업자 정보) 수집·이용에 동의합니다.</label>
    <button class="btn btn-navy btn-block" style="margin-top:12px">가입하고 공간 등록</button>
  </form>
</section>
<?php page_foot(); ?>
