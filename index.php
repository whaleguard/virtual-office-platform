<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

$minP = row('SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1') ?: ['py' => 240000, 'cy' => 396000, 'pm' => 40000, 'cm' => 55000];
$pyM = (int) round($minP['py'] / 12);
$faqs = rows('SELECT * FROM faqs ORDER BY sort LIMIT 6');
$reviews = rows('SELECT * FROM reviews WHERE active = 1 ORDER BY sort LIMIT 3');
$ic = [
    'doc'   => '<path d="M7 3h7l5 5v13H7z"/><path d="M14 3v5h5M10 13h6M10 17h6"/>',
    'pin'   => '<path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'loop'  => '<path d="M4 12a8 8 0 0 1 13.7-5.6L20 8.7M20 4v4.7h-4.7M20 12a8 8 0 0 1-13.7 5.6L4 15.3M4 20v-4.7h4.7"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'bldg'  => '<path d="M4 21V5l8-2v18M12 21h8V9l-8-2M8 8v.01M8 12v.01M8 16v.01M16 12v.01M16 16v.01"/>',
    'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
    'shield'=> '<path d="M12 3 5 6v6c0 4.5 3 7.6 7 9 4-1.4 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
    'users' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0M16 5.5a3 3 0 0 1 0 5M21 20a6 6 0 0 0-4-5.6"/>',
    'sign'  => '<path d="M14 3H6v18h12V7z"/><path d="M9 17c1.5-2 2.5-2 3 0s1.5 1 3-1"/>',
    'search'=> '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
    'card'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',
    'pen'   => '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13.5 6.5 4 4"/>',
];
$svg = fn($k, $s = 22) => '<svg width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $ic[$k] . '</svg>';

page_head('', '', ['body_class' => 'home2']);
?>
<section class="h2-hero">
  <div class="wrap h2-hero-in">
    <div class="h2-hero-txt">
      <h1>집 주소 대신 쓰는<br>사업자 주소,<br><em>월 <?= number_format($pyM) ?>원부터</em></h1>
      <p>사업자등록에 필요한 주소와 임대차계약서, 우편물 관리까지 <br><?= e(brand()) ?>에서 한 번에 해결하세요.</p>
      <form class="h2-check" data-industry-check>
        <label class="lbl" for="biz-q">내 업종도 등록되나요?</label>
        <div class="h2-search">
          <input id="biz-q" class="inp" type="text" placeholder="업종명을 입력해 주세요" autocomplete="off">
          <button type="submit" aria-label="업종 확인"><?= $svg('search', 22) ?></button>
        </div>
        <div class="chips"><button type="button" class="chip">스마트스토어</button><button type="button" class="chip">소프트웨어 개발</button><button type="button" class="chip">컨설팅</button><button type="button" class="chip">광고 대행</button></div>
        <div class="check-result" role="status" aria-live="polite"></div>
      </form>
    </div>
    <div class="h2-hero-photo"><img src="/assets/img/hero.jpg" alt="밝은 오피스 라운지와 회의실"></div>
  </div>
</section>

<section class="wrap">
  <div class="h2-stats">
    <div><span class="l"><?= $svg('doc', 18) ?>누적 계약</span><b><?= e(str_replace('+', '', setting('stat_contracts'))) ?>건</b></div>
    <div><span class="l"><?= $svg('pin', 18) ?>지점 수</span><b><?= e(str_replace('+', '', setting('stat_branches'))) ?>개</b></div>
    <div><span class="l"><?= $svg('loop', 18) ?>재계약률</span><b><?= e(setting('stat_renewal')) ?></b></div>
    <div><span class="l"><?= $svg('clock', 18) ?>계약서 발급 시간</span><b><?= e(setting('stat_issue_time')) ?></b></div>
  </div>
</section>

<section class="wrap h2-sec">
  <h2 class="h2-title">사업에 필요한 모든 것, 한 곳에서</h2>
  <p class="h2-lead">주소 제공부터 우편물 관리, 세무서 대응, 회의 공간, 전자계약까지<br>사업 운영에 꼭 필요한 서비스를 제공합니다.</p>
  <div class="bento">
    <a class="bx bx-tall" href="/virtual-office.php">
      <div class="bx-t"><span class="bx-ic"><?= $svg('bldg', 28) ?></span><div><h3>사업자 주소·임대차계약서</h3><p>사업자등록에 사용 가능한<br>비상주 사무실 주소와<br>공식 임대차계약서를 제공합니다.</p></div></div>
      <img src="/assets/img/addr.jpg" alt="">
    </a>
    <a class="bx bx-wide" href="/mypage/mails.php">
      <div class="bx-t"><span class="bx-ic"><?= $svg('mail', 28) ?></span><div><h3>우편물 알림톡</h3><p>도착한 우편물을 확인하고<br>알림톡으로 바로 안내받습니다.</p></div></div>
      <div class="bx-phone" aria-hidden="true">
        <div class="kt-head"><img class="kt-av" src="/assets/img/spg-symbol.svg" alt=""><?= e(brand()) ?></div>
        <div class="kt-msg"><div class="bar">알림톡 도착</div><div class="body"><b>우편물이 도착했어요</b>등기 우편물 1건이 도착했습니다.<br>발신: 부산진세무서</div><div class="act">우편물 확인하기</div></div>
      </div>
      <img class="bx-side" src="/assets/img/mail.jpg" alt="">
    </a>
    <div class="bx-sub bx-trio">
    <a class="bx" href="/faq.php">
      <div class="bx-t col"><span class="bx-ic"><?= $svg('shield', 26) ?></span><h3>세무서 실사 대응</h3><p>세무서 현장 실사에 필요한 서류와 안내를 지원해 안정적인 사업 운영을 돕습니다.</p></div>
      <img src="/assets/img/tax.jpg" alt="">
    </a>
    <a class="bx" href="/branches.php">
      <div class="bx-t col"><span class="bx-ic"><?= $svg('users', 26) ?></span><h3>회의실 이용</h3><p>미팅, 상담, 업무 회의 등 필요한 시간만큼 회의실을 이용할 수 있습니다.</p></div>
      <img src="/assets/img/meet.jpg" alt="">
    </a>
    <a class="bx" href="/contract/">
      <div class="bx-t col"><span class="bx-ic"><?= $svg('sign', 26) ?></span><h3>온라인 전자계약</h3><p>방문 없이 온라인으로 계약부터 서명까지 빠르고 안전하게 진행합니다.</p></div>
      <img src="/assets/img/sign.jpg" alt="">
    </a>
    </div>
  </div>
</section>

<section class="wrap h2-sec" id="pricing">
  <div class="h2-head">
    <div><h2 class="h2-title">사업 형태에 맞는 요금제</h2><p class="h2-lead">개인사업자부터 법인, 기업까지 사업 규모와 목적에 맞게 선택하세요.</p></div>
    <div class="toggle" data-price-toggle role="group" aria-label="결제 주기">
      <button type="button" data-cycle="month" aria-pressed="false">월간</button>
      <button type="button" data-cycle="year" class="on" aria-pressed="true">연간</button>
    </div>
  </div>
  <?php include __DIR__ . '/inc/plans.php'; ?>
</section>

<section class="wrap h2-sec">
  <h2 class="h2-title">2분이면 계약 완료</h2>
  <p class="h2-lead">복잡한 절차 없이, 온라인에서 빠르고 간편하게 계약할 수 있습니다.</p>
  <ol class="h2-steps">
    <li><span class="n">1</span><span class="si"><?= $svg('search', 24) ?></span><div><h3>업종 확인</h3><p>등록 가능한 업종인지 확인하세요.</p></div></li>
    <li><span class="n">2</span><span class="si"><?= $svg('pin', 24) ?></span><div><h3>지점 선택</h3><p>이용할 지점을 선택하세요.</p></div></li>
    <li><span class="n">3</span><span class="si"><?= $svg('card', 24) ?></span><div><h3>결제</h3><p>원하는 요금제를 결제하세요.</p></div></li>
    <li><span class="n">4</span><span class="si"><?= $svg('pen', 24) ?></span><div><h3>전자서명</h3><p>온라인으로 계약서에 서명하면 계약이 완료됩니다.</p></div></li>
  </ol>
</section>

<?php if ($reviews): ?>
<section class="wrap h2-sec">
  <h2 class="h2-title">고객 후기</h2>
  <p class="h2-lead"><?= e(brand()) ?>를 이용한 고객들의 후기를 확인하세요.</p>
  <div class="h2-reviews">
    <?php foreach ($reviews as $r): ?>
      <figure><blockquote>“<?= e($r['body']) ?>”</blockquote><figcaption><b><?= e($r['company']) ?> <?= e($r['person']) ?></b><small><?= e($r['industry']) ?></small></figcaption></figure>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="wrap h2-sec h2-faq">
  <div><h2 class="h2-title">자주 묻는 질문</h2><p class="h2-lead">계약 전 많이 궁금해하시는 내용을 모았습니다.</p><a class="link-u" href="/faq.php">질문 전체 보기</a></div>
  <div class="faq">
    <?php foreach ($faqs as $f): ?><details><summary><?= e($f['q']) ?></summary><p><?= nl2br(e($f['a'])) ?></p></details><?php endforeach; ?>
  </div>
</section>

<section class="wrap h2-sec">
  <div class="h2-cta">
    <h2>사업의 첫 주소, <?= e(brand()) ?>에서 시작하세요</h2>
    <a class="btn btn-lg h2-cta-btn" href="/contract/">지금 계약하기 →</a>
  </div>
</section>
<div class="h2-mcta"><a class="btn btn-gold btn-block btn-lg" href="/contract/">지금 계약하기</a></div>
<?php page_foot(); ?>
