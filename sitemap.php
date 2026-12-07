<?php
require __DIR__ . '/inc/boot.php';
header('Content-Type: application/xml; charset=utf-8');
$urls = ['', 'pricing.php', 'branches.php', 'virtual-office.php', 'shared-office.php', 'industry.php', 'services.php', 'faq.php', 'blog.php', 'blog.php?type=resource', 'blog.php?type=template', 'terms.php', 'privacy.php'];
foreach (rows('SELECT code FROM services WHERE active = 1') as $s) $urls[] = 'services.php?c=' . $s['code'];
foreach (rows('SELECT DISTINCT region FROM branches WHERE active = 1') as $r) $urls[] = 'branches.php?region=' . rawurlencode($r['region']);
$posts = rows('SELECT slug, created_at FROM posts WHERE published = 1 ORDER BY id DESC LIMIT 1000');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) echo '<url><loc>' . e(url($u)) . '</loc></url>' . "\n";
foreach ($posts as $p) echo '<url><loc>' . e(url('blog.php?slug=' . rawurlencode($p['slug']))) . '</loc><lastmod>' . date('Y-m-d', strtotime($p['created_at'])) . '</lastmod></url>' . "\n";
echo '</urlset>';
