<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
$list = rows('SELECT n.*, u.email FROM notifications_log n LEFT JOIN users u ON u.id = n.user_id ORDER BY n.id DESC LIMIT 200');
ad_head('알림 로그', 'logs');
?>
<h1>알림 발송 로그</h1>
<div class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>일시</th><th>채널</th><th>템플릿</th><th>수신</th><th>회원</th><th>결과</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="6" class="empty">발송 기록이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $l): ?><tr><td><?= e($l['created_at']) ?></td><td><?= e($l['channel']) ?></td><td><?= e($l['template']) ?></td><td><?= e(phone_fmt($l['target'])) ?></td><td><?= e($l['email'] ?? '-') ?></td><td class="muted" style="max-width:320px;overflow:hidden;text-overflow:ellipsis"><?= e($l['result']) ?></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
