<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
$where = ['p.status <> "ready"']; $pr = [];
if ($st = input('st')) { $where[0] = 'p.status = ?'; $pr[] = $st; }
if ($qq = input('q')) { $where[] = '(p.order_id LIKE ? OR p.order_name LIKE ? OR u.email LIKE ? OR p.buyer_name LIKE ?)'; for ($i = 0; $i < 4; $i++) $pr[] = "%$qq%"; }
if ($f = input('from')) { $where[] = 'p.created_at >= ?'; $pr[] = "$f 00:00:00"; }
if ($t = input('to')) { $where[] = 'p.created_at <= ?'; $pr[] = "$t 23:59:59"; }
$w = implode(' AND ', $where);
$page = max(1, (int) input('page', 1)); $per = 40;
$total = (int) val("SELECT COUNT(*) FROM payments p JOIN users u ON u.id = p.user_id WHERE $w", $pr);
$sum = (int) val("SELECT COALESCE(SUM(p.amount - p.refunded_amount),0) FROM payments p JOIN users u ON u.id = p.user_id WHERE $w AND p.status = 'done'", $pr);
$list = rows("SELECT p.*, u.email FROM payments p JOIN users u ON u.id = p.user_id WHERE $w ORDER BY p.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $pr);
ad_head('결제', 'payments');
?>
<div class="mp-head"><h1>결제 (<?= number_format($total) ?>)</h1><div>완료 합계 <b><?= won($sum) ?></b></div></div>
<form class="filters"><?= ad_sel('st', ['' => '전체', 'done' => '완료', 'waiting_deposit' => '입금대기', 'failed' => '실패', 'cancelled' => '취소', 'refunded' => '환불'], input('st')) ?><input class="inp" type="date" name="from" value="<?= e(input('from')) ?>" aria-label="시작일"><input class="inp" type="date" name="to" value="<?= e(input('to')) ?>" aria-label="종료일"><input class="inp" name="q" value="<?= e(input('q')) ?>" placeholder="주문번호·상품·이메일·구매자"><button class="btn btn-sm btn-navy">검색</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>주문번호</th><th>상태</th><th>상품</th><th>구매자</th><th>수단</th><th>금액</th><th>일시</th><th></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="8" class="empty">결제가 없습니다.</td></tr><?php endif; ?>
<?php foreach ($list as $p): ?><tr><td><?= e($p['order_id']) ?></td><td><?= badge($p['status']) ?></td><td><?= e($p['order_name']) ?></td><td><?= e($p['buyer_name']) ?><br><small class="muted"><?= e($p['email']) ?></small></td><td><?= e($p['method'] ?: '-') ?></td><td><b><?= won($p['amount']) ?></b><?php if ($p['refunded_amount'] && $p['status'] === 'done'): ?><br><small class="err">환불 <?= won($p['refunded_amount']) ?></small><?php endif; ?></td><td><?= date_kr($p['paid_at'] ?: $p['created_at'], 'y.m.d H:i') ?></td>
<td><?php if ($p['contract_id']): ?><a class="btn btn-sm btn-line" href="/admin/contracts.php?id=<?= (int) $p['contract_id'] ?>">계약</a><?php endif; ?><?php if ($p['receipt_url']): ?> <a class="btn btn-sm btn-line" target="_blank" rel="noopener" href="<?= e($p['receipt_url']) ?>">영수증</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= paginate($total, $per, $page, '/admin/payments.php?' . http_build_query(array_filter(['st' => input('st'), 'q' => input('q'), 'from' => input('from'), 'to' => input('to')]))) ?></div>
<?php ad_foot(); ?>
