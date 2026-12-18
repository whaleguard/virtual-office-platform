<?php
function page_head(string $title, string $desc = '', array $opt = []): void
{
    $u = user();
    $full = $title ? $title . ' | ' . brand() : brand() . ' — 비상주사무실 월 20,000원부터';
    $desc = $desc ?: '집 주소 대신 쓰는 사업자 주소. 전국 지점 중 원하는 곳을 골라 24시간 온라인으로 바로 계약하세요.';
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $cartCount = $u ? (int) val('SELECT COUNT(*) FROM cart_items WHERE user_id = ?', [$u['id']]) : 0;
    ?><!doctype html>
<html lang="ko">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($full) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<meta property="og:title" content="<?= e($full) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<link rel="canonical" href="<?= e(url(ltrim(strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), '/'))) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=5">
<?= $opt['head'] ?? '' ?>
</head>
<body class="<?= e($opt['body_class'] ?? '') ?>">
<a class="skip" href="#main">본문 바로가기</a>
<header class="gnb">
  <div class="wrap gnb-in">
    <a class="logo" href="/"><img class="logo-full" src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>" height="28"><img class="logo-sym" src="/assets/img/gps-symbol.svg" alt="GPS <?= e(brand()) ?>" height="30"></a>
    <button class="gnb-toggle" type="button" aria-label="메뉴 열기" aria-expanded="false" data-toggle-nav>
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
    </button>
    <nav class="gnb-nav" aria-label="주 메뉴">
      <div class="dd"><button type="button" class="dd-btn">오피스</button>
        <div class="dd-menu"><a href="/virtual-office.php">비상주사무실</a><a href="/shared-office.php">공유오피스</a><a href="/industry.php">업종 신청 사례</a><a href="/pricing.php">오피스 가격</a></div></div>
      <div class="dd"><button type="button" class="dd-btn">사업자 서비스</button>
        <div class="dd-menu"><a href="/services.php?c=corp_setup">법인설립</a><a href="/services.php?c=bookkeeping">세무기장</a><a href="/services.php?c=trademark">상표 등록</a><a href="/services.php">전체 보기</a></div></div>
      <a href="/pricing.php" class="<?= $cur === 'pricing.php' ? 'on' : '' ?>">가격</a>
      <a href="/branches.php" class="<?= $cur === 'branches.php' ? 'on' : '' ?>">지점</a>
      <div class="dd"><button type="button" class="dd-btn">리소스</button>
        <div class="dd-menu"><a href="/blog.php">블로그</a><a href="/blog.php?type=resource">자료실</a><a href="/blog.php?type=template">서류 템플릿</a><a href="/faq.php">자주 묻는 질문</a></div></div>
    </nav>
    <div class="gnb-act">
      <a class="cart" href="/cart.php" aria-label="장바구니"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h2l2.4 11.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.5L21 8H6"/><circle cx="10" cy="20" r="1.4"/><circle cx="17" cy="20" r="1.4"/></svg><?php if ($cartCount): ?><span class="cart-n"><?= $cartCount ?></span><?php endif; ?></a>
      <?php if ($u): ?>
        <a class="btn-line-sm" href="/mypage/">마이페이지</a>
      <?php else: ?>
        <a class="btn-line-sm" href="/login.php">로그인</a>
      <?php endif; ?>
      <a class="btn-gold-sm" href="/contract/">바로 계약</a>
    </div>
  </div>
</header>
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<main id="main">
<?php
}

function page_foot(array $opt = []): void
{
    $chKey = setting('channel_talk_key');
    ?>
</main>
<footer class="foot">
  <div class="wrap foot-in">
    <div class="foot-brand">
      <div class="logo"><img class="logo-full" src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>" height="28"><img class="logo-sym" src="/assets/img/gps-symbol.svg" alt="GPS <?= e(brand()) ?>" height="30"></div>
      <p><?= e(setting('company_name')) ?> · 대표 <?= e(setting('company_ceo')) ?><br>
      사업자번호 <?= e(setting('company_bizno')) ?> · 통신판매업 <?= e(setting('company_mailorder')) ?><br>
      <?= e(setting('company_address')) ?><br>고객센터 <?= e(setting('company_phone')) ?> · <?= e(setting('company_email')) ?></p>
    </div>
    <div class="foot-cols">
      <div><h4>오피스</h4><a href="/virtual-office.php">비상주사무실</a><a href="/shared-office.php">공유오피스</a><a href="/industry.php">업종 신청 사례</a><a href="/pricing.php">오피스 가격</a></div>
      <div><h4>사업자 서비스</h4><a href="/services.php?c=corp_setup">법인설립</a><a href="/services.php?c=bookkeeping">세무기장</a><a href="/services.php?c=trademark">상표 등록</a><a href="/services.php">전체 보기</a></div>
      <div><h4>리소스</h4><a href="/blog.php">블로그</a><a href="/blog.php?type=resource">자료실</a><a href="/blog.php?type=template">서류 템플릿</a><a href="/faq.php">자주 묻는 질문</a></div>
      <div><h4>회사</h4><a href="/inquiry.php?type=partnership">제휴 문의</a><a href="/terms.php">이용약관</a><a href="/privacy.php">개인정보처리방침</a><a href="/terms.php#policy">운영정책</a></div>
    </div>
  </div>
  <div class="wrap foot-copy">© <?= date('Y') ?> <?= e(brand()) ?>. All rights reserved.</div>
</footer>
<div class="float-cta">
  <a class="fc-chat" href="/inquiry.php" data-chat>채팅 상담</a>
  <a class="fc-go" href="/contract/">2분 만에 계약하기</a>
</div>
<script src="/assets/js/app.js?v=1" defer></script>
<?php if ($chKey): ?>
<script>(function(){var w=window;if(w.ChannelIO)return;var ch=function(){ch.c(arguments)};ch.q=[];ch.c=function(a){ch.q.push(a)};w.ChannelIO=ch;var s=document.createElement('script');s.async=true;s.src='https://cdn.channel.io/plugin/ch-plugin-web.js';document.head.appendChild(s);})();ChannelIO('boot',{pluginKey:<?= json_encode($chKey) ?>});</script>
<?php endif; ?>
<?= $opt['scripts'] ?? '' ?>
</body>
</html>
<?php
}
