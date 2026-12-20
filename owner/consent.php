<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/landlord.php';
$l = require_landlord();
$isHq = $l['_viewer']['role'] !== 'landlord';
if (is_post()) {
    csrf_check();
    $name = trim((string) input('sign_name'));
    if ($isHq) flash('본사 화면에서는 서명할 수 없어요.', 'err');
    elseif ($name !== $l['name'] || !input('agree')) flash('건물주 이름(' . $l['name'] . ')을 정확히 적고 동의에 체크해 주세요.', 'err');
    elseif (landlord_sign($l, (int) input('branch_id'), $name)) flash('서명했어요. 승낙서는 이 화면에서 언제든 다시 보고 인쇄할 수 있어요.');
    redirect('/owner/consent.php');
}
$brs = landlord_branches((int) $l['id']);
lo_head('주소지 사용 승낙서', 'consent', $l);
?>
<div class="mp-head"><h1>주소지 사용 승낙서</h1><div class="ad-actions"><button type="button" class="btn btn-sm btn-line" onclick="print()">인쇄·PDF 저장</button></div></div>
<p class="hint" style="margin-top:-8px">지점마다 한 번씩 서명해 주세요. 서명이 끝나야 그 지점이 사이트에 공개되고 고객을 받을 수 있어요.</p>
<?php foreach ($brs as $b): ?>
<section class="panel pt-doc">
  <div class="panel-head"><h2><?= e($b['name']) ?></h2><?= $b['consent_at'] ? '<span class="badge badge-green">서명 완료</span>' : '<span class="badge badge-amber">서명 필요</span>' ?></div>
  <div class="pt-doc-meta"><div><span>건물주(임대인)</span><b><?= e($l['name']) ?></b><?= $l['company_name'] ? ' · ' . e($l['company_name']) : '' ?></div><div><span>운영</span><b><?= e($b['partner_name'] ?: (setting('company_name') ?: brand())) ?></b></div><div><span>정산</span><b><?= e(landlord_share_label($l)) ?></b></div></div>
  <ol class="pt-doc-body" style="list-style:none;padding-left:0"><?php foreach (explode("\n", landlord_consent_text($l, $b)) as $line): ?><li><?= e($line) ?></li><?php endforeach; ?></ol>
  <?php if ($b['consent_at']): ?>
    <div class="pt-signed">서명 완료 · <?= e($b['consent_name']) ?> · <?= date_kr($b['consent_at'], 'Y.m.d H:i') ?> · 문서 확인값 <code><?= e(substr((string) $b['consent_hash'], 0, 16)) ?></code></div>
  <?php elseif ($isHq): ?>
    <div class="pt-signed" style="background:#FFF4E5;color:#B25E00">건물주가 서명하기 전이에요.</div>
  <?php else: ?>
    <form method="post" class="pt-sign"><?= csrf_field() ?><input type="hidden" name="act" value="sign"><input type="hidden" name="branch_id" value="<?= (int) $b['id'] ?>">
      <label class="chk"><input type="checkbox" name="agree" value="1" required> 위 내용을 읽었고 주소지 사용을 승낙합니다.</label>
      <div class="field" style="max-width:320px"><label for="sn<?= (int) $b['id'] ?>">건물주 이름 입력 (서명)</label><input id="sn<?= (int) $b['id'] ?>" class="inp" name="sign_name" placeholder="<?= e($l['name']) ?>" required></div>
      <button class="btn btn-navy">서명하기</button>
    </form>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php lo_foot(); ?>
