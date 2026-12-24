<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$doc = setting('terms_body');
page_head('이용약관');
?>
<section class="page-hero"><div class="wrap"><h1>이용약관 · 운영정책</h1></div></section>
<div class="prose">
<?php if ($doc): echo md_lite($doc); else: ?>
<?php if (in_array(user()['role'] ?? '', ['admin', 'staff'], true)): ?><p class="muted">※ 관리자에게만 보이는 안내: 아래는 기본 문구입니다. 법률 검토를 거친 약관을 관리자 › 설정에 넣어 주세요.</p><?php endif; ?>
<h2>제1조 (목적)</h2><p>이 약관은 <?= e(setting('company_name')) ?>(이하 "회사")가 제공하는 비상주사무실 임대 및 부가서비스의 이용 조건과 절차를 정합니다.</p>
<h2>제2조 (서비스 내용)</h2><ul><li>사업자등록용 주소 및 임대차계약서 제공</li><li>우편물 수령·알림·발송 대행</li><li>세무서 실사 응대</li><li>회의실 등 부가서비스</li></ul>
<h2>제3조 (계약 및 결제)</h2><p>계약은 온라인 결제 및 전자서명으로 성립하며, 표시 가격은 부가가치세를 포함합니다.</p>
<h2>제4조 (환불)</h2><p>사업자등록이 반려된 경우 반려 통지서 제출 시 결제 금액 전액을 환불합니다. 그 외 중도 해지 시 환불 기준은 별도 고지에 따릅니다.</p>
<h2>제5조 (이용 제한)</h2><p>허위 정보로 계약하거나 불법 목적으로 주소를 사용하는 경우 계약을 해지할 수 있습니다.</p>
<h2 id="policy">운영정책</h2><p>우편물은 수령일로부터 30일간 보관하며, 이후 고객 요청이 없으면 폐기될 수 있습니다.</p>
<?php endif; ?>
</div>
<?php page_foot(); ?>
