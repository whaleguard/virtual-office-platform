<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
if (is_post() && input('act') === 'delete') {
    csrf_check();
    q('DELETE FROM quotes WHERE id = ? AND user_id = ?', [(int) input('id'), $uid]);
    flash('견적서를 삭제했어요. (사용한 크레딧은 복구되지 않아요)');
    redirect('/mypage/quotes.php');
}
$monthly = (int) setting('quote_monthly_credits', '30');
$used = (int) val('SELECT COUNT(*) FROM quotes WHERE user_id = ? AND DATE_FORMAT(created_at, "%Y-%m") = ?', [$uid, date('Y-m')]);
$left = max(0, $monthly - $used);
$list = rows('SELECT * FROM quotes WHERE user_id = ? ORDER BY id DESC LIMIT 100', [$uid]);
mp_head('견적서', 'quotes');
?>
<div class="mp-head"><div><h1>견적서</h1><p class="lead" style="margin-top:6px">거래처에 보낼 견적서를 만들고 보내요</p></div><a class="btn btn-gold <?= $left ? '' : 'disabled' ?>" href="<?= $left ? '/mypage/quote_edit.php' : '#' ?>" <?= $left ? '' : 'aria-disabled="true"' ?>>새 견적서 만들기</a></div>
<div class="panel" style="margin-top:0;display:flex;gap:12px;align-items:center;flex-wrap:wrap"><b>이번 달 크레딧 <?= $left ?>개 남았어요</b><span class="hint">크레딧 1개로 견적서 1장을 완성해요. 매달 1일에 <?= $monthly ?>개가 채워져요.</span></div>
<section class="panel">
  <?php if (!$list): ?><div class="empty">아직 만든 견적서가 없어요<br><span class="hint">사업자 정보는 계약에서 불러오니 품목과 금액만 적으면 돼요</span><br><a class="btn btn-sm btn-navy" style="margin-top:12px" href="/mypage/quote_edit.php">새 견적서 만들기</a></div>
  <?php else: ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>번호</th><th>거래처</th><th>건명</th><th>합계</th><th>작성일</th><th></th></tr></thead><tbody>
  <?php foreach ($list as $qq): ?><tr><td><?= e($qq['quote_no']) ?></td><td><?= e($qq['client_name']) ?></td><td><?= e($qq['title'] ?: '-') ?></td><td><b><?= won($qq['total']) ?></b></td><td><?= date_kr($qq['created_at']) ?></td>
    <td style="white-space:nowrap"><a class="btn btn-sm btn-line" href="/q.php?t=<?= e($qq['share_token']) ?>" target="_blank">보기·PDF</a> <a class="btn btn-sm btn-line" href="/mypage/quote_edit.php?id=<?= (int) $qq['id'] ?>">수정</a> <button type="button" class="btn btn-sm btn-line" data-copy="lk<?= (int) $qq['id'] ?>">링크 복사</button><input type="hidden" id="lk<?= (int) $qq['id'] ?>" value="<?= e(url('q.php?t=' . $qq['share_token'])) ?>">
      <form method="post" style="display:inline" data-confirm="삭제할까요? 한 번 더"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int) $qq['id'] ?>"><button type="submit" class="btn btn-sm btn-danger">삭제</button></form></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <?php endif; ?>
</section>
<?php mp_foot(); ?>
