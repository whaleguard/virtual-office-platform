<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
page_head('공유오피스', '매일 일할 자리가 필요하다면 공유오피스를 문의하세요.');
?>
<section class="page-hero"><div class="wrap"><h1>공유오피스</h1><p>주소와 함께 매일 일할 자리도 필요할 때.</p></div></section>
<section class="sec wrap" style="padding-top:64px">
  <div class="compare">
    <div class="compare-l"><img src="/assets/img/lounge.jpg" alt="공유오피스 라운지" style="width:100%;height:420px;object-fit:cover;border-radius:16px"></div>
    <div class="compare-r" style="overflow:visible">
      <h2 class="h2" style="margin-top:0">팀이 함께 일하는 공간</h2>
      <ul style="line-height:2.2;font-size:16px;padding-left:18px;margin-top:20px"><li>1인석부터 팀 전용 오피스까지</li><li>회의실·라운지·사무 집기 포함</li><li>사업자등록 주소 동시 제공</li><li>월 단위 유연 계약</li></ul>
      <p class="lead">지점별 좌석 현황과 가격은 상담으로 안내해 드립니다.</p>
      <div style="display:flex;gap:10px;margin-top:24px;flex-wrap:wrap"><a class="btn btn-navy btn-lg" href="/inquiry.php?type=general&subject=공유오피스">공유오피스 상담</a><a class="btn btn-line btn-lg" href="/branches.php">지점 보기</a></div>
    </div>
  </div>
</section>
<?php page_foot(); ?>
