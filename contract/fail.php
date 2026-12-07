<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
$msg = (string) input('message', '결제가 취소되었거나 실패했어요.');
$order = (string) input('orderId');
page_head('결제 실패');
?>
<section class="wrap" style="max-width:560px;padding-top:56px">
  <div class="box center">
    <h1 class="h2" style="margin:0;font-size:26px">결제가 완료되지 않았어요</h1>
    <p class="lead"><?= e($msg) ?> <?= input('code') ? '(' . e(input('code')) . ')' : '' ?></p>
    <div style="display:flex;gap:10px;justify-content:center;margin-top:20px;flex-wrap:wrap">
      <?php if ($order): ?><a class="btn btn-navy" href="/contract/pay.php?order=<?= e(urlencode($order)) ?>">다시 결제하기</a><?php endif; ?>
      <a class="btn btn-line" href="/mypage/">마이페이지</a>
    </div>
  </div>
</section>
<?php page_foot(); ?>
