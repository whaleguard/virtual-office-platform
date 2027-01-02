<?php
function page_head(string $title, string $desc = '', array $opt = []): void
{
    $u = user();
    $home = setting('seo_title') ?: brand() . ' — 비상주사무실 월 20,000원부터';
    $full = $title ? $title . ' | ' . brand() : $home;
    $desc = $desc ?: (setting('seo_description') ?: '집 주소 대신 쓰는 사업자 주소. 전국 지점 중 원하는 곳을 골라 24시간 온라인으로 바로 계약하세요.');
    $cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
    $cartCount = $u ? (int) val('SELECT COUNT(*) FROM cart_items WHERE user_id = ?', [$u['id']]) : 0;
    // 글·지역·서비스처럼 내용이 달라지는 주소만 구분해서 검색엔진에 알림
    $keep = array_filter(array_intersect_key($_GET, array_flip(['slug', 'type', 'region', 'c'])), 'is_string');
    $canon = url(ltrim((string) strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), '/')) . ($keep ? '?' . http_build_query($keep, '', '&', PHP_QUERY_RFC3986) : '');
    $ogImg = setting('og_image') ?: '/assets/img/gps-building.jpg';
    if ($ogImg[0] === '/') $ogImg = url(ltrim($ogImg, '/'));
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
<meta property="og:site_name" content="<?= e(brand()) ?>">
<?php if ($kw = setting('seo_keywords')): ?><meta name="keywords" content="<?= e($kw) ?>">
<?php endif; ?><meta property="og:image" content="<?= e($ogImg) ?>"><meta name="twitter:card" content="summary_large_image">
<?php if ($nv = setting('naver_verification')): ?><meta name="naver-site-verification" content="<?= e($nv) ?>">
<?php endif; ?><?php if ($gv = setting('google_verification')): ?><meta name="google-site-verification" content="<?= e($gv) ?>">
<?php endif; ?><?php if ($bv = setting('bing_verification')): ?><meta name="msvalidate.01" content="<?= e($bv) ?>">
<?php endif; ?><?php if (($ga = setting('ga4_id')) && preg_match('/^G-[A-Z0-9]+$/i', $ga)): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e($ga) ?>"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config',<?= json_encode($ga) ?>);</script>
<?php endif; ?><?php if (($wa = setting('naver_wa_id')) && preg_match('/^[a-z0-9]+$/i', $wa)): ?><script src="//wcs.naver.net/wcslog.js"></script><script>if(!wcs_add)var wcs_add={};wcs_add["wa"]=<?= json_encode($wa) ?>;if(window.wcs){wcs_do();}</script>
<?php endif; ?><?= setting('head_extra') /* 관리자 입력 원문 (관리자 전용 설정) */ ?>
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<link rel="canonical" href="<?= e($canon) ?>">
<meta property="og:url" content="<?= e($canon) ?>">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=18">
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
        <a class="btn-line-sm" href="<?= e(home_for($u['role'])) ?>"><?= e(['/admin/' => '관리자 화면', '/owner/' => '건물주 화면', '/partner/' => '지사 화면'][home_for($u['role'])] ?? '마이페이지') ?></a>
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
      <div><h4>로그인</h4><a href="/login.php">손님 로그인</a><a href="/register.php">회원가입</a><a href="/owner/login.php">건물주 로그인</a><a href="/owner/join.php">건물주 공간 등록</a></div>
      <div><h4>회사</h4><a href="/owner/terms.php">제휴 파트너 약관</a><a href="/inquiry.php?type=partnership">제휴 문의</a><a href="/terms.php">이용약관</a><a href="/privacy.php">개인정보처리방침</a><a href="/terms.php#policy">운영정책</a></div>
    </div>
  </div>
  <div class="wrap foot-copy">© <?= date('Y') ?> <?= e(brand()) ?>. All rights reserved. <a href="/admin/login.php" rel="nofollow">관리자</a></div>
</footer>
<?php
    $fKakao = setting('float_kakao', '0') === '1' && setting('float_kakao_url') !== '';
    $fPhoneNo = setting('float_phone_number') ?: setting('company_phone');
    $fPhone = setting('float_phone', '0') === '1' && preg_match('/\d/', $fPhoneNo);
    // 계약 중이거나 로그인해서 쓰는 화면에서는 입력칸을 가리므로 계약 버튼을 띄우지 않음
    $fGo = setting('float_contract', '1') === '1' && !preg_match('#^/(contract|mypage|owner|partner|cart\.php)#', $_SERVER['SCRIPT_NAME'] ?? '');
    $fBot = setting('float_bot', '1') === '1';
    $fPos = setting('float_position', 'right') === 'left' ? 'left' : 'right';
    ?>
<?php if ($fKakao || $fPhone || $fGo || $fBot || $chKey): ?>
<div class="fab fab-<?= $fPos ?>">
  <?php if ($fKakao): ?><a class="fab-btn fab-kakao" href="<?= e(setting('float_kakao_url')) ?>" target="_blank" rel="noopener" aria-label="카카오톡 채널 상담"><svg width="24" height="24" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 3C6.5 3 2 6.6 2 11c0 2.8 1.9 5.3 4.7 6.7l-1 3.7c-.1.3.3.6.6.4l4.4-2.9c.4 0 .9.1 1.3.1 5.5 0 10-3.6 10-8S17.5 3 12 3z"/></svg><span class="fab-tip">카카오톡 상담</span></a><?php endif; ?>
  <?php if ($fPhone): ?><a class="fab-btn fab-phone" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $fPhoneNo)) ?>" aria-label="전화 상담 <?= e($fPhoneNo) ?>"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg><span class="fab-tip"><?= e($fPhoneNo) ?></span></a><?php endif; ?>
  <?php if ($chKey): ?><a class="fab-btn fab-chat" href="/inquiry.php" data-chat aria-label="채팅 상담"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z"/></svg><span class="fab-tip">채팅 상담</span></a><?php endif; ?>
  <?php if ($fBot): ?><button type="button" class="fab-bot" data-bot-open aria-haspopup="dialog"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.8 7L3 21l2-6A8 8 0 1 1 21 12z"/></svg><span class="fab-t">질문하기</span></button><?php endif; ?>
  <?php if ($fGo): ?><a class="fab-go" href="/contract/">2분 만에 계약하기</a><?php endif; ?>
</div>
<?php endif; ?>
<?php if ($fBot): ?>
<section class="bot bot-<?= $fPos ?>" id="bot" role="dialog" aria-labelledby="bot-t" hidden>
  <header class="bot-h"><div><b id="bot-t">무엇이 궁금하세요?</b><small>자주 묻는 질문에 바로 답해 드려요</small></div><button type="button" class="bot-x" data-bot-close aria-label="닫기"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button></header>
  <div class="bot-log" role="log" aria-live="polite" tabindex="0" aria-label="대화 내용"></div>
  <form class="bot-f"><input class="inp" name="q" maxlength="100" autocomplete="off" placeholder="예: 부산에 지점 있나요?" aria-label="질문 입력"><button class="btn btn-navy">보내기</button></form>
</section>
<?php endif; ?>
<script src="/assets/js/app.js?v=5" defer></script>
<?php if ($chKey): ?>
<script>(function(){var w=window;if(w.ChannelIO)return;var ch=function(){ch.c(arguments)};ch.q=[];ch.c=function(a){ch.q.push(a)};w.ChannelIO=ch;var s=document.createElement('script');s.async=true;s.src='https://cdn.channel.io/plugin/ch-plugin-web.js';document.head.appendChild(s);})();ChannelIO('boot',{pluginKey:<?= json_encode($chKey) ?>});</script>
<?php endif; ?>
<?= $opt['scripts'] ?? '' ?>
</body>
</html>
<?php
}
