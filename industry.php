<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$all = rows('SELECT * FROM industries ORDER BY sort');
$groups = ['ok' => [], 'check' => [], 'no' => []];
foreach ($all as $i) $groups[$i['level']][] = $i;
page_head('업종 확인 · 신청 사례', '비상주사무실로 사업자등록이 가능한 업종인지 확인하세요.');
?>
<section class="page-hero"><div class="wrap"><h1>내 업종, 등록 가능할까요?</h1><p>업종명을 입력하거나 아래 목록에서 확인하세요.</p></div></section>
<section class="wrap" style="padding-top:48px;max-width:760px">
  <form class="check-card" data-industry-check style="max-width:none;box-shadow:none">
    <label class="lbl" for="iq">업종명</label>
    <div style="display:flex;gap:8px;margin-top:8px"><input id="iq" class="inp" type="text" placeholder="예) 구매대행, 앱 개발, 화장품" autocomplete="off"><button class="btn btn-navy" type="submit">확인</button></div>
    <div class="chips"><button type="button" class="chip">구매대행</button><button type="button" class="chip">유튜브</button><button type="button" class="chip">무역</button><button type="button" class="chip">카페</button></div>
    <div class="check-result" role="status" aria-live="polite"></div>
  </form>
</section>
<section class="sec wrap" style="padding-top:56px">
  <div class="grid4" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr))">
    <?php foreach (['ok' => ['lvl-ok', '바로 가능'], 'check' => ['lvl-check', '계약 전 확인 필요'], 'no' => ['lvl-no', '비상주로 어려움']] as $lv => [$cls, $title]): ?>
      <div class="lvl <?= $cls ?>"><h3>● <?= $title ?></h3>
        <ul style="padding-left:18px;margin:14px 0 0;line-height:1.9">
          <?php foreach ($groups[$lv] as $i): ?><li><b><?= e($i['name']) ?></b> <span class="muted" style="font-size:13px">— <?= e($i['example']) ?><?= $i['note'] ? ' · ' . e($i['note']) : '' ?></span></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="box" style="margin-top:24px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
    <div><b>목록에 없거나 헷갈리면</b><div class="muted" style="font-size:14px">업종 상담을 남겨 주시면 계약 전에 확인해 드립니다.</div></div>
    <a class="btn btn-navy" href="/inquiry.php?type=industry">업종 상담 요청</a>
  </div>
</section>
<?php page_foot(); ?>
