<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

$minP = row('SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1') ?: ['py' => 240000, 'cy' => 396000, 'pm' => 40000, 'cm' => 55000];
$pyM = (int) round($minP['py'] / 12);
$faqs = rows('SELECT * FROM faqs ORDER BY sort LIMIT 6');
$reviews = rows('SELECT * FROM reviews WHERE active = 1 ORDER BY sort LIMIT 2');
$branchCount = (int) val('SELECT COUNT(*) FROM branches WHERE active = 1');
$byRegion = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) $byRegion[$b['region']][] = $b;
$firstRegion = array_key_first($byRegion) ?: '서울';
$ind = fn($lv) => e(implode(', ', array_column(rows('SELECT name FROM industries WHERE level = ? ORDER BY sort', [$lv]), 'name')));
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

$stats = array_filter([
    '누적 계약' => setting('stat_contracts'),
    '지점 수' => setting('stat_branches'),
    '재계약률' => setting('stat_renewal'),
    '계약서 발급 시간' => setting('stat_issue_time'),
], fn($v) => trim((string) $v) !== '');
$greet = trim((string) setting('ceo_greeting')) ?: "처음 사업자 주소를 준비할 때\n궁금한 점이 많으실 거예요.\n필요한 절차부터 차근차근\n안내해 드리겠습니다.";
$ceoPhoto = trim((string) setting('ceo_photo'));
$addr = (string) setting('company_address');
$uline = '<svg class="uline" viewBox="0 0 300 14" preserveAspectRatio="none" aria-hidden="true"><path d="M3 9c40-4 95-6 150-5s100 3 144 1" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/><path d="M18 12c50-3 120-4 210-2" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" opacity=".55"/></svg>';
// 섹션 설명 영상: 화면에 들어오면 재생 (app.js data-film). 원본은 tools/hero-video
$film = fn(string $name, int $w, int $h, string $desc) => '<div class="film" data-film><video src="/assets/video/' . $name . '.mp4?v=1" poster="/assets/video/' . $name . '.jpg?v=1" width="' . $w . '" height="' . $h . '" muted loop playsinline preload="none" aria-label="' . e($desc) . '"></video>'
    . '<button type="button" class="film-btn" aria-label="영상 재생"><svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path class="i-pause" d="M6 4h4v16H6zM14 4h4v16h-4z"/><path class="i-play" d="M7 4v16l13-8z"/></svg></button></div>';
page_head('', '', ['body_class' => 'home2 home3']);
?>
<section class="h3-hero">
  <div class="wrap h3-hero-in">
    <div class="h3-hero-txt">
      <span class="h3-tag">부산 동구 초량</span>
      <h1>집 주소는 집 주소로.<br><span class="hl">사업자 주소는 <?= e(preg_replace('/^.*\((.+)\).*$/u', '$1', setting('company_name')) ?: 'GPS') ?>로.<?= $uline ?></span></h1>
      <p class="h3-price">월 <?= number_format($pyM) ?>원부터 시작하세요.</p>
      <p class="h3-sub">사업자등록에 필요한 주소부터 계약서, <br>우편물 관리까지. 필요한 것만 간편하게.</p>
      <form class="h2-check h3-check" data-industry-check>
        <label class="lbl" for="biz-q">내 업종도 등록되나요?</label>
        <div class="h3-search">
          <?= $svg('search', 20) ?>
          <input id="biz-q" class="inp" type="text" placeholder="업종명을 입력해 주세요" autocomplete="off">
          <button type="submit">검색</button>
        </div>
        <div class="check-result" role="status" aria-live="polite"></div>
      </form>
    </div>
    <div class="h3-film" data-film>
      <video src="/assets/video/hero-guide.mp4?v=1" poster="/assets/video/hero-guide.jpg?v=1" width="1600" height="1280" autoplay muted loop playsinline preload="auto" aria-describedby="film-desc"></video>
      <button type="button" class="film-btn" aria-label="영상 멈추기"><svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path class="i-pause" d="M6 4h4v16H6zM14 4h4v16h-4z"/><path class="i-play" d="M7 4v16l13-8z"/></svg></button>
      <p class="sr-only" id="film-desc">이용 방법 영상입니다. 업종을 확인하고, 주소를 고르고, 결제한 뒤 서명하면 임대차계약서가 바로 나옵니다. 우편물이 도착하면 카카오 알림톡으로 알려 드립니다.</p>
    </div>
  </div>
</section>

<?php if ($stats): ?>
<section class="wrap">
  <div class="h3-stats" style="--n:<?= count($stats) ?>">
    <?php foreach ($stats as $k => $v): ?><div><b><?= e(str_replace('+', '', $v)) ?><?= $k === '누적 계약' ? '건' : ($k === '지점 수' ? '곳' : '') ?></b><span><?= e($k) ?></span></div><?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="wrap h3-sec h3-compare">
  <div>
    <h2 class="h3-title">내 집 주소,<br><span class="hl">사업용으로 꼭<br>써야 할까요?<?= $uline ?></span></h2>
    <p class="h3-lead">집과 사업의 주소를 나누면<br>사업자 주소 관리가 한결 수월해집니다.</p>
    <?= $film('address', 1200, 900, '쇼핑몰 판매자 정보에 보이던 집 주소가 사무실 주소로 바뀌는 영상') ?>
  </div>
  <div>
    <table class="h3-table">
      <thead><tr><th></th><th>집 주소 사용</th><th class="hl">GPS 사업자 주소</th></tr></thead>
      <tbody>
        <tr><td class="k">주소 공개</td><td>쇼핑몰·거래처에 집 주소가 보여요</td><td class="hl">사무실 주소만 공개돼요</td></tr>
        <tr><td class="k">서류 기재</td><td>사업자등록증에 집 주소</td><td class="hl">사무실 주소로 기재</td></tr>
        <tr><td class="k">우편물</td><td>집 우편물과 섞여요</td><td class="hl">대신 받고 알림톡으로 알려드려요</td></tr>
        <tr><td class="k">이사할 때</td><td>매번 주소 정정 신고</td><td class="hl">주소는 그대로</td></tr>
        <tr><td class="k">비용</td><td>없음</td><td class="hl">월 <?= number_format($pyM) ?>원부터, 보증금 없음</td></tr>
      </tbody>
    </table>
    <p class="h3-note">* 통신판매업은 판매자 정보에 사업장 주소가 그대로 공개됩니다. 등록 가능 여부는 업종에 따라 확인이 필요해요.</p>
  </div>
</section>

<section class="h3-band">
  <div class="wrap">
    <h2 class="h3-title">꼭 필요한 건 제대로 준비해 드려요.</h2>
    <p class="h3-lead">주소만 빌려주고 끝나는 서비스가 아니도록.</p>
    <div class="h3-bento">
      <div class="b-mail">
        <?= $film('mail', 1350, 720, '우편물이 오면 사진을 찍어 올리고, 알림톡으로 알려 드리고, 스캔을 요청하는 과정을 보여 주는 영상') ?>
        <div class="b-body"><span class="h3-chip">우편물 관리</span><h3><a href="/mypage/mails.php">우편물이 도착하면<br>알려드릴게요.</a></h3><p>도착한 우편물을 확인하고<br>알림톡으로 안내해 드려요. 필요하면 스캔·전달도 됩니다.</p></div>
      </div>
      <a class="b-addr" href="/virtual-office.php">
        <div><h3>사업자 주소 + 계약서</h3><p>사업자등록에 필요한 주소와<br>임대차계약서를 준비해 드려요.</p></div>
        <img src="/assets/img/gps-office.jpg" alt="초량 사무실 내부">
      </a>
      <a class="b-tax" href="/faq.php"><h3>세무서 실사 대응</h3><p>현장 확인 연락이 오면 필요한 절차를 함께 확인해 드려요.</p></a>
      <a class="b-meet" href="/branches.php"><img src="/assets/img/gps-meeting.jpg" alt="회의실"><h3>회의실 이용</h3><p>미팅이 필요한 날에는 회의실을 쓰세요.</p></a>
      <a class="b-sign" href="/contract/"><span class="ic"><?= $svg('doc', 24) ?></span><h3>온라인 전자계약</h3><p>방문하지 않고도<br>온라인으로 계약할 수 있어요.</p></a>
    </div>
  </div>
</section>

<section class="h3-band h3-green">
  <div class="wrap h3-ind">
    <div>
      <h2 class="h3-title">내 업종도<br>등록할 수 있을까요?</h2>
      <p class="h3-lead">검색부터 해보세요. 애매하면 담당자가 직접 확인해 드려요.</p>
      <form class="h2-check h3-check" data-industry-check>
        <label class="sr-only" for="biz-q2">업종명</label>
        <div class="h3-search">
          <?= $svg('search', 20) ?>
          <input id="biz-q2" class="inp" type="text" placeholder="업종명을 입력해 주세요" autocomplete="off">
          <button type="submit">검색</button>
        </div>
        <div class="check-result" role="status" aria-live="polite"></div>
      </form>
      <div class="h2-btns"><a class="link-u" href="/industry.php">업종 전체 목록 보기</a><a class="link-u" href="/inquiry.php?type=industry">업종 상담 요청</a></div>
    </div>
    <ol class="h3-vsteps">
      <li class="ok"><span class="n">1</span><div><h3>바로 가능</h3><p><?= $ind('ok') ?></p></div></li>
      <li class="check"><span class="n">2</span><div><h3>계약 전 확인 필요</h3><p><?= $ind('check') ?></p></div></li>
      <li class="no"><span class="n">3</span><div><h3>비상주로는 어려워요</h3><p><?= $ind('no') ?></p></div></li>
    </ol>
  </div>
</section>

<section class="wrap h3-sec h3-pricing" id="pricing">
  <div class="h2-head">
    <div><h2 class="h3-title">사업 형태에 맞춰 선택하세요.</h2><p class="h3-lead">필요한 서비스를 확인하고 계약하면 됩니다.</p></div>
    <div class="toggle" data-price-toggle role="group" aria-label="결제 주기">
      <button type="button" data-cycle="month" aria-pressed="false">월간</button>
      <button type="button" data-cycle="year" class="on" aria-pressed="true">연간</button>
    </div>
  </div>
  <?php include __DIR__ . '/inc/plans.php'; ?>
</section>

<section class="h3-band h3-beige" id="branches">
  <div class="wrap">
    <h2 class="h3-title">부산 초량에서 운영하고 있습니다.</h2>
    <p class="h3-lead">사업자 주소를 고르기 전에, 공간과 위치를 확인해 보세요.</p>
    <div class="h3-place">
      <figure>
        <img src="/assets/img/gps-building.jpg" alt="부산 동구 초량 사무실 건물 입구">
        <figcaption><b>부산 동구 초량</b><span><?= e($addr) ?></span></figcaption>
      </figure>
      <div class="h3-map"><?php $mapRegions = $byRegion; $mapFirst = $firstRegion; include __DIR__ . '/inc/branch_map.php'; ?></div>
    </div>
  </div>
</section>

<section class="wrap h3-sec">
  <h2 class="h3-title">온라인 계약, 순서대로 진행하면 됩니다.</h2>
  <p class="h3-lead">방문할 필요 없이, 필요한 내용만 확인하세요.</p>
  <ol class="h3-line">
    <li><span class="n">1</span><h3>업종 확인</h3><p>등록 가능한 업종인지 확인</p></li>
    <li><span class="n">2</span><h3>지점 선택</h3><p>사용할 주소 선택</p></li>
    <li><span class="n">3</span><h3>결제</h3><p>요금과 조건 확인</p></li>
    <li><span class="n">4</span><h3>전자서명</h3><p>계약서 확인 후 서명하면 끝</p></li>
  </ol>
</section>

<section class="h3-band">
  <div class="wrap">
    <h2 class="h3-title">주소만 필요할 때, 공간이 필요할 때.</h2>
    <p class="h3-lead">일하는 방식에 따라 고르세요.</p>
    <div class="h3-fit">
      <div>
        <img src="/assets/img/gps-office.jpg" alt="비상주사무실">
        <h3>비상주사무실</h3>
        <p>일은 어디서든 하고, 사업자 주소와 계약서만 필요한 분께.</p>
        <ul><li>집 주소를 공개하기 싫은 온라인 판매자</li><li>재택·외근 위주의 1인 사업자, 프리랜서</li><li>법인 설립 전 본점 주소가 필요한 대표</li></ul>
        <a class="link-u" href="/virtual-office.php">비상주사무실 알아보기 →</a>
      </div>
      <div>
        <img src="/assets/img/gps-meeting.jpg" alt="공유오피스">
        <h3>공유오피스</h3>
        <p>주소와 함께 매일 일할 자리도 필요한 분께.</p>
        <ul><li>매일 출근할 자리가 필요한 팀</li><li>고객 미팅이 잦은 사업</li><li>집에서는 집중하기 어려운 분</li></ul>
        <a class="link-u" href="/shared-office.php">공유오피스 알아보기 →</a>
      </div>
    </div>
  </div>
</section>

<section class="wrap h3-sec">
  <h2 class="h3-title">이용하신 분들의 이야기</h2>
  <p class="h3-lead">실제 고객의 후기를 차근차근 담아가겠습니다.</p>
  <div class="h3-voices">
    <?php if ($reviews): foreach ($reviews as $r): ?>
      <figure class="rv"><span class="q">“</span><blockquote><?= e($r['body']) ?></blockquote><figcaption><b><?= e($r['company']) ?> <?= e($r['person']) ?></b> · <?= e($r['industry']) ?></figcaption></figure>
    <?php endforeach; else: ?>
      <figure class="rv"><span class="q">“</span><blockquote><b>실제 고객 후기 등록 준비 중</b><br>확인된 이용 후기만 공개할 예정입니다.</blockquote></figure>
    <?php endif; ?>
    <figure class="ceo">
      <div class="ph"><?php if ($ceoPhoto): ?><img src="<?= e($ceoPhoto) ?>" alt="<?= e(setting('company_ceo')) ?> 대표"><?php else: ?><span>대표 사진</span><?php endif; ?></div>
      <div><small><?= e(setting('company_ceo')) ?> 대표</small><blockquote><?= nl2br(e($greet)) ?></blockquote></div>
    </figure>
  </div>
</section>

<section class="h3-band h3-faq-band">
  <div class="wrap h3-faq">
    <div><h2 class="h3-title">계약 전에<br>이것부터 물어보세요.</h2><p class="h3-lead">자주 궁금해하시는 내용을<br>한 곳에 모았습니다.</p><a class="link-u" href="/faq.php">질문 전체 보기</a></div>
    <div class="faq">
      <?php foreach ($faqs as $f): ?><details><summary><?= e($f['q']) ?></summary><p><?= nl2br(e($f['a'])) ?></p></details><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="h3-cta">
  <div class="wrap">
    <div><h2>주소 때문에 사업 시작을 미루지 마세요.</h2><p>내 업종이 등록 가능한지 먼저 확인해 보세요.</p></div>
    <a class="btn btn-lg" href="/contract/">지금 계약하기</a>
  </div>
</section>
<div class="h2-mcta"><a class="btn btn-gold btn-block btn-lg" href="/contract/">지금 계약하기</a></div>
<?php page_foot(); ?>
