<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = mp_head('제휴사 할인', 'affiliates');
$isMember = (bool) val('SELECT 1 FROM contracts WHERE user_id = ? AND status = "active"', [$u['id']]);
$active = rows('SELECT * FROM affiliates WHERE status = "active" ORDER BY sort, id');
$soon = rows('SELECT * FROM affiliates WHERE status = "soon" ORDER BY sort, id');
$open = (int) input('id');
?>
<div class="mp-head"><div><h1><?= e(brand()) ?> 회원만을 위한 제휴 혜택</h1><p class="hint" style="margin-top:6px">계약 중인 회원에게 쿠폰 코드와 신청 링크가 공개됩니다.</p></div></div>
<h2 style="font-size:15px;color:var(--green);margin:8px 0 12px">이용 가능 (<?= count($active) ?>)</h2>
<div class="aff-grid">
  <?php foreach ($active as $a): ?>
    <div class="aff">
      <?php if ($a['logo']): ?><img src="<?= e($a['logo']) ?>" alt="" style="height:28px;width:auto;object-fit:contain;align-self:flex-start"><?php endif; ?>
      <b><?= e($a['name']) ?></b><span class="muted" style="font-size:13px"><?= e($a['summary']) ?></span><span class="bn"><?= e($a['benefit']) ?></span>
      <?php if ($open === (int) $a['id']): ?>
        <?php if ($isMember): ?>
          <?php if ($a['body']): ?><div style="font-size:13px;line-height:1.7"><?= md_lite($a['body']) ?></div><?php endif; ?>
          <?php if ($a['coupon_code']): ?><div class="copybox"><input class="inp" id="cp<?= (int) $a['id'] ?>" value="<?= e($a['coupon_code']) ?>" readonly aria-label="쿠폰 코드"><button type="button" class="btn btn-sm btn-navy" data-copy="cp<?= (int) $a['id'] ?>">복사</button></div><?php endif; ?>
          <?php if ($a['url']): ?><a class="btn btn-sm btn-gold" href="<?= e($a['url']) ?>" target="_blank" rel="noopener">혜택 신청하기</a><?php endif; ?>
        <?php else: ?><p class="hint">계약 중인 회원만 이용할 수 있어요. <a class="link-u" href="/contract/">계약하기</a></p><?php endif; ?>
      <?php else: ?><a class="btn btn-sm btn-line" href="?id=<?= (int) $a['id'] ?>">혜택 보기</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php if ($soon): ?>
<h2 style="font-size:15px;color:var(--sub);margin:32px 0 12px">준비중 (<?= count($soon) ?>)</h2>
<div class="aff-grid"><?php foreach ($soon as $a): ?><div class="aff soon"><b><?= e($a['name']) ?></b><span class="muted" style="font-size:13px"><?= e($a['summary']) ?></span><span class="bn"><?= e($a['benefit']) ?></span></div><?php endforeach; ?></div>
<?php endif; ?>
<?php mp_foot(); ?>
