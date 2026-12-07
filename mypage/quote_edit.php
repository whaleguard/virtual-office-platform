<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
$u = require_login(); $uid = (int) $u['id'];
$id = (int) input('id');
$qt = $id ? row('SELECT * FROM quotes WHERE id = ? AND user_id = ?', [$id, $uid]) : null;
if ($id && !$qt) redirect('/mypage/quotes.php');
$monthly = (int) setting('quote_monthly_credits', '30');
$used = (int) val('SELECT COUNT(*) FROM quotes WHERE user_id = ? AND DATE_FORMAT(created_at, "%Y-%m") = ?', [$uid, date('Y-m')]);
if (!$qt && $used >= $monthly) { flash('이번 달 크레딧을 모두 사용했어요.', 'err'); redirect('/mypage/quotes.php'); }
$contracts = active_contracts($uid);
$errors = [];
if (is_post()) {
    csrf_check();
    $names = (array) ($_POST['it_name'] ?? []); $specs = (array) ($_POST['it_spec'] ?? []); $qtys = (array) ($_POST['it_qty'] ?? []); $prices = (array) ($_POST['it_price'] ?? []);
    $items = []; $supply = 0;
    foreach ($names as $i => $n) {
        $n = trim((string) $n); if ($n === '') continue;
        $qn = max(0, (float) str_replace(',', '', (string) ($qtys[$i] ?? 1))); $pr = max(0, (int) str_replace(',', '', (string) ($prices[$i] ?? 0)));
        $amt = (int) round($qn * $pr); $supply += $amt;
        $items[] = ['name' => mb_substr($n, 0, 100), 'spec' => mb_substr(trim((string) ($specs[$i] ?? '')), 0, 60), 'qty' => $qn, 'price' => $pr, 'amount' => $amt];
    }
    $mode = in_array(input('vat_mode'), ['separate', 'included', 'none'], true) ? input('vat_mode') : 'separate';
    if ($mode === 'separate') { $vat = (int) floor($supply * 0.1); $total = $supply + $vat; }
    elseif ($mode === 'included') { $total = $supply; $vat = (int) round($total / 11); $supply = $total - $vat; }
    else { $vat = 0; $total = $supply; }
    if (input('client_name') === '') $errors[] = '거래처명을 입력해 주세요.';
    if (!$items) $errors[] = '품목을 1개 이상 입력해 주세요.';
    $c = $contracts ? (my_contract((int) input('contract_id'), $uid) ?: my_contract((int) $contracts[0]['id'], $uid)) : null;
    $seller = ['company' => input('s_company', $c['company_name'] ?? ''), 'ceo' => input('s_ceo', $c['ceo_name'] ?? $u['name']), 'bizno' => input('s_bizno'), 'address' => input('s_address', $c ? trim($c['baddr'] . ' ' . $c['bdetail'] . ' ' . $c['room_no']) : ''), 'phone' => input('s_phone', $u['phone']), 'email' => input('s_email', $u['email'])];
    if (!$errors) {
        $data = ['client_name' => input('client_name'), 'client_contact' => input('client_contact'), 'title' => input('title'), 'items' => json_encode(['seller' => $seller, 'rows' => $items], JSON_UNESCAPED_UNICODE), 'supply' => $supply, 'vat' => $vat, 'total' => $total, 'vat_mode' => $mode, 'valid_days' => max(1, (int) input('valid_days', 30)), 'memo' => input('memo')];
        if ($qt) { update('quotes', $data, 'id = ?', [$qt['id']]); $tok = $qt['share_token']; }
        else { $tok = bin2hex(random_bytes(16)); insert('quotes', $data + ['user_id' => $uid, 'quote_no' => 'Q' . date('ymd') . '-' . str_pad((string) ($used + 1), 3, '0', STR_PAD_LEFT), 'share_token' => $tok]); }
        flash('견적서를 저장했어요.');
        redirect('/q.php?t=' . $tok);
    }
}
$data = $qt ? json_decode($qt['items'], true) : ['seller' => [], 'rows' => []];
$s = $data['seller'] ?? []; $c0 = $contracts[0] ?? null;
if (!$qt) $s = ['company' => $c0['company_name'] ?? '', 'ceo' => $c0['ceo_name'] ?? $u['name'], 'bizno' => '', 'address' => $c0 ? trim(row('SELECT CONCAT(address," ",address_detail) a FROM branches WHERE id = ?', [$c0['branch_id']])['a'] . ' ' . $c0['room_no']) : '', 'phone' => $u['phone'], 'email' => $u['email']];
$rowsData = $data['rows'] ?: [['name' => '', 'spec' => '', 'qty' => 1, 'price' => '']];
mp_head($qt ? '견적서 수정' : '새 견적서', 'quotes');
?>
<div class="mp-head"><h1><?= $qt ? '견적서 수정' : '새 견적서' ?></h1><a class="btn btn-line" href="/mypage/quotes.php">목록</a></div>
<form method="post" class="panel" style="margin-top:0"><?= csrf_field() ?>
  <?php foreach ($errors as $er): ?><p class="err"><?= e($er) ?></p><?php endforeach; ?>
  <div class="cols">
    <div>
      <h2 style="font-size:16px;margin-bottom:12px">받는 곳</h2>
      <div class="field"><label for="cl">거래처명</label><input id="cl" class="inp" name="client_name" value="<?= e(input('client_name', $qt['client_name'] ?? '')) ?>" required></div>
      <div class="field"><label for="cc">담당자 / 연락처 (선택)</label><input id="cc" class="inp" name="client_contact" value="<?= e(input('client_contact', $qt['client_contact'] ?? '')) ?>"></div>
      <div class="field"><label for="tt">건명</label><input id="tt" class="inp" name="title" value="<?= e(input('title', $qt['title'] ?? '')) ?>" placeholder="예) 상세페이지 디자인 제작"></div>
    </div>
    <div>
      <h2 style="font-size:16px;margin-bottom:12px">공급자 <span class="hint">(계약 정보에서 불러옴)</span></h2>
      <?php if (count($contracts) > 1): ?><div class="field"><label for="ctr">계약 선택</label><select id="ctr" class="inp" name="contract_id"><?php foreach ($contracts as $c): ?><option value="<?= (int) $c['id'] ?>"><?= e($c['bname'] . ' ' . $c['room_no'] . ' ' . $c['company_name']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
      <div class="row2"><div class="field"><label for="sc">상호</label><input id="sc" class="inp" name="s_company" value="<?= e($s['company'] ?? '') ?>"></div><div class="field"><label for="sv">대표자</label><input id="sv" class="inp" name="s_ceo" value="<?= e($s['ceo'] ?? '') ?>"></div></div>
      <div class="row2"><div class="field"><label for="sb">사업자번호</label><input id="sb" class="inp" name="s_bizno" value="<?= e($s['bizno'] ?? '') ?>"></div><div class="field"><label for="sp">연락처</label><input id="sp" class="inp" name="s_phone" value="<?= e($s['phone'] ?? '') ?>"></div></div>
      <div class="field"><label for="sa">주소</label><input id="sa" class="inp" name="s_address" value="<?= e($s['address'] ?? '') ?>"></div>
      <input type="hidden" name="s_email" value="<?= e($s['email'] ?? '') ?>">
    </div>
  </div>
  <h2 style="font-size:16px;margin:20px 0 8px">품목</h2>
  <div class="tbl-wrap"><table class="tbl qitems" id="qt"><thead><tr><th style="width:34%">품목</th><th>규격</th><th style="width:90px">수량</th><th style="width:150px">단가</th><th style="width:130px">금액</th><th></th></tr></thead><tbody>
  <?php foreach ($rowsData as $r): ?>
    <tr><td><input class="inp" name="it_name[]" value="<?= e($r['name']) ?>" aria-label="품목"></td><td><input class="inp" name="it_spec[]" value="<?= e($r['spec']) ?>" aria-label="규격"></td><td><input class="inp q" name="it_qty[]" value="<?= e((string) $r['qty']) ?>" inputmode="decimal" aria-label="수량"></td><td><input class="inp p" name="it_price[]" value="<?= e((string) $r['price']) ?>" inputmode="numeric" aria-label="단가"></td><td class="a" style="text-align:right">0</td><td><button type="button" class="btn btn-sm btn-line rm" aria-label="행 삭제">×</button></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <button type="button" class="btn btn-sm btn-line" id="add" style="margin-top:8px">+ 품목 추가</button>
  <div class="cols" style="margin-top:20px">
    <div>
      <div class="field"><label for="vm">부가세</label><select id="vm" class="inp" name="vat_mode"><?php foreach (['separate' => '별도 (공급가 + 10%)', 'included' => '포함 (입력 금액에 포함)', 'none' => '없음 (면세·간이)'] as $k => $v): ?><option value="<?= $k ?>" <?= ($qt['vat_mode'] ?? 'separate') === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="vd">유효기간 (일)</label><input id="vd" class="inp" type="number" min="1" name="valid_days" value="<?= (int) ($qt['valid_days'] ?? 30) ?>"></div>
      <div class="field"><label for="mo">비고</label><textarea id="mo" class="inp" name="memo" style="min-height:80px"><?= e($qt['memo'] ?? '') ?></textarea></div>
    </div>
    <div class="box" style="background:var(--paper);align-self:flex-start">
      <div style="display:flex;justify-content:space-between"><span>공급가액</span><b id="t-s">0원</b></div>
      <div style="display:flex;justify-content:space-between;margin-top:8px"><span>부가세</span><b id="t-v">0원</b></div>
      <div style="display:flex;justify-content:space-between;margin-top:12px;padding-top:12px;border-top:1px solid var(--line)"><span>합계</span><b id="t-t" style="font-family:var(--serif);font-size:24px">0원</b></div>
    </div>
  </div>
  <button class="btn btn-gold btn-lg btn-block" style="margin-top:20px"><?= $qt ? '수정 저장' : '견적서 완성 (크레딧 1개 사용)' ?></button>
</form>
<script>
(function(){
  var tb = document.querySelector('#qt tbody');
  function n(v){ return Number(String(v).replace(/,/g,'')) || 0; }
  function calc(){
    var s = 0; tb.querySelectorAll('tr').forEach(function(tr){ var a = Math.round(n(tr.querySelector('.q').value) * n(tr.querySelector('.p').value)); tr.querySelector('.a').textContent = a.toLocaleString('ko-KR'); s += a; });
    var m = document.getElementById('vm').value, v, t;
    if (m === 'separate') { v = Math.floor(s * 0.1); t = s + v; } else if (m === 'included') { t = s; v = Math.round(t / 11); s = t - v; } else { v = 0; t = s; }
    document.getElementById('t-s').textContent = s.toLocaleString('ko-KR') + '원'; document.getElementById('t-v').textContent = v.toLocaleString('ko-KR') + '원'; document.getElementById('t-t').textContent = t.toLocaleString('ko-KR') + '원';
  }
  document.getElementById('add').addEventListener('click', function(){ var tr = tb.rows[0].cloneNode(true); tr.querySelectorAll('input').forEach(function(i){ i.value = i.classList.contains('q') ? '1' : ''; }); tb.appendChild(tr); calc(); });
  tb.addEventListener('click', function(e){ if (e.target.classList.contains('rm') && tb.rows.length > 1) { e.target.closest('tr').remove(); calc(); } });
  tb.addEventListener('input', calc); document.getElementById('vm').addEventListener('change', calc); calc();
})();
</script>
<?php mp_foot(); ?>
