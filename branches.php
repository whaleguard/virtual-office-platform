<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$byRegion = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) $byRegion[$b['region']][] = $b;
// 바로 계약할 수 있는 지점이 있는 지역을 먼저 보여 줌
$openRegion = (string) val('SELECT region FROM branches WHERE active = 1 AND accept_contracts = 1 ORDER BY sort, id LIMIT 1');
$req = input('region');
$first = ($req && isset($byRegion[$req])) ? $req : ($openRegion ?: (array_key_first($byRegion) ?: '서울'));
page_head('전국 지점 찾기', '전국 비상주사무실 지점 위치와 주소를 지도에서 확인하세요.');
?>
<section class="page-hero"><div class="wrap"><h1>전국 지점 찾기</h1><p>지역별 지점을 살펴보세요. ‘계약하기’가 보이는 지점은 바로 계약할 수 있고, 나머지는 문의를 남겨 주시면 안내해 드려요.</p></div></section>
<section class="wrap" style="padding-top:24px">
  <?php $mapRegions = $byRegion; $mapFirst = $first; include __DIR__ . '/inc/branch_map.php'; ?>
</section>
<?php page_foot(); ?>
