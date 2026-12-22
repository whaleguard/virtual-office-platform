<?php
/** 제휴 파트너 이용약관: 누구나 볼 수 있고, 로그인한 건물주는 여기서 동의 */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$html = preg_replace('#<h2>제(\d+)조#u', '<h2 id="t$1">제$1조', md_lite(partner_terms_text()));
$u = user();
if ($u && $u['role'] === 'landlord') {
    $l = require_landlord();
    if (is_post()) {
        csrf_check();
        if (input('terms')) { landlord_terms_agree((int) $l['id']); flash('약관 동의를 저장했어요.'); redirect('/owner/'); }
        flash('동의 칸에 체크해 주세요.', 'err'); redirect('/owner/terms.php');
    }
    lo_head('제휴 파트너 이용약관', 'terms', $l);
    $ok = landlord_terms_ok($l);
    ?>
<div class="mp-head"><h1>제휴 파트너 이용약관</h1></div>
<p class="hint" style="margin-top:-8px"><?= $ok ? date_kr($l['terms_agreed_at'], 'Y.m.d H:i') . '에 동의하셨어요.' : '아래 약관을 읽고 동의해 주세요.' ?></p>
<section class="panel"><div class="prose lo-terms"><?= $html ?></div>
<?php if (!$ok): ?><form method="post" style="margin-top:20px;border-top:1px solid var(--line);padding-top:16px"><?= csrf_field() ?>
  <label class="chk"><input type="checkbox" name="terms" value="1" required> 제휴 파트너 이용약관을 모두 읽었고 동의합니다.</label>
  <button class="btn btn-navy" style="margin-top:10px">동의하기</button></form><?php endif; ?>
</section>
<?php lo_foot(); exit;
}
require dirname(__DIR__) . '/inc/layout.php';
page_head('제휴 파트너 이용약관', '굿파트너스페이스에 공간을 등록하는 건물주(파트너)와 회사 사이의 약관입니다.');
?>
<section class="page-hero"><div class="wrap"><h1>제휴 파트너 이용약관</h1><p>공간을 등록하는 건물주(파트너)와 회사 사이의 약관이에요. <a class="link-u" href="/owner/join.php">공간 등록하러 가기</a></p></div></section>
<div class="prose"><?= $html ?></div>
<?php page_foot(); ?>
