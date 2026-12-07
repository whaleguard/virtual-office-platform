<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = mp_head('사업자 서비스', 'services');
$list = rows('SELECT o.*, s.name, s.price_note FROM service_orders o JOIN services s ON s.id = o.service_id WHERE o.user_id = ? AND o.status <> "pending" ORDER BY o.id DESC', [$u['id']]);
$labels = ['paid' => ['접수 완료', 'amber'], 'in_progress' => ['진행중', 'amber'], 'done' => ['완료', 'green'], 'cancelled' => ['취소', 'red']];
?>
<div class="mp-head"><h1>사업자 서비스</h1><a class="btn btn-line" href="/services.php">서비스 둘러보기</a></div>
<section class="panel" style="margin-top:0">
  <?php if (!$list): ?><div class="empty">아직 결제한 사업자 서비스가 없어요.<br><a class="btn btn-sm btn-gold" style="margin-top:12px" href="/services.php">사업자 서비스 둘러보기</a></div>
  <?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>서비스</th><th>금액</th><th>신청일</th><th>상태</th><th>담당자 메모</th></tr></thead><tbody>
  <?php foreach ($list as $o): [$l, $c] = $labels[$o['status']] ?? [$o['status'], 'gray']; ?>
    <tr><td><b><?= e($o['name']) ?></b></td><td><?= won($o['amount']) ?></td><td><?= date_kr($o['created_at']) ?></td><td><span class="badge badge-<?= $c ?>"><?= $l ?></span></td><td class="muted"><?= e($o['admin_memo'] ?: '-') ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php mp_foot(); ?>
