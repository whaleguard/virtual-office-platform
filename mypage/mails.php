<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];

if (is_post()) {
    csrf_check();
    $m = row('SELECT * FROM mails WHERE id = ? AND user_id = ?', [(int) input('id'), $uid]);
    $act = input('act');
    if ($m && in_array($act, ['scan', 'forward', 'discard'], true) && $m['request_status'] !== 'requested') {
        update('mails', ['request' => $act, 'request_status' => 'requested', 'forward_address' => $act === 'forward' ? mb_substr((string) input('address'), 0, 250) : null, 'is_read' => 1], 'id = ?', [$m['id']]);
        flash(['scan' => '스캔을 요청했어요. 완료되면 여기서 PDF로 볼 수 있어요.', 'forward' => '착불 발송을 요청했어요.', 'discard' => '폐기를 요청했어요.'][$act]);
    }
    if ($act === 'read_all') { q('UPDATE mails SET is_read = 1 WHERE user_id = ?', [$uid]); flash('모두 읽음으로 표시했어요.'); }
    redirect('/mypage/mails.php');
}

if ($open = (int) input('open')) q('UPDATE mails SET is_read = 1 WHERE id = ? AND user_id = ?', [$open, $uid]);

$where = ['m.user_id = ?']; $p = [$uid];
if (input('from')) { $where[] = 'm.created_at >= ?'; $p[] = input('from') . ' 00:00:00'; }
if (input('to')) { $where[] = 'm.created_at <= ?'; $p[] = input('to') . ' 23:59:59'; }
if (input('st') === 'unread') $where[] = 'm.is_read = 0';
if (input('st') === 'read') $where[] = 'm.is_read = 1';
$page = max(1, (int) input('page', 1)); $per = 20;
$total = (int) val('SELECT COUNT(*) FROM mails m WHERE ' . implode(' AND ', $where), $p);
$list = rows('SELECT m.*, b.name bname, c.company_name FROM mails m JOIN branches b ON b.id = m.branch_id JOIN contracts c ON c.id = m.contract_id WHERE ' . implode(' AND ', $where) . ' ORDER BY m.id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per), $p);
$types = ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'];
$reqs = ['none' => '-', 'scan' => '스캔', 'forward' => '착불 발송', 'discard' => '폐기'];
mp_head('우편물 내역', 'mails');
?>
<div class="mp-head"><h1>우편물 내역</h1><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="read_all"><button class="btn btn-sm btn-line">모두 읽음</button></form></div>
<section class="panel" style="margin-top:0">
  <form class="filters">
    <div><label class="lbl" for="f1">시작일</label><input id="f1" class="inp" type="date" name="from" value="<?= e(input('from')) ?>"></div>
    <div><label class="lbl" for="f2">종료일</label><input id="f2" class="inp" type="date" name="to" value="<?= e(input('to')) ?>"></div>
    <div><label class="lbl" for="f3">상태</label><select id="f3" class="inp" name="st"><option value="">전체</option><option value="unread" <?= input('st') === 'unread' ? 'selected' : '' ?>>안읽음</option><option value="read" <?= input('st') === 'read' ? 'selected' : '' ?>>읽음</option></select></div>
    <button class="btn btn-sm btn-navy">조회</button><a class="btn btn-sm btn-line" href="/mypage/mails.php">초기화</a>
  </form>
  <div class="hint" style="margin-bottom:8px">총 <?= $total ?>개 · 우편물은 수령일로부터 30일간 보관됩니다.</div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>상태</th><th>사진</th><th>지점</th><th>상호명</th><th>발신인</th><th>종류</th><th>요청</th><th>업로드일</th><th></th></tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="9" class="empty">우편물이 없습니다.</td></tr><?php endif; ?>
    <?php foreach ($list as $m): ?>
      <tr<?= $open === (int) $m['id'] ? ' style="background:#FBF8F2"' : '' ?>>
        <td><?= $m['is_read'] ? '<span class="badge badge-gray">읽음</span>' : '<span class="badge badge-amber">안읽음</span>' ?></td>
        <td><?php if ($m['photo']): ?><a href="<?= e($m['photo']) ?>" target="_blank"><img class="mailthumb" src="<?= e($m['photo']) ?>" alt="봉투 사진"></a><?php else: ?>-<?php endif; ?></td>
        <td><?= e($m['bname']) ?></td><td><?= e($m['company_name'] ?: '-') ?></td><td><?= e($m['sender'] ?: '-') ?></td><td><?= $types[$m['mail_type']] ?></td>
        <td><?= $reqs[$m['request']] ?><?= $m['request_status'] === 'requested' ? ' <span class="badge badge-amber">처리중</span>' : ($m['request_status'] === 'done' ? ' <span class="badge badge-green">완료</span>' : '') ?><?php if ($m['scan_file']): ?><br><a class="link-u" href="<?= e($m['scan_file']) ?>" target="_blank">스캔본 보기</a><?php endif; ?></td>
        <td><?= date_kr($m['created_at'], 'Y.m.d H:i') ?></td>
        <td style="white-space:nowrap"><?php if ($m['request_status'] === 'none'): ?>
          <form method="post" style="display:inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><button class="btn btn-sm btn-line" name="act" value="scan">스캔</button></form>
          <button type="button" class="btn btn-sm btn-line" onclick="var r=document.getElementById('fw<?= (int) $m['id'] ?>');r.hidden=!r.hidden">착불 발송</button>
          <form method="post" style="display:inline" data-confirm="폐기할까요? 한 번 더"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="act" value="discard"><button type="submit" class="btn btn-sm btn-line">폐기</button></form>
        <?php endif; ?></td>
      </tr>
      <tr id="fw<?= (int) $m['id'] ?>" hidden><td colspan="9" style="background:var(--paper)"><form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="act" value="forward"><div style="flex:1;min-width:240px"><label class="lbl" for="ad<?= (int) $m['id'] ?>">받을 주소 (택배 착불)</label><input id="ad<?= (int) $m['id'] ?>" class="inp" style="width:100%" name="address" required></div><button class="btn btn-sm btn-navy">발송 요청</button></form></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?= paginate($total, $per, $page, '/mypage/mails.php?' . http_build_query(array_filter(['from' => input('from'), 'to' => input('to'), 'st' => input('st')]))) ?>
</section>
<?php mp_foot(); ?>
