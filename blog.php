<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

$slug = input('slug');
if ($slug !== '') {
    $p = row('SELECT * FROM posts WHERE slug = ? AND published = 1', [$slug]);
    if (!$p) { http_response_code(404); page_head('찾을 수 없음'); echo '<div class="prose"><h2>글을 찾을 수 없습니다.</h2><p><a class="link-u" href="/blog.php">목록으로</a></p></div>'; page_foot(); exit; }
    q('UPDATE posts SET views = views + 1 WHERE id = ?', [$p['id']]);
    $ld = ['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $p['title'], 'datePublished' => date('c', strtotime($p['created_at'])), 'publisher' => ['@type' => 'Organization', 'name' => brand()]];
    page_head($p['title'], $p['summary'], ['head' => '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . '</script>']);
    ?>
    <article class="prose">
      <a class="muted" href="/blog.php?type=<?= e($p['type']) ?>" style="font-size:14px">← 목록</a>
      <h1 style="font-family:var(--serif);font-size:36px;margin-top:16px"><?= e($p['title']) ?></h1>
      <div class="muted" style="font-size:13px;margin-top:8px"><?= date_kr($p['created_at']) ?> · 조회 <?= number_format((int) $p['views']) ?></div>
      <?php if ($p['thumb']): ?><img src="<?= e($p['thumb']) ?>" alt="" style="border-radius:16px;margin-top:24px"><?php endif; ?>
      <div style="margin-top:24px"><?= md_lite($p['body']) ?></div>
      <?php if ($p['attachment']): ?><p><a class="btn btn-navy" href="<?= e($p['attachment']) ?>" download>첨부파일 내려받기</a></p><?php endif; ?>
      <div class="box" style="margin-top:40px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap"><b>사업자 주소가 필요하신가요?</b><a class="btn btn-gold" href="/contract/">2분 만에 계약하기</a></div>
    </article>
    <?php page_foot(); exit;
}

$types = ['blog' => '블로그', 'resource' => '자료실', 'template' => '서류 템플릿', 'notice' => '공지사항'];
$type = array_key_exists(input('type'), $types) ? input('type') : 'blog';
$page = max(1, (int) input('page', 1)); $per = 12;
$total = (int) val('SELECT COUNT(*) FROM posts WHERE type = ? AND published = 1', [$type]);
$list = rows('SELECT * FROM posts WHERE type = ? AND published = 1 ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), [$type]);
page_head($types[$type]);
?>
<section class="page-hero"><div class="wrap"><h1><?= e($types[$type]) ?></h1><p>창업과 사업자 운영에 필요한 정보를 모았습니다.</p></div></section>
<section class="wrap" style="padding-top:32px">
  <div class="tabs" style="margin-top:0"><?php foreach ($types as $k => $v): ?><a class="<?= $k === $type ? 'on' : '' ?>" href="/blog.php?type=<?= $k ?>"><?= $v ?></a><?php endforeach; ?></div>
  <div class="grid3" style="margin-top:28px">
    <?php foreach ($list as $p): ?>
      <a class="card" href="/blog.php?slug=<?= e(urlencode($p['slug'])) ?>"><?php if ($p['thumb']): ?><img src="<?= e($p['thumb']) ?>" alt="" loading="lazy"><?php endif; ?><div class="card-b"><div class="card-no"><?= date_kr($p['created_at']) ?></div><h3><?= e($p['title']) ?></h3><p><?= e($p['summary']) ?></p></div></a>
    <?php endforeach; ?>
  </div>
  <?php if (!$list): ?><div class="empty">아직 등록된 글이 없어요.</div><?php endif; ?>
  <?= paginate($total, $per, $page, '/blog.php?type=' . $type) ?>
</section>
<?php page_foot(); ?>
