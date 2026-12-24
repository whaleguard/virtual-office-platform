<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$services = rows('SELECT * FROM services WHERE active = 1 ORDER BY sort');
page_head('가격 안내', '비상주사무실 개인 월 20,000원, 법인 월 33,000원부터 (1년 결제 기준). 부가세 포함, 보증금 없음.');
?>
<section class="page-hero"><div class="wrap"><h1>보이는 가격 그대로</h1><p>부가세 포함 · 보증금 0원 · 사업자등록 반려 시 100% 환불</p></div></section>
<section class="wrap" style="padding-top:56px">
  <div class="center">
    <div class="toggle" data-price-toggle role="group" aria-label="결제 주기">
      <button type="button" data-cycle="month" aria-pressed="false">월간 (약정 없음)</button>
      <button type="button" data-cycle="year" class="on" aria-pressed="true">연간 · 최대 <?= e(setting('yearly_max_discount', '50')) ?>% 할인</button>
    </div>
  </div>
  <?php include __DIR__ . '/inc/plans.php'; ?>
</section>
<section class="sec wrap">
  <div class="eyebrow">By branch</div>
  <h2 class="h2">지점별 가격</h2>
  <p class="lead">지점마다 가격이 다를 수 있어요. 모든 금액은 VAT 포함입니다.</p>
  <div class="box tbl-wrap" style="margin-top:28px">
    <table class="tbl">
      <thead><tr><th>지점</th><th>개인 · 연간</th><th>법인 · 연간</th><th>개인 · 월간</th><th>법인 · 월간</th><th></th></tr></thead>
      <tbody>
      <?php foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY accept_contracts DESC, sort, id') as $b): ?>
        <tr><td><b><?= e($b['name']) ?></b><div class="muted" style="font-size:12px"><?= e($b['address']) ?></div></td>
        <td><?= won($b['price_personal_year']) ?></td><td><?= won($b['price_corp_year']) ?></td><td><?= won($b['price_personal_month']) ?></td><td><?= won($b['price_corp_month']) ?></td>
        <td><?php if ($b['accept_contracts']): ?><a class="btn btn-navy btn-sm" href="/contract/?branch=<?= (int) $b['id'] ?>">계약하기</a><?php else: ?><a class="btn btn-line btn-sm" href="<?= e(branch_inquiry_url($b)) ?>">입점 문의</a><?php endif; ?></td></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php if ($services): ?>
<section class="sec wrap">
  <div class="eyebrow">Add-ons</div>
  <h2 class="h2">사업자 부가서비스</h2>
  <div class="aff-grid" style="margin-top:28px">
    <?php foreach ($services as $s): ?>
      <div class="aff"><b><?= e($s['name']) ?></b><span class="muted" style="font-size:14px"><?= e($s['summary']) ?></span><span class="bn"><?= won($s['price']) ?> <small class="muted">(<?= e($s['price_note']) ?>)</small></span><a class="btn btn-line btn-sm" href="/services.php?c=<?= e($s['code']) ?>">자세히</a></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
<?php page_foot(); ?>
