<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$contracts = active_contracts($uid);
$times = array_filter(array_map('trim', explode(',', setting('inspection_times', '10:00,14:00'))));
$errors = [];
if (is_post()) {
    csrf_check();
    if (input('act') === 'cancel') {
        q('UPDATE inspections SET status = "cancelled" WHERE id = ? AND user_id = ? AND status IN ("requested","confirmed")', [(int) input('id'), $uid]);
        flash('예약을 취소했어요.'); redirect('/mypage/inspection.php');
    }
    $c = my_contract((int) input('contract_id'), $uid);
    $date = (string) input('visit_date'); $time = (string) input('visit_time');
    if (!$c || $c['status'] !== 'active') $errors[] = '계약을 선택해 주세요.';
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || strtotime($date) < strtotime('tomorrow')) $errors[] = '방문일은 내일 이후로 선택해 주세요.';
    elseif (in_array(date('N', strtotime($date)), ['6', '7'], true)) $errors[] = '주말은 예약할 수 없어요.';
    if (!in_array($time, $times, true)) $errors[] = '방문 시간을 선택해 주세요.';
    if (!$errors && val('SELECT 1 FROM inspections i JOIN contracts c ON c.id = i.contract_id WHERE c.branch_id = ? AND i.visit_date = ? AND i.visit_time = ? AND i.status IN ("requested","confirmed")', [$c['branch_id'], $date, $time])) $errors[] = '이미 예약된 시간이에요. 다른 시간을 골라 주세요.';
    if (!$errors) {
        insert('inspections', ['user_id' => $uid, 'contract_id' => $c['id'], 'visit_date' => $date, 'visit_time' => $time, 'tax_office' => input('tax_office'), 'officer' => input('officer'), 'memo' => mb_substr((string) input('memo'), 0, 500)]);
        if ($u['phone']) alimtalk('inspection_set', $u['phone'], ['고객명' => $u['name'], '지점명' => $c['bname'], '일시' => "$date $time"], $uid);
        flash('실사 방문 예약이 접수됐어요. 지점에서 확정되면 알려 드릴게요.');
        redirect('/mypage/inspection.php');
    }
}
$list = rows('SELECT i.*, b.name bname, c.room_no FROM inspections i JOIN contracts c ON c.id = i.contract_id JOIN branches b ON b.id = c.branch_id WHERE i.user_id = ? ORDER BY i.visit_date DESC LIMIT 30', [$uid]);
mp_head('세무서 실사 예약', 'inspection');
?>
<div class="mp-head"><h1>세무서 실사 예약</h1></div>
<div class="cols">
  <section class="panel" style="margin-top:0;flex:1 1 360px">
    <h2>방문 일정 예약</h2>
    <p class="hint">세무서에서 실사 연락을 받으면 담당 공무원과 정한 일정으로 예약해 주세요. 지점 담당자가 현장에서 응대합니다.</p>
    <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
    <?php if (!$contracts): ?><div class="empty">계약 중인 지점이 있어야 예약할 수 있어요.</div><?php else: ?>
    <form method="post" style="margin-top:16px"><?= csrf_field() ?>
      <div class="field"><label for="ct">계약 지점</label><select id="ct" class="inp" name="contract_id"><?php foreach ($contracts as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['bname'] . ' ' . $c['room_no'] . ($c['company_name'] ? ' · ' . $c['company_name'] : '')) ?></option><?php endforeach; ?></select></div>
      <div class="row2">
        <div class="field"><label for="vd">방문일</label><input id="vd" class="inp" type="date" name="visit_date" min="<?= date('Y-m-d', strtotime('tomorrow')) ?>" value="<?= e(input('visit_date')) ?>" required></div>
        <div class="field"><label for="vt">시간</label><select id="vt" class="inp" name="visit_time"><?php foreach ($times as $t): ?><option <?= input('visit_time') === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="row2">
        <div class="field"><label for="to">관할 세무서</label><input id="to" class="inp" name="tax_office" value="<?= e(input('tax_office')) ?>" placeholder="예) 부산진세무서"></div>
        <div class="field"><label for="of">담당 공무원 (선택)</label><input id="of" class="inp" name="officer" value="<?= e(input('officer')) ?>"></div>
      </div>
      <div class="field"><label for="mm">메모 (선택)</label><textarea id="mm" class="inp" name="memo" style="min-height:80px"><?= e(input('memo')) ?></textarea></div>
      <button class="btn btn-navy btn-block">예약 요청</button>
    </form>
    <?php endif; ?>
  </section>
  <section class="panel" style="margin-top:0;flex:1.4 1 420px">
    <h2>예약 내역</h2>
    <div class="tbl-wrap" style="margin-top:12px"><table class="tbl" style="min-width:520px"><thead><tr><th>일시</th><th>지점</th><th>세무서</th><th>상태</th><th></th></tr></thead><tbody>
    <?php if (!$list): ?><tr><td colspan="5" class="empty">예약 내역이 없어요.</td></tr><?php endif; ?>
    <?php foreach ($list as $i): ?><tr><td><?= date_kr($i['visit_date']) ?> <?= e($i['visit_time']) ?></td><td><?= e($i['bname']) ?> <?= e($i['room_no']) ?></td><td><?= e($i['tax_office'] ?: '-') ?></td><td><?= badge($i['status']) ?></td>
      <td><?php if (in_array($i['status'], ['requested', 'confirmed'], true) && $i['visit_date'] >= date('Y-m-d')): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="cancel"><input type="hidden" name="id" value="<?= (int) $i['id'] ?>"><button class="btn btn-sm btn-line">취소</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
  </section>
</div>
<?php mp_foot(); ?>
