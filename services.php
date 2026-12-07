<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';

if (is_post()) {
    csrf_check();
    $u = require_login();
    $sid = (int) input('service_id');
    if (val('SELECT 1 FROM services WHERE id = ? AND active = 1', [$sid])) {
        q('INSERT IGNORE INTO cart_items (user_id, service_id) VALUES (?, ?)', [$u['id'], $sid]);
        flash('장바구니에 담았어요.');
    }
    redirect(input('go') === 'cart' ? '/cart.php' : $_SERVER['REQUEST_URI']);
}

$code = input('c');
$one = $code ? row('SELECT * FROM services WHERE code = ? AND active = 1', [$code]) : null;
$all = rows('SELECT * FROM services WHERE active = 1 ORDER BY sort');
page_head($one ? $one['name'] : '사업자 서비스');
?>
<section class="page-hero"><div class="wrap"><h1><?= e($one['name'] ?? '사업자 서비스') ?></h1><p><?= e($one['summary'] ?? '창업부터 운영까지 필요한 서비스를 한 곳에서.') ?></p></div></section>
<?php if ($one): ?>
<section class="wrap" style="padding-top:56px;display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
  <div class="box prose" style="flex:2 1 520px;margin:0;padding:40px"><?= $one['body'] ? md_lite($one['body']) : '<p>' . e($one['summary']) . '</p><p class="muted">상세 안내는 관리자에서 등록할 수 있습니다.</p>' ?></div>
  <aside class="box" style="flex:1 1 300px">
    <div class="muted" style="font-size:13px">이용 금액</div>
    <div style="font-family:var(--serif);font-size:32px;font-weight:700;margin:6px 0"><?= won($one['price']) ?></div>
    <div class="muted" style="font-size:13px"><?= e($one['price_note']) ?> · VAT 포함</div>
    <form method="post" style="display:grid;gap:8px;margin-top:20px"><?= csrf_field() ?><input type="hidden" name="service_id" value="<?= (int) $one['id'] ?>">
      <button class="btn btn-gold" name="go" value="cart">신청하기</button>
      <button class="btn btn-line" name="go" value="stay">장바구니 담기</button>
    </form>
  </aside>
</section>
<?php endif; ?>
<section class="sec wrap" style="padding-top:56px">
  <?php if ($one): ?><h2 class="h2" style="font-size:28px">다른 서비스</h2><?php endif; ?>
  <div class="aff-grid" style="margin-top:24px">
    <?php foreach ($all as $s): if ($one && $s['id'] == $one['id']) continue; ?>
      <div class="aff"><b><?= e($s['name']) ?></b><span class="muted" style="font-size:14px"><?= e($s['summary']) ?></span><span class="bn"><?= won($s['price']) ?> <small class="muted">(<?= e($s['price_note']) ?>)</small></span><a class="btn btn-line btn-sm" href="/services.php?c=<?= e($s['code']) ?>">자세히 보기</a></div>
    <?php endforeach; ?>
  </div>
</section>
<?php page_foot(); ?>
