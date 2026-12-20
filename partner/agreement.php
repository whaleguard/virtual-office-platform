<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/partner.php';
$p = require_partner(true);
$isHq = $p['_viewer']['role'] !== 'partner';

if (is_post()) {
    csrf_check();
    if (input('act') === 'sign' && $p['status'] === 'pending_sign' && !$isHq) {
        $name = trim((string) input('sign_name'));
        if ($name !== $p['ceo_name'] || !input('agree')) flash('대표자 이름(' . $p['ceo_name'] . ')을 정확히 적고 동의에 체크해 주세요.', 'err');
        else {
            partner_sign($p, $name);
            $hidden = (int) val('SELECT COUNT(*) FROM branches WHERE partner_id = ? AND active = 0', [$p['id']]);
            flash($hidden ? '서명이 끝났어요. 건물주 주소지 사용 승낙서 서명이 끝나면 지점이 사이트에 공개돼요.' : '서명이 끝났어요. 지점이 사이트에 공개됐습니다.');
            redirect('/partner/');
        }
    }
    if (input('act') === 'account') {
        $acct = preg_replace('/\D/', '', (string) input('account'));
        if (input('bank') === '' || input('holder') === '' || strlen($acct) < 8) flash('은행·예금주·계좌번호를 확인해 주세요.', 'err');
        else {
            update('partners', ['bank' => input('bank'), 'holder' => input('holder'), 'account_masked' => str_repeat('*', max(0, strlen($acct) - 4)) . substr($acct, -4), 'account_enc' => encrypt_str($acct)], 'id = ?', [$p['id']]);
            flash('정산 계좌를 저장했어요.');
        }
    }
    redirect('/partner/agreement.php');
}
pt_head('지사 계약·계좌', 'agreement', $p);
$text = partner_agreement_text($p);
?>
<div class="mp-head"><h1>지사 계약서</h1><?php if ($p['signed_at']): ?><div class="ad-actions"><button class="btn btn-sm btn-line" type="button" onclick="print()">인쇄·PDF 저장</button></div><?php endif; ?></div>
<?php if ($p['status'] === 'pending_sign'): ?><p class="hint" style="margin-top:-8px">아래 내용을 읽고 서명하면 지점이 바로 사이트에 공개되고, 그때부터 들어오는 계약이 정산에 잡혀요.</p><?php endif; ?>
<section class="panel pt-doc">
  <div class="pt-doc-meta"><div><span>지사</span><b><?= e($p['company_name']) ?></b> · 대표 <?= e($p['ceo_name']) ?><?= $p['biz_no'] ? ' · ' . e($p['biz_no']) : '' ?></div><div><span>계약 기간</span><b><?= e($p['start_date']) ?> ~ <?= e($p['end_date']) ?></b></div><div><span>본사 수수료</span><b><?= e(rtrim(rtrim($p['fee_rate'], '0'), '.')) ?>%</b> + 결제 수수료 <?= e(rtrim(rtrim(number_format(partner_pg_rate(), 2), '0'), '.')) ?>%</div></div>
  <ol class="pt-doc-body"><?php foreach (explode("\n", $text) as $line): ?><li><?= e(preg_replace('/^제\d+조 /u', '', $line)) ?></li><?php endforeach; ?></ol>
  <?php if ($p['signed_at']): ?>
    <div class="pt-signed">서명 완료 · <?= e($p['sign_name']) ?> · <?= date_kr($p['signed_at'], 'Y.m.d H:i') ?> · 문서 확인값 <code><?= e(substr((string) $p['sign_hash'], 0, 16)) ?></code></div>
  <?php elseif ($isHq): ?>
    <div class="pt-signed" style="background:#FFF4E5;color:#B25E00">지사 대표가 서명하기 전이에요. 본사 화면에서는 서명할 수 없어요.</div>
  <?php else: ?>
    <form method="post" class="pt-sign"><?= csrf_field() ?><input type="hidden" name="act" value="sign">
      <label class="chk"><input type="checkbox" name="agree" value="1" required> 위 계약 내용을 모두 읽었고 동의합니다.</label>
      <div class="field" style="max-width:320px"><label for="sn">대표자 이름 입력 (서명)</label><input id="sn" class="inp" name="sign_name" placeholder="<?= e($p['ceo_name']) ?>" required></div>
      <button class="btn btn-navy">서명하고 지점 공개하기</button>
    </form>
  <?php endif; ?>
</section>
<section class="panel">
  <div class="panel-head"><h2>정산 받을 계좌</h2><?php if ($p['bank']): ?><span class="muted" style="font-size:14px"><?= e($p['bank']) ?> <?= e($p['account_masked']) ?> (<?= e($p['holder']) ?>)</span><?php else: ?><span class="badge badge-red">미등록</span><?php endif; ?></div>
  <form method="post" class="filters" style="margin:0"><?= csrf_field() ?><input type="hidden" name="act" value="account">
    <div><label class="lbl" for="bk">은행</label><input id="bk" class="inp" name="bank" value="<?= e($p['bank']) ?>" required></div>
    <div><label class="lbl" for="hd">예금주</label><input id="hd" class="inp" name="holder" value="<?= e($p['holder'] ?: $p['company_name']) ?>" required></div>
    <div><label class="lbl" for="ac">계좌번호</label><input id="ac" class="inp" name="account" inputmode="numeric" placeholder="<?= $p['bank'] ? '바꿀 때만 입력' : '' ?>" required></div>
    <button class="btn btn-sm btn-navy"><?= $p['bank'] ? '변경' : '등록' ?></button>
  </form>
  <p class="hint" style="margin:8px 0 0">사업자 명의 계좌를 권장해요. 계좌번호는 암호화해서 저장합니다.</p>
</section>
<?php pt_foot(); ?>
