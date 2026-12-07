<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    $st = input('status');
    if (in_array($st, ['new', 'in_progress', 'done'], true)) update('inquiries', ['status' => $st, 'admin_memo' => input('admin_memo')], 'id = ?', [(int) input('id')]);
    flash('저장했어요.'); redirect('/admin/inquiries.php?' . http_build_query(['st' => input('st_f'), 'type' => input('type_f')]));
}
$w = ['1=1']; $p = [];
if ($s = input('st')) { $w[] = 'status = ?'; $p[] = $s; }
if ($t = input('type')) { $w[] = 'type = ?'; $p[] = $t; }
$list = rows('SELECT * FROM inquiries WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC LIMIT 200', $p);
$types = ['' => '전체 유형', 'industry' => '업종 상담', 'enterprise' => '기업 견적', 'partnership' => '제휴', 'general' => '일반'];
ad_head('문의', 'inq');
?>
<h1>문의</h1>
<form class="filters" style="margin-top:16px"><?= ad_sel('st', ['' => '전체 상태', 'new' => '신규', 'in_progress' => '진행중', 'done' => '완료'], input('st')) ?><?= ad_sel('type', $types, input('type')) ?><button class="btn btn-sm btn-navy">조회</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>유형</th><th>고객</th><th style="width:40%">내용</th><th>접수</th><th>처리</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="5" class="empty">문의가 없습니다.</td></tr><?php endif; ?>
<?php foreach ($list as $i): ?><tr><td><?= e($types[$i['type']] ?? $i['type']) ?><br><?= badge($i['status']) ?></td><td><?= e($i['name']) ?><br><small class="muted"><?= e($i['phone']) ?><br><?= e($i['email']) ?></small></td><td style="white-space:pre-line"><?= e($i['body']) ?></td><td><?= date_kr($i['created_at'], 'y.m.d H:i') ?></td>
<td><form method="post" style="display:grid;gap:6px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><input type="hidden" name="st_f" value="<?= e(input('st')) ?>"><input type="hidden" name="type_f" value="<?= e(input('type')) ?>"><?= ad_sel('status', ['new' => '신규', 'in_progress' => '진행중', 'done' => '완료'], $i['status']) ?><input class="inp" name="admin_memo" value="<?= e($i['admin_memo']) ?>" placeholder="메모"><button class="btn btn-sm btn-line">저장</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
