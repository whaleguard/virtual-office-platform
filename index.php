<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

$branchCount = (int) val('SELECT COUNT(*) FROM branches WHERE active = 1');
$minP = row('SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1') ?: ['py' => 240000, 'cy' => 396000, 'pm' => 40000, 'cm' => 55000];
$pyM = (int) round($minP['py'] / 12); $cyM = (int) round($minP['cy'] / 12);
$faqs = rows('SELECT * FROM faqs ORDER BY sort LIMIT 8');
$reviews = rows('SELECT * FROM reviews WHERE active = 1 ORDER BY sort LIMIT 3');
$affiliates = rows('SELECT * FROM affiliates WHERE status = "active" ORDER BY sort LIMIT 4');
$byRegion = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) $byRegion[$b['region']][] = $b;
$firstRegion = array_key_first($byRegion) ?: '서울';
$ind = fn($lv) => e(implode(', ', array_column(rows('SELECT name FROM industries WHERE level = ? ORDER BY sort', [$lv]), 'name')));

page_head('');
?>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-txt">
      <h1>집 주소 대신 쓰는<br>사업자 주소,<br><em>월 <?= number_format($pyM) ?>원부터</em></h1>
      <p>보증금 없이, 방문 없이. 전국 <?= e(setting('stat_branches')) ?> 지점 중 원하는 곳을 골라 지금 바로 계약하세요.</p>
      <form class="hero-check" data-industry-check>
        <label class="lbl" for="biz-q">내 업종도 등록할 수 있나요?</label>
        <div class="row">
          <input id="biz-q" class="inp" type="text" placeholder="업종을 입력하세요 (예: 스마트스토어)" autocomplete="off">
          <button class="btn btn-gold" type="submit">가능 여부 확인</button>
        </div>
        <div class="chips"><button type="button" class="chip">스마트스토어</button><button type="button" class="chip">소프트웨어 개발</button><button type="button" class="chip">컨설팅</button><button type="button" class="chip">건강기능식품</button></div>
        <div class="check-result" role="status" aria-live="polite"></div>
      </form>
      <p class="hero-note">사업자등록이 반려되면 100% 환불해 드려요.</p>
    </div>
    <div class="hero-photo"><img src="/assets/img/lounge.jpg" alt="밝은 오피스 라운지"></div>
  </div>
</section>

<section class="stats">
  <div class="wrap stats-in">
    <div><div class="stat-l">누적 계약</div><div class="stat-v"><?= e(str_replace('+', '', setting('stat_contracts'))) ?>건</div></div>
    <div><div class="stat-l">전국 지점</div><div class="stat-v"><?= e(str_replace('+', '', setting('stat_branches'))) ?>개</div></div>
    <div><div class="stat-l">재계약률</div><div class="stat-v"><?= e(setting('stat_renewal')) ?></div></div>
    <div><div class="stat-l">결제 후 계약서 발급</div><div class="stat-v"><?= e(setting('stat_issue_time')) ?></div></div>
  </div>
</section>

<section class="mailband" style="margin-top:0">
  <div class="wrap mailband-in">
    <div>
      <span class="kicker">우편물 알림</span>
      <h2>우편물이 도착하면<br>알림톡으로 알려드려요</h2>
      <p>지점에서 우편물을 대신 받고 봉투 사진과 함께 바로 알려드려요. 등기·세무서 우편도 놓치지 않고, 필요하면 스캔이나 착불 발송을 요청할 수 있어요.</p>
      <ul class="ticks"><li>도착 즉시 카카오 알림톡 발송</li><li>봉투 사진을 마이페이지에서 확인</li><li>스캔 · 착불 발송 · 폐기 요청</li></ul>
    </div>
    <div class="phone" aria-hidden="true">
      <div class="phone-scr">
        <div class="phone-top"><span>9:41</span><span>●●● ▮</span></div>
        <div class="kt-head"><span class="kt-av">HQ</span><?= e(brand()) ?></div>
        <div class="kt-msg">
          <div class="bar">알림톡 도착</div>
          <div class="body"><b>우편물이 도착했어요</b>홍길동 대표님, 부산 서면점으로<br>등기 우편물 1건이 도착했습니다.<br>발신: 부산진세무서</div>
          <div class="ph"><img src="/assets/img/mail.jpg" alt=""></div>
          <div class="act">우편물 확인하기</div>
        </div>
        <div class="kt-time">오전 10:12</div>
      </div>
    </div>
  </div>
</section>

<section class="sec wrap">
  <div class="compare">
    <div class="compare-l">
      <span class="kicker">왜 사업자 주소일까요</span>
      <h2 class="h2">집 주소와 사업자 주소,<br>무엇이 다를까요?</h2>
      <p class="lead">통신판매업은 판매자 정보에 사업장 주소가 그대로 공개돼요. 비상주사무실은 출근 없이 주소와 우편물만 이용하는 합법적인 임대 서비스예요.</p>
    </div>
    <div class="compare-r">
      <table class="ctable">
        <thead><tr><th></th><th>집 주소</th><th class="hl">사업자 주소</th></tr></thead>
        <tbody>
          <tr><td class="k">주소 공개</td><td class="m">쇼핑몰·거래처에 집 주소 노출</td><td class="hl">사무실 주소만 공개</td></tr>
          <tr><td class="k">서류 기재</td><td class="m">사업자등록증에 집 주소</td><td class="hl">사무실 주소로 기재</td></tr>
          <tr><td class="k">우편물</td><td class="m">집 우편물과 섞임</td><td class="hl">대신 수령 · 알림톡</td></tr>
          <tr><td class="k">이사할 때</td><td class="m">매번 주소 정정 신고</td><td class="hl">주소 그대로 유지</td></tr>
          <tr><td class="k">비용</td><td class="m">없음</td><td class="hl">월 <?= number_format($pyM) ?>원부터 · 보증금 0원</td></tr>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="sec wrap">
  <div class="split">
    <div>
      <span class="kicker">계약 하나로 모두</span>
      <h2>주소부터 실사 대응까지,<br>한 번에 해결돼요</h2>
      <p>사업자등록에 필요한 주소와 임대차계약서를 바로 드리고, 계약 후에는 우편물·세무서 실사·회의실까지 마이페이지에서 관리해요.</p>
      <ul class="ticks"><li>개인·법인 모두 쓸 수 있는 주소와 임대차계약서</li><li>방문 없는 온라인 전자계약</li><li>세무서 실사 방문 일정 예약</li><li>회의실이 있는 지점에서 미팅</li></ul>
      <div style="margin-top:32px"><a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기</a></div>
    </div>
    <div class="split-media" style="aspect-ratio:4/3.3"><img src="/assets/img/meet.jpg" alt="회의실" ></div>
  </div>
</section>

<section class="sec wrap">
  <span class="kicker">업종 확인</span>
  <h2 class="h2">내 업종, 등록할 수 있을까요?</h2>
  <div class="grid4" style="grid-template-columns:repeat(auto-fit,minmax(280px,1fr))">
    <div class="lvl lvl-ok"><h3>바로 가능</h3><p><?= $ind('ok') ?></p></div>
    <div class="lvl lvl-check"><h3>계약 전 확인 필요</h3><p><?= $ind('check') ?></p></div>
    <div class="lvl lvl-no"><h3>비상주로 어려움</h3><p><?= $ind('no') ?></p></div>
  </div>
  <div style="display:flex;gap:8px;margin-top:20px;flex-wrap:wrap"><a class="btn btn-navy" href="/industry.php">내 업종 확인하기</a><a class="btn btn-line" href="/inquiry.php?type=industry">업종 상담 요청</a></div>
</section>

<section class="sec wrap" id="pricing">
  <div class="sec-head">
    <div><span class="kicker">월 이용 요금</span><h2 class="h2">보이는 가격 그대로, 부가세 포함</h2></div>
    <div class="toggle" data-price-toggle role="group" aria-label="결제 주기" style="margin-top:0">
      <button type="button" data-cycle="month" aria-pressed="false">월간</button>
      <button type="button" data-cycle="year" class="on" aria-pressed="true">연간 · 최대 <?= e(setting('yearly_max_discount', '50')) ?>% 할인</button>
    </div>
  </div>
  <?php include __DIR__ . '/inc/plans.php'; ?>
</section>

<section class="mapsec" style="margin-top:120px" id="branches">
  <div class="wrap">
    <span class="kicker">지점 찾기</span>
    <h2 class="h2">전국 <?= $branchCount ?>개 지점에서<br>내 사업장 주소를 찾아보세요</h2>
    <?php $mapRegions = $byRegion; $mapFirst = $firstRegion; include __DIR__ . '/inc/branch_map.php'; ?>
  </div>
</section>

<section class="sec wrap">
  <span class="kicker">계약 절차</span>
  <h2 class="h2">온라인 계약, 4단계면 끝</h2>
  <p class="lead">아직 사업자가 없어도 계약할 수 있어요.</p>
  <ol class="steps">
    <li><div class="n">01</div><h3>지점 선택</h3><p>사업자 유형과 업종, 원하는 지점을 고릅니다.</p></li>
    <li><div class="n">02</div><h3>결제</h3><p>카드·간편결제·무통장입금 중 선택합니다.</p></li>
    <li><div class="n">03</div><h3>전자계약</h3><p>결제 후 바로 온라인으로 서명합니다.</p></li>
    <li><div class="n">04</div><h3>계약서 발급</h3><p>계약서로 홈택스에 사업자등록을 신청합니다.</p></li>
  </ol>
</section>

<?php if ($reviews): ?>
<section class="reviews">
  <div class="wrap reviews-in">
    <div class="rv-l">
      <span class="kicker">이용 고객 후기</span>
      <div class="rv-r">
        <?php foreach ($reviews as $r): ?>
          <figure class="rv"><blockquote>“<?= e($r['body']) ?>”</blockquote><figcaption><b><?= e($r['company']) ?> <?= e($r['person']) ?></b><small><?= e($r['industry']) ?></small></figcaption></figure>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="rv-photo"><img src="/assets/img/team.jpg" alt="" ></div>
  </div>
</section>
<?php endif; ?>

<section class="sec wrap">
  <span class="kicker">업체 고를 때</span>
  <h2 class="h2">이것만 확인하세요</h2>
  <div class="qa-list">
    <?php foreach ([
      ['계약과 결제를 한 회사가 책임지나요?', '문의·환불·실사 응대를 본사가 한 창구로 맡아요.'],
      ['실제 공간이 지도에서 확인되나요?', '모든 지점 위치를 지점 지도에서 볼 수 있어요.'],
      ['표시 가격이 전부인가요?', '부가세 포함 가격이고 보증금은 없어요.'],
      ['우편물은 어떻게 알려 주나요?', '알림톡과 봉투 사진으로 바로 알려드려요.'],
      ['세무서 실사에 대응해 주나요?', '마이페이지에서 방문 일정을 예약하면 돼요.'],
      ['반려되면 환불되나요?', '사업자등록 반려 시 100% 환불해 드려요.'],
    ] as $i => [$q, $a]): ?>
      <div class="qa"><div class="n"><?= sprintf('%02d', $i + 1) ?></div><div><h3><?= $q ?></h3><p><?= $a ?></p></div></div>
    <?php endforeach; ?>
  </div>
</section>

<section class="sec wrap">
  <h2 class="h2">비상주사무실과 공유오피스,<br>어느 쪽이 맞을까요?</h2>
  <div class="fit">
    <div class="a"><h3>비상주사무실이 맞아요</h3><p class="muted" style="margin:0">일은 어디서든 하고, 사업자 주소만 필요할 때</p>
      <ul><li>집 주소를 공개하기 싫은 온라인 판매자</li><li>재택·외근 위주의 1인 사업자, 프리랜서</li><li>법인 설립 전 본점 주소가 필요한 대표</li><li>부업으로 사업자등록을 준비하는 직장인</li></ul>
      <a class="btn btn-gold" href="/contract/" style="align-self:flex-start">2분 만에 계약하기</a></div>
    <div class="b"><h3>공유오피스가 맞아요</h3><p class="muted" style="margin:0">주소와 함께 매일 일할 자리도 필요할 때</p>
      <ul><li>매일 출근할 자리가 필요한 팀</li><li>팀원이 한곳에 모여 일해야 하는 회사</li><li>고객 미팅이 잦은 사업</li><li>집에서는 집중하기 어려운 분</li></ul>
      <a class="btn btn-line" href="/shared-office.php" style="align-self:flex-start">공유오피스 둘러보기</a></div>
  </div>
</section>

<?php if ($affiliates): ?>
<section class="sec wrap">
  <div class="sec-head"><div><span class="kicker">회원 혜택</span><h2 class="h2">창업에 필요한 도구도 할인받아요</h2></div><a class="link-u" href="/mypage/affiliates.php">혜택 전체 보기</a></div>
  <div class="aff-grid" style="margin-top:32px">
    <?php foreach ($affiliates as $a): ?><div class="aff" style="background:var(--bg2);border:0"><b><?= e($a['name']) ?></b><span class="muted" style="font-size:14px"><?= e($a['summary']) ?></span><span class="bn"><?= e($a['benefit']) ?></span></div><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="sec wrap" style="max-width:880px">
  <h2 class="h2">자주 묻는 질문</h2>
  <div class="faq">
    <?php foreach ($faqs as $f): ?><details><summary><?= e($f['q']) ?></summary><p><?= nl2br(e($f['a'])) ?></p></details><?php endforeach; ?>
  </div>
  <div style="margin-top:20px"><a class="link-u" href="/faq.php">질문 전체 보기</a></div>
</section>

<section class="cta-wrap">
  <div class="cta">
    <div><h2>내 사업의 첫 주소를 정하세요</h2><p>지점 선택부터 계약서 발급까지 온라인으로 끝나요.</p></div>
    <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:center"><a class="btn btn-gold btn-lg" href="/contract/">2분 만에 계약하기</a><a class="btn btn-ghost btn-lg" href="/inquiry.php" data-chat>채팅 상담</a></div>
  </div>
</section>
<?php page_foot(['scripts' => '<style>.foot{margin-top:0}</style>']); ?>
