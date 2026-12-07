<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

$branchCount = (int) val('SELECT COUNT(*) FROM branches WHERE active = 1');
$minP = row('SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1') ?: ['py' => 240000, 'cy' => 396000, 'pm' => 40000, 'cm' => 55000];
$pyM = (int) round($minP['py'] / 12); $cyM = (int) round($minP['cy'] / 12);
$featured = rows('SELECT * FROM faqs WHERE featured = 1 ORDER BY sort LIMIT 5');
$faqs = rows('SELECT * FROM faqs ORDER BY sort LIMIT 13');
$reviews = rows('SELECT * FROM reviews WHERE active = 1 ORDER BY sort LIMIT 6');
$affiliates = rows('SELECT * FROM affiliates WHERE status = "active" ORDER BY sort LIMIT 6');
$byRegion = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) $byRegion[$b['region']][] = $b;
$firstRegion = array_key_first($byRegion) ?: '서울';

page_head('', '', ['head' => '<style>.hero{--hero-img:url(/assets/img/hero.jpg)}.reviews{--rev-img:url(/assets/img/lounge.jpg)}.cta{--cta-img:url(/assets/img/cta.jpg)}</style>']);
?>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-txt">
      <div class="pill"><span>사업자 주소 임대</span><span>·</span><span>전국 <?= e(setting('stat_branches')) ?> 지점</span><span>·</span><span>누적 계약 <?= e(setting('stat_contracts')) ?></span></div>
      <h1>집 주소 대신 쓰는<br>사업자 주소,<br><em>월 <?= number_format($pyM) ?>원부터</em></h1>
      <p>보증금 없이, 방문 없이. 전국 지점 중 원하는 주소를 골라 24시간 온라인으로 바로 계약하세요.</p>
      <div class="hero-btns">
        <a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기 →</a>
        <a class="btn btn-ghost btn-lg" href="#branches">내 주변 지점 보기</a>
      </div>
    </div>
    <form class="check-card" data-industry-check>
      <h2>내 업종도 될까요?</h2>
      <p class="muted">업종명을 입력하면 등록 가능 여부를 바로 알려 드려요.</p>
      <label class="lbl" for="biz-q">업종명</label>
      <div style="display:flex;gap:8px;margin-top:8px">
        <input id="biz-q" class="inp" type="text" placeholder="예) 온라인 쇼핑몰, IT 개발" autocomplete="off">
        <button class="btn btn-navy" type="submit">확인</button>
      </div>
      <div class="chips"><button type="button" class="chip">스마트스토어</button><button type="button" class="chip">소프트웨어</button><button type="button" class="chip">컨설팅</button><button type="button" class="chip">건강기능식품</button></div>
      <div class="check-result" role="status" aria-live="polite"></div>
      <div class="check-foot">반려 시 <b style="color:var(--gold-d)">100% 환불</b> · 보증금 0원 · VAT 포함가</div>
    </form>
  </div>
</section>

<section class="stats">
  <div class="wrap stats-in">
    <div><div class="stat-l">누적 계약</div><div class="stat-v"><?= e(setting('stat_contracts')) ?></div></div>
    <div><div class="stat-l">전국 운영 지점</div><div class="stat-v"><?= e(setting('stat_branches')) ?></div></div>
    <div><div class="stat-l">재계약률</div><div class="stat-v"><?= e(setting('stat_renewal')) ?></div></div>
    <div><div class="stat-l">결제 후 계약서 발급</div><div class="stat-v">평균 <?= e(setting('stat_issue_time')) ?></div></div>
  </div>
</section>

<?php if ($featured): ?>
<section class="sec wrap">
  <div class="sec-head"><div><div class="eyebrow">Before you sign</div><h2 class="h2">계약 전 가장 많이 묻는 질문</h2></div><a class="link-u" href="/faq.php">다른 질문 모두 보기 →</a></div>
  <div class="qa-list">
    <?php foreach ($featured as $i => $f): ?>
      <div class="qa"><div class="n">Q</div><div><h3><?= e($f['q']) ?></h3><p><?= e(mb_strimwidth($f['a'], 0, 120, '…')) ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="sec wrap">
  <div class="compare">
    <div class="compare-l">
      <div class="eyebrow">Why virtual office</div>
      <h2 class="h2">왜 집 주소 말고<br>사업자 주소일까요?</h2>
      <p class="lead">통신판매업은 판매자 정보에 사업장 주소가 그대로 공개됩니다. 비상주사무실은 출근 없이 주소와 우편물 수령만 이용하는 합법적인 임대 서비스예요.</p>
      <img src="/assets/img/team.jpg" alt="회의 중인 대표들" style="width:100%;height:240px;object-fit:cover;border-radius:16px;margin-top:32px" loading="lazy">
    </div>
    <div class="compare-r">
      <table class="ctable">
        <thead><tr><th style="width:26%">항목</th><th>집 주소로 등록</th><th class="hl"><?= e(brand()) ?> 비상주</th></tr></thead>
        <tbody>
          <tr><td class="k">공개되는 주소</td><td class="m">집 주소가 쇼핑몰·거래처에 노출</td><td class="hl">사무실 주소만 공개</td></tr>
          <tr><td class="k">사업자등록증·세금계산서</td><td class="m">집 주소가 서류에 기재</td><td class="hl">사무실 주소로 기재</td></tr>
          <tr><td class="k">우편물·등기</td><td class="m">집 우편물과 섞임</td><td class="hl">대신 수령 · 알림톡 + 봉투 사진</td></tr>
          <tr><td class="k">이사할 때</td><td class="m">매번 사업장 주소 정정 신고</td><td class="hl">사업장 주소 그대로 유지</td></tr>
          <tr><td class="k">월 비용</td><td class="m">추가 비용 없음</td><td class="hl">개인 <?= won($pyM) ?> · 법인 <?= won($cyM) ?>부터</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="sec wrap">
  <div class="sec-head"><div><div class="eyebrow">What you get</div><h2 class="h2">계약 하나로 받는 6가지</h2></div><a class="link-u" href="/virtual-office.php">서비스 자세히 보기 →</a></div>
  <div class="grid3">
    <?php foreach ([
      ['addr', '사업자등록 주소 제공', '개인·법인 모두 쓸 수 있는 주소와 임대차계약서를 드려요.'],
      ['sign', '온라인 전자계약', '방문 없이 PC·휴대폰에서 결제 후 바로 서명해요.'],
      ['mail', '우편물 도착 알림', '대신 수령하고 카카오 알림톡과 봉투 사진으로 알려 드려요.'],
      ['tax', '세무서 실사 대응', '마이페이지에서 실사 방문 일정을 간편하게 예약해요.'],
      ['refund', '반려 시 100% 환불', '사업자등록이 반려되면 결제 금액 전액을 돌려드려요.'],
      ['meet', '회의실 이용', '회의실이 있는 지점에서 거래처 미팅을 할 수 있어요.'],
    ] as $i => [$img, $t, $d]): ?>
      <article class="card"><img src="/assets/img/<?= $img ?>.jpg" alt="" loading="lazy"><div class="card-b"><div class="card-no"><?= sprintf('%02d', $i + 1) ?></div><h3><?= $t ?></h3><p><?= $d ?></p></div></article>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec wrap">
  <div class="eyebrow">Industry check</div>
  <h2 class="h2">내 업종, 등록 가능할까요?</h2>
  <div class="grid4" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr))">
    <div class="lvl lvl-ok"><h3>● 바로 가능</h3><p><?= e(implode(', ', array_column(rows('SELECT name FROM industries WHERE level="ok" ORDER BY sort'), 'name'))) ?></p></div>
    <div class="lvl lvl-check"><h3>● 계약 전 확인 필요</h3><p><?= e(implode(', ', array_column(rows('SELECT name FROM industries WHERE level="check" ORDER BY sort'), 'name'))) ?> 등 인허가·시설 기준이 있는 업종</p></div>
    <div class="lvl lvl-no"><h3>● 비상주로 어려움</h3><p><?= e(implode(', ', array_column(rows('SELECT name FROM industries WHERE level="no" ORDER BY sort'), 'name'))) ?> 등 영업 공간 자체가 필요한 업종</p></div>
  </div>
  <div style="display:flex;gap:10px;margin-top:20px;flex-wrap:wrap"><a class="btn btn-navy" href="/industry.php">내 업종 확인하기</a><a class="btn btn-line" href="/inquiry.php?type=industry">업종 상담 요청하기</a></div>
</section>

<section class="sec wrap" id="pricing">
  <div class="center">
    <div class="eyebrow">Pricing</div>
    <h2 class="h2">보이는 가격 그대로, VAT 포함</h2>
    <p class="lead">실제 부담할 금액 기준으로 비교해 보세요.</p>
    <div class="toggle" data-price-toggle role="group" aria-label="결제 주기">
      <button type="button" data-cycle="month" aria-pressed="false">월간</button>
      <button type="button" data-cycle="year" class="on" aria-pressed="true">연간 · 최대 <?= e(setting('yearly_max_discount', '50')) ?>% 할인</button>
    </div>
  </div>
  <?php include __DIR__ . '/inc/plans.php'; ?>
</section>

<section class="sec wrap" id="branches">
  <div class="eyebrow">Branches</div>
  <h2 class="h2">전국 <?= $branchCount ?>개 지점, 원하는 주소를 고르세요</h2>
  <p class="lead">서울부터 부산, 제주까지 지역을 자유롭게 선택할 수 있어요.</p>
  <?php $mapRegions = $byRegion; $mapFirst = $firstRegion; include __DIR__ . '/inc/branch_map.php'; ?>
  <div style="margin-top:20px"><a class="link-u" href="/branches.php">전체 지점 보기 →</a></div>
</section>

<section class="sec wrap">
  <div class="eyebrow">How it works</div>
  <h2 class="h2">계약은 4단계면 끝납니다</h2>
  <p class="lead">아직 사업자가 없어도 계약할 수 있어요.</p>
  <ol class="steps">
    <li><div class="n">01</div><h3>지점·기간 선택</h3><p>사업자 유형과 업종, 지역과 지점을 고릅니다.</p></li>
    <li><div class="n">02</div><h3>결제</h3><p>카드·간편결제·무통장입금 중 선택합니다.</p></li>
    <li><div class="n">03</div><h3>전자계약 서명</h3><p>결제 직후 온라인으로 작성하고 서명합니다.</p></li>
    <li><div class="n">04</div><h3>사업자등록 신청</h3><p>마이페이지에서 계약서를 받아 홈택스에 신청합니다.</p></li>
  </ol>
  <div style="margin-top:24px"><a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기</a></div>
</section>

<section class="sec wrap">
  <div class="eyebrow">Checklist</div>
  <h2 class="h2">비상주사무실 업체, 이것만 확인하세요</h2>
  <div class="qa-list">
    <?php foreach ([
      ['계약과 결제를 한 회사가 책임지나요?', '문의, 환불, 실사 응대를 본사가 한 창구로 맡아요.'],
      ['실제 공간이 있고 지도에서 확인되나요?', '모든 지점의 위치를 지점 지도에서 확인할 수 있어요.'],
      ['표시 가격이 전부인가요?', '부가세 포함 가격이고 보증금은 없어요.'],
      ['우편물이 오면 어떻게 알려 주나요?', '카카오 알림톡으로 알리고 봉투 사진을 마이페이지에 올려요.'],
      ['실사에 대응해 주나요?', '마이페이지에서 방문 일정을 간편하게 예약할 수 있어요.'],
      ['반려되면 환불되나요?', '사업자등록 반려 시 100% 환불해 드려요.'],
    ] as $i => [$q, $a]): ?>
      <div class="qa"><div class="n"><?= sprintf('%02d', $i + 1) ?></div><div><h3><?= $q ?></h3><p><b><?= e(brand()) ?>의 답</b> · <?= $a ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec wrap">
  <div class="eyebrow">Virtual vs shared</div>
  <h2 class="h2">비상주사무실과 공유오피스, 어느 쪽이 맞을까요?</h2>
  <div class="fit">
    <div class="a"><h3 style="color:var(--gold-l);font-size:20px">비상주사무실이 잘 맞아요</h3><p style="color:#A9B1BF;margin:0">일은 어디서든 하고, 사업자 주소만 필요할 때</p>
      <ul><li>집 주소를 공개하고 싶지 않은 온라인 판매자</li><li>재택·외근 중심의 1인 사업자와 프리랜서</li><li>법인 설립 전 본점 주소가 필요한 대표</li><li>부업으로 사업자등록을 준비하는 직장인</li></ul>
      <a class="btn btn-gold" href="/contract/">2분 만에 계약하기</a></div>
    <div class="b"><h3 style="font-size:20px">공유오피스가 더 잘 맞아요</h3><p class="muted" style="margin:0">주소와 함께 매일 일할 자리도 필요할 때</p>
      <ul><li>매일 출근할 자리가 필요한 팀</li><li>팀원이 한곳에 모여 일해야 하는 회사</li><li>고객·거래처 미팅이 잦은 사업</li><li>집에서는 집중하기 어려운 분</li></ul>
      <a class="btn btn-line" href="/shared-office.php">공유오피스 둘러보기</a></div>
  </div>
</section>

<?php if ($affiliates): ?>
<section class="sec wrap">
  <div class="sec-head"><div><div class="eyebrow">Member benefits</div><h2 class="h2">창업에 필요한 도구도 할인받아요</h2></div><a class="link-u" href="/mypage/affiliates.php">더 많은 혜택 보기 →</a></div>
  <div class="aff-grid" style="margin-top:32px">
    <?php foreach ($affiliates as $a): ?><div class="aff"><b><?= e($a['name']) ?></b><span class="muted" style="font-size:14px"><?= e($a['summary']) ?></span><span class="bn"><?= e($a['benefit']) ?></span></div><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($reviews): ?>
<section class="reviews">
  <div class="wrap reviews-in">
    <div class="rv-l"><div class="eyebrow" style="color:var(--gold-l)">Reviews</div><h2 class="h2">대표님들이 먼저<br>경험했습니다</h2></div>
    <div class="rv-r">
      <?php foreach (array_slice($reviews, 0, 4) as $r): ?>
        <figure class="rv"><blockquote>“<?= e($r['body']) ?>”</blockquote><figcaption><b><?= e($r['company']) ?>, <?= e($r['person']) ?></b><small><?= e($r['industry']) ?></small></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec wrap" style="max-width:960px">
  <div class="center"><div class="eyebrow">FAQ</div><h2 class="h2">더 궁금한 점이 있나요?</h2></div>
  <div class="faq">
    <?php foreach ($faqs as $i => $f): ?><details><summary>Q<?= $i + 1 ?>. <?= e($f['q']) ?></summary><p><?= nl2br(e($f['a'])) ?></p></details><?php endforeach; ?>
  </div>
  <div class="center" style="margin-top:24px"><a class="link-u" href="/faq.php">전체 질문 보기 →</a></div>
</section>

<section class="sec wrap">
  <div class="cta">
    <div><h2>지금, 비즈니스의<br>첫 주소를 세우세요</h2><p>지점 선택부터 계약서 발급까지 온라인으로 끝납니다.</p></div>
    <div style="display:flex;gap:12px;flex-wrap:wrap"><a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기</a><a class="btn btn-ghost btn-lg" href="/inquiry.php" data-chat>채팅으로 상담하기</a></div>
  </div>
</section>
<?php page_foot(); ?>
