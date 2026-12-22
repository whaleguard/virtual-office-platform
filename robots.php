<?php
/** /robots.txt — 사이트맵은 전체 주소로 적어야 검색엔진이 읽습니다 */
require __DIR__ . '/inc/boot.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
foreach (['/admin/', '/mypage/', '/contract/', '/install/', '/oauth/', '/partner/', '/owner/', '/cart.php', '/q.php'] as $p) echo "Disallow: $p\n";
echo "Allow: /owner/join.php\n\nSitemap: " . url('sitemap.xml') . "\n";
$daum = setting('daum_webmaster');
if (preg_match('/^#DaumWebMasterTool:[\x21-\x7E]+$/', $daum)) echo "\n$daum\n";
