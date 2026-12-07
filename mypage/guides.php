<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = mp_head('홍보 소재', 'guides');
$list = rows('SELECT * FROM guides ORDER BY month DESC, id DESC LIMIT 24');
$open = (int) input('id', $list[0]['id'] ?? 0);
?>
<div class="mp-head"><div><h1>홍보 소재</h1><p class="lead" style="margin-top:6px">매달 이런 소재로 홍보하면 좋아요. 골라서 내 채널에 활용해 보세요.</p></div></div>
<?php if (!$list): ?><div class="panel empty">아직 등록된 소재가 없어요.</div><?php endif; ?>
<?php foreach ($list as $g): ?>
  <section class="panel" style="margin-top:<?= $g === $list[0] ? '0' : '16px' ?>">
    <div class="panel-head"><div><div class="hint"><?= e(str_replace('-', '년 ', $g['month'])) ?>월</div><h2><?= e($g['title']) ?></h2></div><a class="btn btn-sm btn-line" href="?id=<?= (int) $g['id'] ?>"><?= $open === (int) $g['id'] ? '펼침' : '자세히' ?></a></div>
    <?php if ($open === (int) $g['id']): ?><div style="font-size:15px;line-height:1.9;white-space:pre-line"><?= e($g['body']) ?></div><?php else: ?><p class="muted" style="margin:0"><?= e(mb_strimwidth($g['body'], 0, 140, '…')) ?></p><?php endif; ?>
  </section>
<?php endforeach; ?>
<?php mp_foot(); ?>
