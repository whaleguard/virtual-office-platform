<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$doc = setting('privacy_body');
page_head('개인정보처리방침');
?>
<section class="page-hero"><div class="wrap"><h1>개인정보처리방침</h1></div></section>
<div class="prose">
<?php if ($doc): echo md_lite($doc); else: ?>
<?php if (in_array(user()['role'] ?? '', ['admin', 'staff'], true)): ?><p class="muted">※ 관리자에게만 보이는 안내: 아래는 기본 문구입니다. 실제 처리 현황에 맞는 내용을 관리자 › 설정에 넣어 주세요.</p><?php endif; ?>
<h2>1. 수집 항목</h2><p>필수: 이름, 이메일, 휴대폰 번호, 계약자 정보(상호, 대표자명, 생년월일, 주소) / 결제 시 결제수단 정보는 결제대행사가 처리합니다.</p>
<h2>2. 이용 목적</h2><p>계약 체결·이행, 우편물 알림, 세무서 실사 응대, 고객 상담, 법령상 의무 이행</p>
<h2>3. 보유 기간</h2><p>계약 종료 후 5년(전자상거래법·국세기본법 등 관계 법령에 따름)</p>
<h2>4. 제3자 제공 및 위탁</h2><ul><li>결제대행: 토스페이먼츠</li><li>알림톡 발송: 솔라피</li><li>지도: 카카오</li></ul>
<h2>5. 개인정보 보호책임자</h2><p><?= e(setting('company_ceo')) ?> · <?= e(setting('company_email')) ?></p>
<?php endif; ?>
</div>
<?php page_foot(); ?>
