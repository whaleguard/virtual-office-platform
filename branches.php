<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$byRegion = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) $byRegion[$b['region']][] = $b;
$req = input('region');
$first = ($req && isset($byRegion[$req])) ? $req : (array_key_first($byRegion) ?: '서울');
page_head('전국 지점 찾기', '전국 비상주사무실 지점 위치와 주소를 지도에서 확인하세요.');
?>
<section class="page-hero"><div class="wrap"><h1>전국 지점 찾기</h1><p>모든 지점의 실제 위치를 지도에서 확인하고 바로 계약하세요.</p></div></section>
<section class="wrap" style="padding-top:24px">
  <?php $mapRegions = $byRegion; $mapFirst = $first; include __DIR__ . '/inc/branch_map.php'; ?>
</section>
<?php page_foot(); ?>
