<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();
if (is_post()) {
    csrf_check();
    $st = input('status');
    if (in_array($st, ['requested', 'confirmed', 'done', 'cancelled'], true)) {
        $i = row('SELECT i.*, u.phone, u.name, b.name bname FROM inspections i JOIN users u ON u.id = i.user_id JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE i.id = ?', [(int) input('id')]);
        if ($i) {
            update('inspections', ['status' => $st], 'id = ?', [$i['id']]);
            if ($st === 'confirmed' && $i['phone']) alimtalk('inspection_set', $i['phone'], ['고객명' => $i['name'], '지점명' => $i['bname'], '일시' => $i['visit_date'] . ' ' . $i['visit_time'] . ' (확정)'], (int) $i['user_id']);
            flash('상태를 변경했어요.');
        }
    }
    redirect('/admin/inspections.php?' . http_build_query(['m' => input('m')]));
}
$month = preg_match('/^\d{4}-\d{2}$/', (string) input('m')) ? input('m') : date('Y-m');
$list = rows('SELECT i.*, b.name bname, c.room_no, c.company_name, c.ceo_name, c.ceo_phone FROM inspections i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE DATE_FORMAT(i.visit_date, "%Y-%m") = ? ORDER BY i.visit_date, i.visit_time', [$month]);
$byDate = []; foreach ($list as $i) $byDate[$i['visit_date']][] = $i;
ad_head('실사 예약', 'insp');
$first = strtotime($month . '-01'); $days = (int) date('t', $first); $pad = (int) date('w', $first);
?>
<div class="mp-head"><h1>실사 예약</h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="?m=<?= date('Y-m', strtotime('-1 month', $first)) ?>">← 이전</a><b style="padding:8px"><?= date('Y년 n월', $first) ?></b><a class="btn btn-sm btn-line" href="?m=<?= date('Y-m', strtotime('+1 month', $first)) ?>">다음 →</a></div></div>
<section class="panel" style="margin-top:0">
  <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;font-size:12px">
    <?php foreach (['일', '월', '화', '수', '목', '금', '토'] as $d): ?><div class="muted" style="text-align:center;padding:4px"><?= $d ?></div><?php endforeach; ?>
    <?php for ($i = 0; $i < $pad; $i++): ?><div></div><?php endfor; ?>
    <?php for ($d = 1; $d <= $days; $d++): $ds = $month . '-' . str_pad((string) $d, 2, '0', STR_PAD_LEFT); $ev = $byDate[$ds] ?? []; ?>
      <div style="min-height:72px;background:<?= $ds === date('Y-m-d') ? '#FBF4E6' : 'var(--paper)' ?>;border-radius:6px;padding:4px"><b><?= $d ?></b><?php foreach ($ev as $e): ?><div class="cal-ev" style="margin-top:2px;padding:2px 4px;border-radius:4px;background:<?= $e['status'] === 'confirmed' ? '#E5F0EA' : ($e['status'] === 'requested' ? '#FBF0DC' : '#eee') ?>"><?= e($e['visit_time']) ?> <span><?= e($e['bname']) ?></span></div><?php endforeach; ?></div>
    <?php endfor; ?>
  </div>
</section>
<section class="panel"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>일시</th><th>지점·호수</th><th>고객</th><th>세무서/담당</th><th>메모</th><th>상태</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="6" class="empty">이 달 예약이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $i): ?><tr><td><?= date_kr($i['visit_date'], 'm.d') ?> <?= e($i['visit_time']) ?></td><td><?= e($i['bname'] . ' ' . $i['room_no']) ?></td><td><?= e(($i['company_name'] ?: '') . ' ' . $i['ceo_name']) ?><br><small class="muted"><?= e($i['ceo_phone']) ?></small></td><td><?= e($i['tax_office'] . ' ' . $i['officer']) ?></td><td class="muted"><?= e($i['memo']) ?></td>
<td><form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><input type="hidden" name="m" value="<?= e($month) ?>"><?= ad_sel('status', ['requested' => '요청', 'confirmed' => '확정', 'done' => '완료', 'cancelled' => '취소'], $i['status']) ?><button class="btn btn-sm btn-line">변경</button></form></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php ad_foot(); ?>
