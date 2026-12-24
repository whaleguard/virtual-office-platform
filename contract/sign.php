<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';
require_once dirname(__DIR__) . '/inc/contract_doc.php';
$u = require_login();
$c = row('SELECT * FROM contracts WHERE id = ? AND user_id = ?', [(int) input('id'), $u['id']]);
if (!$c) { flash('계약을 찾을 수 없어요.', 'err'); redirect('/mypage/contracts.php'); }
if ($c['status'] === 'active') redirect('/mypage/contracts.php?done=' . $c['id']);
if ($c['status'] !== 'paid') { flash('결제가 확인된 후 서명할 수 있어요.', 'err'); redirect('/mypage/contracts.php'); }
$b = row('SELECT * FROM branches WHERE id = ?', [$c['branch_id']]);
$err = '';
if (is_post()) {
    csrf_check();
    $name = input('sign_name');
    $img = (string) input('sign_image');
    if ($name !== $c['ceo_name']) $err = '서명자 이름이 계약서의 대표자명(' . $c['ceo_name'] . ')과 같아야 해요.';
    elseif (!preg_match('#^data:image/png;base64,[A-Za-z0-9+/=]{200,}$#', $img) || strlen($img) > 400000) $err = '서명을 그려 주세요.';
    elseif (!input('agree')) $err = '계약 내용 확인에 동의해 주세요.';
    else {
        activate_contract((int) $c['id'], $name, $img);
        flash('계약이 완료되었어요! 계약서를 내려받아 사업자등록을 신청하세요.');
        redirect('/mypage/contracts.php?done=' . $c['id']);
    }
}
page_head('전자계약 서명');
?>
<section class="wrap" style="max-width:860px;padding-top:40px">
  <ol class="wz-steps"><li class="done"><span>1</span>선택</li><li class="done"><span>2</span>결제</li><li class="on"><span>3</span>전자계약</li><li><span>4</span>사업자등록</li></ol>
  <h1 class="h2" style="margin-top:24px">계약서를 확인하고 서명해 주세요</h1>
  <p class="lead">호수 <b><?= e($c['room_no']) ?></b>가 배정되었어요. 서명 즉시 계약서가 발급됩니다.</p>
  <div class="doc" style="margin-top:20px"><?= contract_html($c, $b) ?></div>
  <form method="post" class="box" style="margin-top:20px" id="sf">
    <?= csrf_field() ?>
    <?php if ($err): ?><p class="err" role="alert"><?= e($err) ?></p><?php endif; ?>
    <div class="field"><label for="sn">서명자 이름 (대표자명과 동일)</label><input id="sn" class="inp" name="sign_name" value="<?= e(input('sign_name', $c['ceo_name'])) ?>" required></div>
    <div class="lbl" style="display:flex;justify-content:space-between">서명 <button type="button" class="btn btn-sm btn-line" id="clr">지우기</button></div>
    <canvas class="sigpad" id="pad" aria-label="서명 입력 영역" style="margin-top:8px"></canvas>
    <input type="hidden" name="sign_image" id="si">
    <label class="chk"><input type="checkbox" name="agree" value="1"> 위 계약 내용을 모두 확인했으며, 전자서명으로 계약을 체결하는 데 동의합니다.</label>
    <button class="btn btn-gold btn-lg btn-block" style="margin-top:8px">서명하고 계약 완료</button>
  </form>
</section>
<script>
(function(){
  var c = document.getElementById('pad'), ctx, drawing = false, dirty = false;
  function size(){ var r = c.getBoundingClientRect(), d = window.devicePixelRatio || 1; c.width = r.width * d; c.height = r.height * d; ctx = c.getContext('2d'); ctx.scale(d, d); ctx.lineWidth = 2.4; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#0B1626'; dirty = false; }
  function pos(e){ var r = c.getBoundingClientRect(); return [e.clientX - r.left, e.clientY - r.top]; }
  c.addEventListener('pointerdown', function(e){ drawing = true; c.setPointerCapture(e.pointerId); var p = pos(e); ctx.beginPath(); ctx.moveTo(p[0], p[1]); });
  c.addEventListener('pointermove', function(e){ if (!drawing) return; var p = pos(e); ctx.lineTo(p[0], p[1]); ctx.stroke(); dirty = true; });
  ['pointerup','pointercancel','pointerleave'].forEach(function(ev){ c.addEventListener(ev, function(){ drawing = false; }); });
  document.getElementById('clr').addEventListener('click', size);
  document.getElementById('sf').addEventListener('submit', function(e){ if (!dirty) { e.preventDefault(); alertBox(); return; } document.getElementById('si').value = c.toDataURL('image/png'); });
  function alertBox(){ c.style.borderColor = '#A33A2B'; }
  window.addEventListener('resize', size); size();
})();
</script>
<?php page_foot(); ?>
