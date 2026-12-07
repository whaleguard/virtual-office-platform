<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    $st = input('status');
    if (in_array($st, ['pending', 'paid', 'in_progress', 'done', 'cancelled'], true)) update('service_orders', ['status' => $st, 'admin_memo' => input('admin_memo')], 'id = ?', [(int) input('id')]);
    flash('저장했어요.'); redirect('/admin/orders.php?st=' . urlencode((string) input('st_f')));
}
$st = input('st', '');
$w = $st ? 'o.status = ?' : 'o.status <> "pending"'; $p = $st ? [$st] : [];
$list = rows("SELECT o.*, s.name sname, u.name uname, u.email, u.phone FROM service_orders o JOIN services s ON s.id = o.service_id JOIN users u ON u.id = o.user_id WHERE $w ORDER BY o.id DESC LIMIT 200", $p);
ad_head('서비스 주문', 'orders');
?>
<h1>사업자 서비스 주문</h1>
<form class="filters" style="margin-top:16px"><?= ad_sel('st', ['' => '전체 (미결제 제외)', 'paid' => '접수', 'in_progress' => '진행중', 'done' => '완료', 'cancelled' => '취소', 'pending' => '미결제'], $st) ?><button class="btn btn-sm btn-navy">조회</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>#</th><th>서비스</th><th>고객</th><th>금액</th><th>요청사항</th><th>신청일</th><th>상태 / 메모</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="7" class="empty">주문이 없습니다.</td></tr><?php endif; ?>
<?php foreach ($list as $o): $fd = json_decode((string) $o['form_data'], true) ?: []; ?><tr><td><?= (int) $o['id'] ?></td><td><b><?= e($o['sname']) ?></b></td><td><?= e($o['uname']) ?><br><small class="muted"><?= e($o['email'] . ' ' . $o['phone']) ?></small></td><td><?= won($o['amount']) ?></td><td class="muted"><?= e($fd['memo'] ?? '') ?></td><td><?= date_kr($o['created_at'], 'y.m.d') ?></td>
<td><form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $o['id'] ?>"><input type="hidden" name="st_f" value="<?= e($st) ?>"><?= ad_sel('status', ['pending' => '미결제', 'paid' => '접수', 'in_progress' => '진행중', 'done' => '완료', 'cancelled' => '취소'], $o['status']) ?><input class="inp" name="admin_memo" value="<?= e($o['admin_memo']) ?>" placeholder="고객에게 보이는 메모"><button class="btn btn-sm btn-line">저장</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
