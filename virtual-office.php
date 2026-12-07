<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
page_head('비상주사무실 가이드', '비상주사무실의 개념과 장점, 받을 수 있는 서비스를 안내합니다.', ['head' => '<style>.cta{--cta-img:url(/assets/img/cta.jpg)}</style>']);
?>
<section class="page-hero"><div class="wrap"><h1>비상주사무실이란?</h1><p>출근하지 않고, 사업자등록에 필요한 주소와 우편물 수령만 이용하는 서비스입니다.</p></div></section>
<section class="sec wrap" style="padding-top:64px">
  <div class="grid4" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <div class="box"><h3 style="font-size:19px">보증금·임대료 부담이 줄어요</h3><p class="muted">사무 공간을 따로 빌리지 않으니까요.</p></div>
    <div class="box"><h3 style="font-size:19px">집 주소를 공개하지 않아도 돼요</h3><p class="muted">사업자 정보에는 사무실 주소가 올라가요.</p></div>
    <div class="box"><h3 style="font-size:19px">어디서 일하든 상관없어요</h3><p class="muted">집, 카페, 외근지에서 그대로 일하면 돼요.</p></div>
  </div>
</section>
<section class="sec wrap">
  <div class="eyebrow">Services</div><h2 class="h2">계약하면 받는 서비스</h2>
  <div class="grid3">
    <?php foreach ([['addr', '사업자등록 주소 제공', '개인사업자와 법인 모두 쓸 수 있는 주소와 임대차계약서를 드려요.'], ['sign', '온라인 전자계약', '방문 없이 PC나 휴대폰에서 계약해요.'], ['mail', '우편물 도착 알림', '우편물을 대신 받고 카카오 알림톡으로 알려 드려요. 스캔·착불 발송도 요청할 수 있어요.'], ['tax', '세무서 실사 대응', '마이페이지에서 방문 일정을 간편하게 예약해요.'], ['refund', '반려 시 환불', '사업자등록 반려 시 100% 환불해 드려요.'], ['meet', '회의실 이용', '회의실이 있는 지점에서 거래처 미팅을 할 수 있어요.']] as $i => [$img, $t, $d]): ?>
      <article class="card"><img src="/assets/img/<?= $img ?>.jpg" alt="" loading="lazy"><div class="card-b"><div class="card-no"><?= sprintf('%02d', $i + 1) ?></div><h3><?= $t ?></h3><p><?= $d ?></p></div></article>
    <?php endforeach; ?>
  </div>
</section>
<section class="sec wrap"><div class="cta"><div><h2>2분이면 계약이 끝납니다</h2><p>아직 사업자가 없어도 계약할 수 있어요.</p></div><a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기</a></div></section>
<?php page_foot(); ?>
