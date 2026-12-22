<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$l = require_landlord();
$st = input('st') === 'signed' ? 'signed' : 'pending';
$list = rows('SELECT s.id, s.status, s.signed_at, s.sign_name, s.created_at, c.room_no, c.company_name, c.ceo_name, c.biz_type, c.cycle, c.start_date, c.end_date, c.industries, b.name bname
    FROM landlord_tenant_signs s JOIN contracts c ON c.id = s.contract_id JOIN branches b ON b.id = s.branch_id WHERE s.landlord_id = ? AND s.status = ? ORDER BY s.id ' . ($st === 'pending' ? 'ASC' : 'DESC') . ' LIMIT 200', [$l['id'], $st]);
$cnt = array_column(rows('SELECT status, COUNT(*) n FROM landlord_tenant_signs WHERE landlord_id = ? GROUP BY status', [$l['id']]), 'n', 'status');
lo_head('계약 서명', 'contracts', $l);
?>
<div class="mp-head"><h1>계약 서명</h1></div>
<p class="hint" style="margin-top:-8px">새 고객이 계약하면 카톡으로 서명 링크가 가요. 여기서도 바로 서명할 수 있어요. 고객 한 명마다 주소지 사용 승낙서에 한 번 서명합니다.</p>
<div class="tabs" style="margin-top:8px"><a class="<?= $st === 'pending' ? 'on' : '' ?>" href="?">서명할 계약 <?= (int) ($cnt['pending'] ?? 0) ?></a><a class="<?= $st === 'signed' ? 'on' : '' ?>" href="?st=signed">서명 완료 <?= (int) ($cnt['signed'] ?? 0) ?></a></div>
<section class="panel" style="margin-top:12px"><div class="tbl-wrap"><table class="tbl"><thead><tr><th>계약일</th><th>지점·호수</th><th>고객</th><th>업종</th><th>이용 기간</th><th><?= $st === 'pending' ? '' : '서명' ?></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="6" class="empty"><?= $st === 'pending' ? '서명할 계약이 없어요.' : '아직 서명한 계약이 없어요.' ?></td></tr><?php endif; ?>
<?php foreach ($list as $r): ?><tr><td><?= date_kr($r['created_at'], 'y.m.d') ?></td><td><?= e($r['bname']) ?> <b><?= e($r['room_no']) ?></b></td><td><?= e($r['company_name'] ?: '(설립 예정)') ?><br><small class="muted">대표 <?= e($r['ceo_name']) ?> · <?= $r['biz_type'] === 'corp' ? '법인' : '개인' ?></small></td><td class="muted"><?= e(str_replace(',', ', ', $r['industries'])) ?></td><td><?= date_kr($r['start_date'], 'y.m.d') ?> ~ <?= date_kr($r['end_date'], 'y.m.d') ?></td>
  <td><?php if ($r['status'] === 'pending'): ?><a class="btn btn-sm btn-navy" href="/owner/sign.php?id=<?= (int) $r['id'] ?>">확인하고 서명</a><?php else: ?><a class="link-u" href="/owner/sign.php?id=<?= (int) $r['id'] ?>"><?= date_kr($r['signed_at'], 'y.m.d') ?> 서명</a><?php endif; ?></td></tr><?php endforeach; ?>
</tbody></table></div></section>
<?php lo_foot(); ?>
