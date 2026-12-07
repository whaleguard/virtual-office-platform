<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    $st = input('status');
    if (in_array($st, ['pending', 'approved', 'rejected', 'paid'], true)) update('quests', ['status' => $st, 'reason' => input('reason')], 'id = ?', [(int) input('id')]);
    flash('처리했어요.'); redirect('/admin/quests.php?st=' . urlencode((string) input('st_f')));
}
$st = input('st', 'pending');
$list = rows('SELECT q.*, u.email, u.name FROM quests q JOIN users u ON u.id = q.user_id ' . ($st ? 'WHERE q.status = ?' : '') . ' ORDER BY q.id DESC LIMIT 200', $st ? [$st] : []);
ad_head('퀘스트 검수', 'quests');
?>
<h1>퀘스트 검수</h1>
<p class="hint">기준: 전체공개 · 본문 500자 이상 · 추천 링크 포함 · 대가성 문구 · 직접 작성. 승인 후 포인트를 지급하면 '지급 완료'로 바꾸세요.</p>
<form class="filters"><?= ad_sel('st', ['pending' => '검수 대기', 'approved' => '승인', 'rejected' => '반려', 'paid' => '지급 완료', '' => '전체'], $st) ?><button class="btn btn-sm btn-navy">조회</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>월</th><th>회원</th><th>휴대폰</th><th>글 주소</th><th>보상</th><th>처리</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="6" class="empty">없습니다.</td></tr><?php endif; ?>
<?php foreach ($list as $q): ?><tr><td><?= e($q['month']) ?></td><td><?= e($q['name']) ?><br><small class="muted"><?= e($q['email']) ?></small></td><td><?= e(phone_fmt($q['phone'])) ?></td><td><a class="link-u" href="<?= e($q['url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(mb_strimwidth($q['url'], 0, 48, '…')) ?></a></td><td><?= won($q['reward']) ?></td>
<td><form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $q['id'] ?>"><input type="hidden" name="st_f" value="<?= e($st) ?>"><?= ad_sel('status', ['pending' => '대기', 'approved' => '승인', 'rejected' => '반려', 'paid' => '지급 완료'], $q['status']) ?><input class="inp" name="reason" value="<?= e($q['reason']) ?>" placeholder="반려 사유"><button class="btn btn-sm btn-line">저장</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
