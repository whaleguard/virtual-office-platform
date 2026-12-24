<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];

if (is_post()) {
    csrf_check();
    $c = my_contract((int) input('id'), $uid);
    if ($c) {
        switch (input('act')) {
            case 'auto_renew':
                update('contracts', ['auto_renew' => $c['auto_renew'] ? 0 : 1], 'id = ?', [$c['id']]);
                flash($c['auto_renew'] ? '자동 갱신을 해제했어요. 만료일까지 이용할 수 있어요.' : '자동 갱신을 다시 켰어요.');
                break;
            case 'renew': // 연간 계약 수동 연장 결제
                if ($c['status'] === 'active' && $c['cycle'] === 'year') {
                    $orderId = new_order_id('RN');
                    insert('payments', ['order_id' => $orderId, 'user_id' => $uid, 'contract_id' => $c['id'], 'order_name' => $c['bname'] . ' 비상주사무실 연간 연장', 'amount' => $c['amount'], 'buyer_name' => $c['ceo_name']]);
                    redirect('/contract/pay.php?order=' . urlencode($orderId));
                }
                break;
            case 'cancel_request':
                insert('inquiries', ['type' => 'general', 'user_id' => $uid, 'name' => $u['name'], 'phone' => $u['phone'], 'email' => $u['email'],
                    'body' => '[해지 요청] 계약 ' . $c['doc_no'] . ' (' . $c['bname'] . ' ' . $c['room_no'] . ') 사유: ' . input('reason')]);
                notify_hq('inquiry_new', ['유형' => '해지 요청', '이름' => $u['name'], '연락처' => $u['phone']], "[해지 요청] {$u['name']} {$u['phone']} · 계약 {$c['doc_no']} · 관리자 › 문의에서 확인");
                update('contracts', ['auto_renew' => 0, 'cancel_reason' => mb_substr((string) input('reason'), 0, 250)], 'id = ?', [$c['id']]);
                flash('해지 요청이 접수됐어요. 담당자가 환불 금액과 절차를 안내해 드릴게요.');
                break;
            case 'update_company':
                update('contracts', ['company_name' => mb_substr((string) input('company_name'), 0, 100)], 'id = ?', [$c['id']]);
                flash('상호명을 저장했어요.');
                break;
        }
    }
    redirect('/mypage/contracts.php?tab=' . urlencode((string) input('tab', 'on')));
}

$tab = input('tab', 'on') === 'off' ? 'off' : 'on';
$where = $tab === 'on' ? 'c.status IN ("pending","paid","active")' : 'c.status IN ("ended","cancelled","refunded")';
$list = rows("SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND $where AND NOT (c.status = 'pending' AND c.created_at < DATE_SUB(NOW(), INTERVAL 3 DAY)) ORDER BY c.id DESC", [$uid]);
$q = trim((string) input('q'));
if ($q !== '') $list = array_values(array_filter($list, fn($c) => mb_strpos($c['ceo_name'] . $c['company_name'] . $c['room_no'], $q) !== false));
$done = (int) input('done');
mp_head('내 계약', 'contracts');
?>
<div class="mp-head"><h1>내 계약</h1><a class="btn btn-gold" href="/contract/">+ 새 지점 계약</a></div>
<?php if ($done): ?>
  <div class="panel" style="margin-top:0;background:#E8F1EC">
    <h2>계약 완료! 이제 사업자등록을 신청하세요</h2>
    <ol style="margin:12px 0 0;padding-left:20px;line-height:2;font-size:15px"><li><a class="link-u" href="/contract/doc.php?id=<?= $done ?>" target="_blank">계약서 PDF</a>를 내려받아요.</li><li>홈택스 › 신청/제출 › 사업자등록 신청에서 계약서를 첨부해요.</li><li>막히면 <a class="link-u" href="/mypage/bizreg.php">사업자등록 신청 도우미</a>를 따라 하세요.</li></ol>
  </div>
<?php endif; ?>
<section class="panel">
  <div class="panel-head">
    <form class="filters" style="margin:0"><input type="hidden" name="tab" value="<?= $tab ?>"><input class="inp" name="q" value="<?= e($q) ?>" placeholder="대표자명 · 상호명 · 호수"><button class="btn btn-sm btn-line">검색</button></form>
    <div class="tabs" style="margin:0"><a class="<?= $tab === 'on' ? 'on' : '' ?>" href="?tab=on">계약중</a><a class="<?= $tab === 'off' ? 'on' : '' ?>" href="?tab=off">종료</a></div>
  </div>
  <div class="hint" style="margin-bottom:8px">총 <?= count($list) ?>개</div>
  <div class="tbl-wrap"><table class="tbl">
    <thead><tr><th>상태</th><th>지점</th><th>호수</th><th>상호명</th><th>대표자명</th><th>시작일</th><th>다음결제일</th><th>결제주기</th><th></th></tr></thead>
    <tbody>
    <?php if (!$list): ?><tr><td colspan="9" class="empty">계약이 없습니다.</td></tr><?php endif; ?>
    <?php foreach ($list as $c): ?>
      <tr>
        <td><?= badge($c['status']) ?></td><td><?= e($c['bname']) ?></td><td><?= e($c['room_no'] ?: '-') ?></td><td><?= e($c['company_name'] ?: '-') ?></td><td><?= e($c['ceo_name']) ?></td>
        <td><?= date_kr($c['start_date']) ?></td><td><?= $c['status'] === 'active' && $c['renew_fails'] ? '<a class="err" href="/mypage/billing.php">결제 실패 · 카드 변경</a>' : ($c['status'] === 'active' && $c['auto_renew'] && $c['billing_key'] ? date_kr($c['next_billing_date']) : ($c['status'] === 'active' ? '만료 ' . date_kr($c['end_date']) : '-')) ?></td>
        <td><?= $c['cycle'] === 'month' ? '월간' : '연간' ?></td>
        <td style="white-space:nowrap">
          <?php if ($c['status'] === 'pending'): ?>
            <?php $po = val('SELECT order_id FROM payments WHERE contract_id = ? AND status <> "done" ORDER BY id DESC LIMIT 1', [$c['id']]); if ($po): ?><a class="btn btn-sm btn-navy" href="/contract/pay.php?order=<?= e(urlencode($po)) ?>">결제하기</a><?php endif; ?>
          <?php elseif ($c['status'] === 'paid'): ?><a class="btn btn-sm btn-gold" href="/contract/sign.php?id=<?= (int) $c['id'] ?>">서명하기</a>
          <?php elseif (in_array($c['status'], ['active', 'ended'], true)): ?>
            <a class="btn btn-sm btn-line" href="/contract/doc.php?id=<?= (int) $c['id'] ?>" target="_blank">계약서</a>
            <?php if ($c['status'] === 'active'): ?><button type="button" class="btn btn-sm btn-line" onclick="document.getElementById('m<?= (int) $c['id'] ?>').hidden=!document.getElementById('m<?= (int) $c['id'] ?>').hidden">관리</button><?php endif; ?>
          <?php endif; ?>
        </td>
      </tr>
      <?php if ($c['status'] === 'active'): ?>
      <tr id="m<?= (int) $c['id'] ?>" hidden><td colspan="9" style="background:var(--paper)">
        <div style="display:flex;flex-wrap:wrap;gap:16px;align-items:flex-end">
          <form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="act" value="update_company"><div><label class="lbl" for="cn<?= (int) $c['id'] ?>">상호명</label><input id="cn<?= (int) $c['id'] ?>" class="inp" name="company_name" value="<?= e($c['company_name']) ?>"></div><button class="btn btn-sm btn-line">저장</button></form>
          <?php if ($c['billing_key']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="act" value="auto_renew"><button class="btn btn-sm btn-line"><?= $c['auto_renew'] ? '자동 갱신 해제' : '자동 갱신 켜기' ?></button></form><?php endif; ?>
          <?php if ($c['cycle'] === 'year'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="act" value="renew"><button class="btn btn-sm btn-navy">1년 연장 결제</button></form><?php endif; ?>
          <form method="post" class="filters" style="margin:0" data-confirm="정말 해지 요청할까요? 한 번 더 누르세요"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $c['id'] ?>"><input type="hidden" name="act" value="cancel_request"><input class="inp" name="reason" placeholder="해지 사유 (선택)"><button type="submit" class="btn btn-sm btn-danger">해지 요청</button></form>
        </div>
      </td></tr>
      <?php endif; ?>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</section>
<?php mp_foot(); ?>
