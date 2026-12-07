<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$contracts = rows('SELECT c.*, b.name bname, b.address baddr, b.address_detail bdetail FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND c.status = "active" AND c.signed_at > DATE_SUB(NOW(), INTERVAL 6 MONTH) ORDER BY c.id DESC', [$uid]);
$kind = in_array(input('kind'), ['new', 'move'], true) ? input('kind') : '';
$cid = (int) input('cid', $contracts[0]['id'] ?? 0);
$c = null; foreach ($contracts as $x) if ((int) $x['id'] === $cid) $c = $x;

if (is_post() && $c && $kind) {
    csrf_check();
    insert('bizreg_requests', ['user_id' => $uid, 'contract_id' => $c['id'], 'kind' => $kind, 'data' => json_encode(['opened' => input('opened'), 'items' => input('items')], JSON_UNESCAPED_UNICODE), 'status' => 'submitted']);
    flash('신청 완료로 기록했어요. 사업자등록증이 나오면 상호명을 내 계약에 업데이트해 주세요.');
    redirect('/mypage/contracts.php');
}
mp_head('사업자등록 신청', 'bizreg');
?>
<div class="mp-head"><div><h1>사업자등록</h1><p class="lead" style="margin-top:6px">어떤 것을 진행할지 선택해 주세요.</p></div></div>
<div class="cols">
  <a class="panel" style="margin-top:0;<?= $kind === 'new' ? 'outline:2px solid var(--navy)' : '' ?>" href="?kind=new&cid=<?= $cid ?>"><h2>새 사업자등록</h2><p class="muted" style="margin:6px 0 0">아직 사업자등록이 없어요. 홈택스에 새로 신청합니다.</p></a>
  <a class="panel" style="margin-top:0;<?= $kind === 'move' ? 'outline:2px solid var(--navy)' : '' ?>" href="?kind=move&cid=<?= $cid ?>"><h2>사업장 주소 이전 (정정신고)</h2><p class="muted" style="margin:6px 0 0">이미 사업자등록이 있고, 사업장 주소를 이 오피스로 옮깁니다.</p></a>
</div>
<?php if ($kind): ?>
  <?php if (!$contracts): ?><div class="panel empty">신청에 사용할 계약이 없어요. 6개월 이내 서명한 계약만 표시됩니다.</div>
  <?php else: ?>
  <section class="panel">
    <form class="filters" style="margin:0 0 16px"><input type="hidden" name="kind" value="<?= e($kind) ?>"><div><label class="lbl" for="cs">계약</label><select id="cs" class="inp" name="cid" onchange="this.form.submit()"><?php foreach ($contracts as $x): ?><option value="<?= (int) $x['id'] ?>" <?= (int) $x['id'] === $cid ? 'selected' : '' ?>><?= e($x['bname'] . ' ' . $x['room_no']) ?></option><?php endforeach; ?></select></div></form>
    <h2><?= $kind === 'new' ? '홈택스 사업자등록 신청 따라하기' : '홈택스 사업장 소재지 정정 따라하기' ?></h2>
    <div class="box" style="background:var(--paper);margin-top:14px">
      <div class="lbl">입력할 사업장 주소</div>
      <div class="copybox" style="margin-top:8px"><input class="inp" id="addr" readonly value="<?= e(trim($c['baddr'] . ' ' . $c['bdetail'] . ' ' . $c['room_no'])) ?>" aria-label="사업장 주소"><button type="button" class="btn btn-sm btn-navy" data-copy="addr">복사</button></div>
      <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap"><a class="btn btn-sm btn-line" href="/contract/doc.php?id=<?= (int) $c['id'] ?>" target="_blank">임대차계약서 PDF 받기</a><a class="btn btn-sm btn-line" href="https://hometax.go.kr" target="_blank" rel="noopener">홈택스 열기</a></div>
    </div>
    <?php if ($kind === 'new'): ?>
    <ol style="line-height:2.1;padding-left:20px;margin-top:16px;font-size:15px">
      <li>홈택스 로그인 › <b>국세증명·사업자등록 세금관련 신청/신고</b> › <b>사업자등록 신청(개인)</b></li>
      <li>상호명, 개업일, 연락처 입력</li>
      <li>사업장 소재지에 위 주소 입력 (도로명 검색 후 상세주소에 호수)</li>
      <li>업종 선택: <?= e(str_replace(',', ', ', $c['industries'])) ?></li>
      <li>사업장 정보 › <b>타가(임차)</b> 선택 › 임대인 정보: <?= e(setting('company_name')) ?> (<?= e(setting('company_bizno')) ?>), 보증금 0원, 월세 <?= number_format((int) round($c['amount'] / ($c['cycle'] === 'month' ? 1 : 12) / 1.1)) ?>원(공급가)</li>
      <li>제출서류 › <b>임대차계약서 사본</b>에 계약서 PDF 첨부</li>
      <li>신청서 제출 → 보통 1~3영업일 내 발급</li>
    </ol>
    <?php else: ?>
    <ol style="line-height:2.1;padding-left:20px;margin-top:16px;font-size:15px">
      <li>홈택스 로그인 › <b>사업자등록 정정(개인)</b></li>
      <li>사업장 소재지를 위 주소로 변경 (상세주소에 호수)</li>
      <li>사업장 정보 › 타가(임차) · 임대인 <?= e(setting('company_name')) ?> (<?= e(setting('company_bizno')) ?>)</li>
      <li>임대차계약서 사본 첨부 후 제출</li>
      <li>법인은 본점 이전 등기 후 법인 정정신고가 필요합니다.</li>
    </ol>
    <?php endif; ?>
    <form method="post" class="box" style="margin-top:16px"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="cid" value="<?= (int) $c['id'] ?>">
      <div class="row2"><div class="field"><label for="op">개업(이전) 예정일</label><input id="op" class="inp" type="date" name="opened"></div><div class="field"><label for="it">판매 품목·서비스</label><input id="it" class="inp" name="items" placeholder="예) 여성의류 온라인 판매"></div></div>
      <button class="btn btn-navy">홈택스 신청 완료로 기록</button>
    </form>
  </section>
  <?php endif; ?>
<?php endif; ?>
<section class="panel"><h2 style="font-size:15px">주의사항</h2><ul class="muted" style="margin:8px 0 0;padding-left:18px;line-height:1.9;font-size:14px"><li>일부 업종은 비상주사무실로 사업자등록이 어려울 수 있습니다</li><li>법인 및 공동대표는 이 도우미 대신 고객센터 안내를 받아 주세요</li><li>6개월 이상 된 계약은 표시되지 않습니다</li><li>궁금한 사항은 고객센터에 문의해 주세요</li></ul></section>
<?php mp_foot(); ?>
