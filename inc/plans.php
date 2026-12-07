<?php
/** 요금제 카드 (index, pricing 공용). $minP 필요 */
$minP = $minP ?? row('SELECT MIN(price_personal_year) py, MIN(price_corp_year) cy, MIN(price_personal_month) pm, MIN(price_corp_month) cm FROM branches WHERE active = 1');
$pyM = (int) round($minP['py'] / 12); $cyM = (int) round($minP['cy'] / 12);
?>
<div class="plans">
  <div class="plan">
    <h3>개인사업자</h3>
    <div><span class="price" data-price data-year="<?= e(number_format($pyM)) ?>원" data-month="<?= e(number_format((int) $minP['pm'])) ?>원"><?= number_format($pyM) ?>원</span><span class="per"> /월</span></div>
    <div class="note" data-price data-year="연 <?= e(number_format((int) $minP['py'])) ?>원 일시 결제 · VAT 포함" data-month="매달 자동 결제 · 약정 없음 · VAT 포함">연 <?= number_format((int) $minP['py']) ?>원 일시 결제 · VAT 포함</div>
    <ul><li>사업자등록 주소 + 임대차계약서</li><li>간편 온라인 전자계약</li><li>우편물 도착 알림톡</li><li>결제·계약 내역 대시보드</li><li>부가서비스 할인 (우편물·인허가)</li></ul>
    <a class="btn btn-line" data-plan-link href="/contract/?type=personal&cycle=year">이 요금제로 시작</a>
  </div>
  <div class="plan dark">
    <span class="tag">가장 많이 선택</span>
    <h3>법인사업자</h3>
    <div><span class="price" data-price data-year="<?= e(number_format($cyM)) ?>원" data-month="<?= e(number_format((int) $minP['cm'])) ?>원"><?= number_format($cyM) ?>원</span><span class="per"> /월</span></div>
    <div class="note" data-price data-year="연 <?= e(number_format((int) $minP['cy'])) ?>원 일시 결제 · VAT 포함" data-month="매달 자동 결제 · 약정 없음 · VAT 포함">연 <?= number_format((int) $minP['cy']) ?>원 일시 결제 · VAT 포함</div>
    <ul><li>법인 본점 주소 등기 가능</li><li>간편 온라인 전자계약</li><li>우편물 도착 알림톡</li><li>결제·계약 내역 대시보드</li><li>부가서비스 할인 (우편물·인허가)</li></ul>
    <a class="btn btn-gold" data-plan-link href="/contract/?type=corp&cycle=year">이 요금제로 시작</a>
  </div>
  <div class="plan">
    <h3>10개 이상 · 기업</h3>
    <div><span class="price">별도 협의</span></div>
    <div class="note">규모별 맞춤 견적 · VAT 포함</div>
    <ul><li>다지점 일괄 계약</li><li>전담 매니저 배정</li><li>세금계산서 통합 발행</li><li>가장 낮은 개당 단가</li><li>부가서비스 할인</li></ul>
    <a class="btn btn-line" href="/inquiry.php?type=enterprise">견적 문의</a>
  </div>
</div>
