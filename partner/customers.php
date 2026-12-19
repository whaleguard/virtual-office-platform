<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner();
$ids = partner_branch_ids((int) $p['id']); $in = in_ph($ids);
$id = (int) input('id');

if ($id) {
    $c = row("SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ? AND c.branch_id IN ($in)", [$id, ...$ids]);
    if (!$c) redirect('/partner/customers.php');
    $pays = rows('SELECT pm.*, i.payout, s.month smonth, s.status sstatus FROM payments pm LEFT JOIN partner_settlement_items i ON i.payment_id = pm.id LEFT JOIN partner_settlements s ON s.id = i.settlement_id WHERE pm.contract_id = ? ORDER BY pm.id DESC', [$id]);
    $mails = rows('SELECT * FROM mails WHERE contract_id = ? ORDER BY id DESC LIMIT 10', [$id]);
    pt_head('계약 ' . $c['doc_no'], 'customers', $p);
    ?>
    <div class="mp-head"><h1><?= e($c['company_name'] ?: $c['ceo_name']) ?> <?= badge($c['status']) ?></h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="/partner/customers.php">목록</a></div></div>
    <div class="cols">
      <section class="panel" style="margin-top:0"><h2>계약 정보</h2>
        <dl class="pt-dl">
          <dt>계약번호</dt><dd><?= e($c['doc_no']) ?></dd><dt>지점 · 호수</dt><dd><?= e($c['bname']) ?> <?= e($c['room_no']) ?></dd>
          <dt>상호</dt><dd><?= e($c['company_name'] ?: '(설립 예정)') ?></dd><dt>대표자</dt><dd><?= e($c['ceo_name']) ?> · <?= e(phone_fmt($c['ceo_phone'])) ?></dd>
          <dt>업종</dt><dd><?= e($c['industries']) ?></dd><dt>상품</dt><dd><?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?> · <?= $c['cycle'] === 'month' ? '월간' : '연간' ?> · <?= won($c['amount']) ?></dd>
          <dt>기간</dt><dd><?= date_kr($c['start_date']) ?> ~ <?= date_kr($c['end_date']) ?> <?= $c['auto_renew'] ? '<span class="badge badge-green">자동 갱신</span>' : '<span class="badge badge-gray">갱신 안 함</span>' ?></dd>
          <dt>전자서명</dt><dd><?= $c['signed_at'] ? date_kr($c['signed_at'], 'Y.m.d H:i') : '서명 전' ?></dd>
        </dl>
        <p class="hint">계약 내용 변경·해지·환불은 본사에서 처리해요. 고객이 요청하면 본사 고객센터로 안내해 주세요.</p>
      </section>
      <section class="panel" style="margin-top:0"><h2>최근 우편물</h2>
        <table class="tbl" style="min-width:0;margin-top:8px"><tbody><?php if (!$mails): ?><tr><td class="empty">우편물이 없어요.</td></tr><?php endif; ?><?php foreach ($mails as $m): ?><tr><td><?= date_kr($m['created_at'], 'm.d') ?></td><td><?= e($m['sender']) ?></td><td><?= ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'][$m['mail_type']] ?></td><td><?= $m['request_status'] === 'requested' ? badge('requested') : '' ?></td></tr><?php endforeach; ?></tbody></table>
      </section>
    </div>
    <section class="panel"><h2>결제와 정산</h2>
      <div class="tbl-wrap" style="margin-top:8px"><table class="tbl"><thead><tr><th>결제일</th><th>내용</th><th>결제액</th><th>상태</th><th>지사 정산액</th><th>정산월</th></tr></thead><tbody>
      <?php foreach ($pays as $pm): ?><tr><td><?= date_kr($pm['paid_at'] ?: $pm['created_at'], 'y.m.d') ?></td><td><?= e($pm['order_name']) ?></td><td><?= won($pm['amount']) ?></td><td><?= badge($pm['status']) ?></td><td><?= $pm['payout'] !== null ? '<b>' . won($pm['payout']) . '</b>' : '-' ?></td><td><?= $pm['smonth'] ? e($pm['smonth']) . ' ' . badge($pm['sstatus']) : '-' ?></td></tr><?php endforeach; ?>
      </tbody></table></div>
    </section>
    <?php pt_foot(); exit;
}

$w = ["c.branch_id IN ($in)", "c.status <> 'pending'"]; $prm = $ids;
$st = (string) input('st');
if (in_array($st, ['active', 'paid', 'ended', 'cancelled', 'refunded'], true)) { $w[] = 'c.status = ?'; $prm[] = $st; }
if ($kw = trim((string) input('q'))) { $w[] = '(c.company_name LIKE ? OR c.ceo_name LIKE ? OR c.room_no LIKE ? OR c.ceo_phone LIKE ?)'; array_push($prm, "%$kw%", "%$kw%", "%$kw%", '%' . preg_replace('/\D/', '', $kw) . '%'); }
if (input('exp')) $w[] = "c.status = 'active' AND c.end_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
$where = implode(' AND ', $w);
if (input('csv')) {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename=customers_' . date('Ymd') . '.csv');
    echo "\xEF\xBB\xBF지점,호수,상호,대표자,연락처,유형,주기,시작일,종료일,자동갱신,상태\n";
    foreach (rows("SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE $where ORDER BY c.id DESC", $prm) as $c)
        echo implode(',', array_map(fn($v) => '"' . str_replace('"', '""', (string) $v) . '"', [$c['bname'], $c['room_no'], $c['company_name'], $c['ceo_name'], phone_fmt($c['ceo_phone']), $c['biz_type'] === 'corp' ? '법인' : '개인', $c['cycle'] === 'month' ? '월간' : '연간', $c['start_date'], $c['end_date'], $c['auto_renew'] ? 'Y' : 'N', status_label($c['status'])[0]])) . "\n";
    exit;
}
$page = max(1, (int) input('page', 1)); $per = 30;
$total = (int) val("SELECT COUNT(*) FROM contracts c WHERE $where", $prm);
$list = rows("SELECT c.*, b.name bname, (SELECT COUNT(*) FROM mails m WHERE m.contract_id = c.id) mails FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE $where ORDER BY c.id DESC LIMIT $per OFFSET " . (($page - 1) * $per), $prm);
pt_head('고객·계약', 'customers', $p);
?>
<div class="mp-head"><h1>고객·계약</h1><div class="ad-actions"><a class="btn btn-sm btn-line" href="?<?= e(http_build_query(array_filter(['st' => $st, 'q' => input('q'), 'exp' => input('exp'), 'csv' => 1]))) ?>">엑셀(CSV) 받기</a></div></div>
<form class="filters" style="margin-top:16px"><input class="inp" name="q" value="<?= e(input('q')) ?>" placeholder="상호·대표자·호수·연락처"><select class="inp" name="st"><option value="">전체 상태</option><?php foreach (['active' => '계약중', 'paid' => '서명대기', 'ended' => '종료', 'cancelled' => '취소', 'refunded' => '환불'] as $k => $v): ?><option value="<?= $k ?>" <?= $st === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select><label class="chk" style="margin:0"><input type="checkbox" name="exp" value="1" <?= input('exp') ? 'checked' : '' ?>> 30일 내 만료</label><button class="btn btn-sm btn-navy">검색</button></form>
<div class="panel" style="margin-top:12px"><div class="hint" style="margin-bottom:8px">총 <?= number_format($total) ?>건</div><div class="tbl-wrap"><table class="tbl"><thead><tr><th>지점·호수</th><th>상호</th><th>대표자</th><th>연락처</th><th>상품</th><th>기간</th><th>우편물</th><th>상태</th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="8" class="empty">조건에 맞는 계약이 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $c): ?><tr><td><?= e($c['bname']) ?> <b><?= e($c['room_no']) ?></b></td><td><a class="link-u" href="?id=<?= (int) $c['id'] ?>"><?= e($c['company_name'] ?: '(설립 예정)') ?></a></td><td><?= e($c['ceo_name']) ?></td><td><?= e(phone_fmt($c['ceo_phone'])) ?></td><td><?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?> · <?= $c['cycle'] === 'month' ? '월간' : '연간' ?></td><td><?= date_kr($c['start_date'], 'y.m.d') ?> ~ <?= date_kr($c['end_date'], 'y.m.d') ?></td><td><?= (int) $c['mails'] ?></td><td><?= badge($c['status']) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?= paginate($total, $per, $page, '/partner/customers.php?' . http_build_query(array_filter(['st' => $st, 'q' => input('q'), 'exp' => input('exp')]))) ?></div>
<?php pt_foot(); ?>
