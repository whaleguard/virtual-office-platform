<?php
require __DIR__ . '/inc/boot.php';
require __DIR__ . '/inc/layout.php';
$u = require_login();

if (is_post()) {
    csrf_check();
    if (input('act') === 'remove') {
        q('DELETE FROM cart_items WHERE id = ? AND user_id = ?', [(int) input('id'), $u['id']]);
        redirect('/cart.php');
    }
    if (input('act') === 'checkout') {
        $items = rows('SELECT s.* FROM cart_items c JOIN services s ON s.id = c.service_id WHERE c.user_id = ? AND s.active = 1', [$u['id']]);
        if (!$items) redirect('/cart.php');
        // 서비스별 주문 생성, 첫 주문에 결제 연결 (묶음 결제)
        $orderId = new_order_id('SV');
        $total = 0; $first = null; $names = [];
        foreach ($items as $s) {
            $oid = insert('service_orders', ['user_id' => $u['id'], 'service_id' => $s['id'], 'payment_order_id' => $orderId, 'amount' => $s['price'], 'form_data' => json_encode(['memo' => input('memo')], JSON_UNESCAPED_UNICODE)]);
            $first = $first ?? $oid; $total += (int) $s['price']; $names[] = $s['name'];
        }
        $name = $names[0] . (count($names) > 1 ? ' 외 ' . (count($names) - 1) . '건' : '');
        insert('payments', ['order_id' => $orderId, 'user_id' => $u['id'], 'service_order_id' => $first, 'order_name' => $name, 'amount' => $total, 'buyer_name' => $u['name']]);
        q('DELETE FROM cart_items WHERE user_id = ?', [$u['id']]);
        redirect('/contract/pay.php?order=' . urlencode($orderId));
    }
}
$items = rows('SELECT c.id cid, s.* FROM cart_items c JOIN services s ON s.id = c.service_id WHERE c.user_id = ?', [$u['id']]);
$total = array_sum(array_column($items, 'price'));
page_head('장바구니');
?>
<section class="wrap" style="padding-top:48px;max-width:860px">
  <h1 class="h2" style="margin:0 0 24px">장바구니</h1>
  <div class="box">
    <?php if (!$items): ?><div class="empty">담긴 서비스가 없어요. <a class="link-u" href="/services.php">사업자 서비스 둘러보기</a></div>
    <?php else: ?>
      <div class="tbl-wrap"><table class="tbl" style="min-width:0"><thead><tr><th>서비스</th><th>금액</th><th></th></tr></thead><tbody>
      <?php foreach ($items as $i): ?><tr><td><b><?= e($i['name']) ?></b><div class="muted" style="font-size:12px"><?= e($i['price_note']) ?></div></td><td><?= won($i['price']) ?></td>
        <td style="text-align:right"><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="remove"><input type="hidden" name="id" value="<?= (int) $i['cid'] ?>"><button class="btn btn-sm btn-line">삭제</button></form></td></tr><?php endforeach; ?>
      </tbody></table></div>
      <form method="post" style="margin-top:20px"><?= csrf_field() ?><input type="hidden" name="act" value="checkout">
        <div class="field"><label for="memo">요청사항 (선택)</label><textarea id="memo" class="inp" name="memo" placeholder="담당자에게 전달할 내용을 적어 주세요"></textarea></div>
        <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap"><div>합계 <b style="font-family:var(--serif);font-size:26px"><?= won($total) ?></b> <span class="muted" style="font-size:13px">VAT 포함</span></div><button class="btn btn-gold btn-lg">결제하기</button></div>
      </form>
    <?php endif; ?>
  </div>
</section>
<?php page_foot(); ?>
