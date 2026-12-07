<?php
/** 견적서 공유 보기 (토큰 링크) — 인쇄/PDF 저장 */
require __DIR__ . '/inc/boot.php';
$t = (string) ($_GET['t'] ?? '');
$qt = preg_match('/^[a-f0-9]{32}$/', $t) ? row('SELECT * FROM quotes WHERE share_token = ?', [$t]) : null;
if (!$qt) { http_response_code(404); exit('견적서를 찾을 수 없습니다.'); }
$d = json_decode($qt['items'], true); $s = $d['seller'] ?? []; $rows = $d['rows'] ?? [];
$isOwner = uid() === (int) $qt['user_id'];
?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<title>견적서 <?= e($qt['quote_no']) ?> · <?= e($qt['client_name']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=2">
<style>body{background:#EEE}.bar{max-width:800px;margin:24px auto 12px;display:flex;gap:8px;justify-content:flex-end;padding:0 12px}.qdoc{box-shadow:0 4px 20px rgba(0,0,0,.08)}.r{text-align:right}@media print{body{background:#fff}.bar{display:none}.qdoc{box-shadow:none}}</style>
</head><body>
<div class="bar"><button class="btn btn-navy btn-sm" type="button" onclick="window.print()">인쇄 / PDF 저장</button><?php if ($isOwner): ?><a class="btn btn-line btn-sm" href="/mypage/quote_edit.php?id=<?= (int) $qt['id'] ?>">수정</a><a class="btn btn-line btn-sm" href="/mypage/quotes.php">목록</a><?php endif; ?></div>
<div class="qdoc">
  <h1>견 적 서</h1>
  <div style="display:flex;justify-content:space-between;gap:24px;flex-wrap:wrap">
    <div style="flex:1;min-width:240px">
      <p style="font-size:18px;margin:0"><b><?= e($qt['client_name']) ?></b> 귀하</p>
      <?php if ($qt['client_contact']): ?><p style="margin:6px 0 0"><?= e($qt['client_contact']) ?></p><?php endif; ?>
      <p style="margin:16px 0 0">견적번호 <?= e($qt['quote_no']) ?><br>견적일자 <?= date_kr($qt['created_at']) ?><br>유효기간 견적일로부터 <?= (int) $qt['valid_days'] ?>일</p>
      <?php if ($qt['title']): ?><p style="margin:12px 0 0">건명: <b><?= e($qt['title']) ?></b></p><?php endif; ?>
      <p style="margin:12px 0 0">아래와 같이 견적합니다.</p>
    </div>
    <table style="flex:1;min-width:280px;max-width:380px"><tbody>
      <tr><th style="width:80px">상호</th><td><?= e($s['company'] ?? '') ?></td></tr><tr><th>대표자</th><td><?= e($s['ceo'] ?? '') ?></td></tr>
      <tr><th>사업자번호</th><td><?= e($s['bizno'] ?? '') ?></td></tr><tr><th>주소</th><td><?= e($s['address'] ?? '') ?></td></tr><tr><th>연락처</th><td><?= e($s['phone'] ?? '') ?></td></tr>
    </tbody></table>
  </div>
  <p style="font-size:18px;margin:28px 0 12px;padding:12px;background:#F7F4EE">합계금액 <b style="font-family:var(--serif)"><?= won($qt['total']) ?></b> <span style="font-size:13px">(<?= ['separate' => 'VAT 포함', 'included' => 'VAT 포함', 'none' => 'VAT 없음'][$qt['vat_mode']] ?>)</span></p>
  <table><thead><tr><th>No</th><th>품목</th><th>규격</th><th>수량</th><th>단가</th><th>금액</th></tr></thead><tbody>
  <?php foreach ($rows as $i => $r): ?><tr><td class="r"><?= $i + 1 ?></td><td><?= e($r['name']) ?></td><td><?= e($r['spec']) ?></td><td class="r"><?= e(rtrim(rtrim(number_format((float) $r['qty'], 2), '0'), '.')) ?></td><td class="r"><?= number_format((int) $r['price']) ?></td><td class="r"><?= number_format((int) $r['amount']) ?></td></tr><?php endforeach; ?>
  <tr><th colspan="5" class="r">공급가액</th><td class="r"><?= number_format((int) $qt['supply']) ?></td></tr>
  <tr><th colspan="5" class="r">부가세</th><td class="r"><?= number_format((int) $qt['vat']) ?></td></tr>
  <tr><th colspan="5" class="r">합계</th><td class="r"><b><?= number_format((int) $qt['total']) ?></b></td></tr>
  </tbody></table>
  <?php if ($qt['memo']): ?><p style="margin-top:20px;white-space:pre-line"><b>비고</b><br><?= e($qt['memo']) ?></p><?php endif; ?>
</div>
<p style="text-align:center;font-size:12px;color:#888;margin:16px 0 32px" class="no-print">이 견적서는 <?= e(brand()) ?> 견적서 도구로 작성되었습니다.</p>
</body></html>
