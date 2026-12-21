<?php
/** 고객 계약 건별 건물주 서명. 카톡 링크(?t=토큰)는 로그인 없이, 건물주 화면에서는 ?id= */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
require dirname(__DIR__) . '/inc/landlord.php';
$t = (string) input('t');
if ($t !== '') { $s = landlord_sign_by_token($t); $viaToken = true; }
else {
    $l0 = require_landlord(); $viaToken = false;
    $s = row('SELECT * FROM landlord_tenant_signs WHERE id = ? AND landlord_id = ?', [(int) input('id'), $l0['id']]);
}
$err = '';
if ($s) {
    $c = row('SELECT * FROM contracts WHERE id = ?', [$s['contract_id']]);
    $b = row('SELECT * FROM branches WHERE id = ?', [$s['branch_id']]);
    $l = row('SELECT * FROM landlords WHERE id = ?', [$s['landlord_id']]);
    $isHq = !$viaToken && ($l0['_viewer']['role'] ?? '') !== 'landlord';
    if (is_post() && $s['status'] === 'pending' && !$isHq) {
        csrf_check();
        $name = trim((string) input('sign_name')); $img = (string) input('sign_image');
        if ($name !== $l['name']) $err = '건물주 이름(' . $l['name'] . ')을 정확히 적어 주세요.';
        elseif (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]{200,}$#', $img) || strlen($img) > 400000) $err = '서명을 그려 주세요.';
        elseif (!input('agree')) $err = '승낙 내용에 동의해 주세요.';
        else {
            landlord_tenant_sign($s, $name, $img);
            flash('서명했어요. 고맙습니다.');
            redirect($viaToken ? '/owner/sign.php?t=' . urlencode($t) : '/owner/sign.php?id=' . $s['id']);
        }
    }
    $s = row('SELECT * FROM landlord_tenant_signs WHERE id = ?', [$s['id']]);
}
page_head('주소지 사용 승낙서 서명', '', ['head' => '<meta name="robots" content="noindex">']);
?>
<section class="wrap" style="max-width:760px;padding:40px 20px 80px">
<?php if (!$s): ?>
  <h1 class="h2" style="font-size:28px">링크가 만료됐거나 올바르지 않아요</h1>
  <p class="lead">새 링크가 필요하면 본사 고객센터 <?= e(setting('company_phone')) ?>로 연락하시거나, <a class="link-u" href="/owner/contracts.php">건물주 화면</a>에서 바로 서명할 수 있어요.</p>
<?php else: ?>
  <?php if (!$viaToken): ?><p><a class="link-u" href="/owner/contracts.php">← 계약 서명 목록</a></p><?php endif; ?>
  <h1 class="h2" style="font-size:28px;margin-top:8px">주소지 사용 승낙서</h1>
  <p class="lead" style="margin-top:8px"><?= e($b['name']) ?> <b><?= e($c['room_no']) ?></b> · <?= e($c['company_name'] ?: $c['ceo_name']) ?></p>
  <div class="box" style="margin-top:20px">
    <table class="tbl" style="min-width:0"><tbody>
      <tr><th style="width:110px">건물</th><td><?= e(trim($b['address'] . ' ' . $b['address_detail'])) ?> (<?= e($b['name']) ?>)</td></tr>
      <tr><th>호수</th><td><?= e($c['room_no']) ?></td></tr>
      <tr><th>고객</th><td><?= e($c['company_name'] ?: '(설립 예정)') ?> · 대표 <?= e($c['ceo_name']) ?> · <?= $c['biz_type'] === 'corp' ? '법인' : '개인' ?></td></tr>
      <tr><th>업종</th><td><?= e(str_replace(',', ', ', $c['industries'])) ?></td></tr>
      <tr><th>이용 기간</th><td><?= e(($c['start_date'] ?: '-') . ' ~ ' . ($c['end_date'] ?: '-')) ?></td></tr>
    </tbody></table>
    <div style="white-space:pre-line;line-height:1.8;margin-top:16px"><?= e(landlord_tenant_text($c, $b, $l)) ?></div>
    <?php if ($s['status'] === 'signed'): ?>
      <div class="pt-signed" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span>서명 완료 · <?= e($s['sign_name']) ?> · <?= date_kr($s['signed_at'], 'Y.m.d H:i') ?> · 확인값 <?= e(substr((string) $s['sign_hash'], 0, 12)) ?></span><?php if ($s['sign_image']): ?><img src="<?= e($s['sign_image']) ?>" alt="건물주 서명" style="height:56px;background:#fff;border-radius:8px"><?php endif; ?></div>
    <?php elseif ($isHq): ?>
      <div class="pt-signed" style="background:#FFF4E5;color:#B25E00">건물주가 서명하기 전이에요.</div>
    <?php else: ?>
      <form method="post" id="lsf" style="margin-top:20px;border-top:1px solid var(--line);padding-top:16px"><?= csrf_field() ?><input type="hidden" name="act" value="tenant_sign"><?php if ($viaToken): ?><input type="hidden" name="t" value="<?= e($t) ?>"><?php else: ?><input type="hidden" name="id" value="<?= (int) $s['id'] ?>"><?php endif; ?>
        <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif; ?>
        <div class="field" style="max-width:320px"><label for="sn">건물주 이름</label><input id="sn" class="inp" name="sign_name" value="<?= e(input('sign_name', $l['name'])) ?>" required></div>
        <?= sigpad_html('lsf') ?>
        <label class="chk"><input type="checkbox" name="agree" value="1" required> 위 고객의 주소지 사용을 승낙하며, 전자서명에 동의합니다.</label>
        <button class="btn btn-navy btn-block" style="margin-top:8px">서명하기</button>
      </form>
    <?php endif; ?>
  </div>
<?php endif; ?>
</section>
<?php page_foot(); ?>
