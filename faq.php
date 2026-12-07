<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$faqs = rows('SELECT * FROM faqs ORDER BY sort, id');
$ld = ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)];
page_head('자주 묻는 질문', '비상주사무실 계약·사업자등록·우편물·실사에 관한 자주 묻는 질문', ['head' => '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>']);
?>
<section class="page-hero"><div class="wrap"><h1>자주 묻는 질문</h1><p>찾는 답이 없다면 채팅으로 물어보세요.</p></div></section>
<section class="wrap" style="max-width:960px;padding-top:32px">
  <div class="faq"><?php foreach ($faqs as $i => $f): ?><details id="q<?= (int) $f['id'] ?>"><summary>Q<?= $i + 1 ?>. <?= e($f['q']) ?></summary><p><?= nl2br(e($f['a'])) ?></p></details><?php endforeach; ?></div>
</section>
<?php page_foot(); ?>
