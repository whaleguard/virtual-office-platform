<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$types = ['industry' => '업종 상담', 'enterprise' => '기업 견적 (10개 이상)', 'partnership' => '제휴 문의', 'general' => '일반 문의'];
$type = array_key_exists(input('type'), $types) ? input('type') : 'general';
$u = user(); $errors = [];
if (is_post()) {
    csrf_check();
    $d = ['type' => $type, 'name' => input('name'), 'phone' => input('phone'), 'email' => input('email'), 'body' => input('body')];
    if ($d['name'] === '') $errors[] = '이름을 입력해 주세요.';
    if (!preg_match('/^0\d{8,10}$/', preg_replace('/\D/', '', $d['phone']))) $errors[] = '연락처를 정확히 입력해 주세요.';
    if (mb_strlen($d['body']) < 5) $errors[] = '문의 내용을 입력해 주세요.';
    if (!input('agree')) $errors[] = '개인정보 수집·이용에 동의해 주세요.';
    if (input('website') !== '') $errors[] = '잘못된 요청입니다.'; // honeypot
    if (!$errors) {
        $d['user_id'] = $u['id'] ?? null;
        insert('inquiries', $d);
        notify_hq('inquiry_new', ['유형' => $types[$type], '이름' => $d['name'], '연락처' => $d['phone']], "[{$types[$type]}] {$d['name']} {$d['phone']} · 관리자 › 문의에서 확인");
        flash('문의가 접수되었어요. 영업일 기준 1일 이내 연락드릴게요.');
        redirect('/inquiry.php?type=' . $type);
    }
}
page_head($types[$type]);
?>
<section class="wrap" style="max-width:640px;padding-top:56px">
  <h1 class="h2" style="margin:0"><?= e($types[$type]) ?></h1>
  <p class="lead">남겨 주신 연락처로 담당자가 직접 안내해 드립니다. 고객센터 <?= e(setting('company_phone')) ?></p>
  <div class="tabs"><?php foreach ($types as $k => $v): ?><a class="<?= $k === $type ? 'on' : '' ?>" href="?type=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></div>
  <form method="post" class="box" style="margin-top:20px">
    <?= csrf_field() ?>
    <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
    <div class="row2">
      <div class="field"><label for="n">이름</label><input id="n" class="inp" name="name" value="<?= e(input('name', $u['name'] ?? '')) ?>" required></div>
      <div class="field"><label for="p">연락처</label><input id="p" class="inp" name="phone" inputmode="tel" value="<?= e(input('phone', $u['phone'] ?? '')) ?>" required></div>
    </div>
    <div class="field"><label for="em">이메일 (선택)</label><input id="em" class="inp" type="email" name="email" value="<?= e(input('email', $u['email'] ?? '')) ?>"></div>
    <div class="field"><label for="b">문의 내용</label><textarea id="b" class="inp" name="body" required placeholder="<?= $type === 'industry' ? '업종과 판매 품목, 인허가 여부 등을 적어 주세요' : ($type === 'enterprise' ? '필요한 지점 수·지역·희망 시작일을 적어 주세요' : '') ?>"><?= e(input('body', input('subject') ? '[' . input('subject') . '] ' : '')) ?></textarea></div>
    <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
    <label class="chk"><input type="checkbox" name="agree" value="1"> 상담을 위한 개인정보(이름·연락처·이메일) 수집·이용에 동의합니다. 상담 완료 후 1년간 보관됩니다.</label>
    <button class="btn btn-navy btn-block" style="margin-top:12px">문의 접수</button>
  </form>
</section>
<?php page_foot(); ?>
