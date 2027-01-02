<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/layout.php';

$u = user();
$errors = [];

if (is_post()) {
    csrf_check();
    $u = require_login();
    $type = input('biz_type') === 'corp' ? 'corp' : 'personal';
    $cycle = input('cycle') === 'month' ? 'month' : 'year';
    $b = row('SELECT * FROM branches WHERE id = ? AND active = 1', [(int) input('branch_id')]);
    $inds = array_slice(array_filter(array_map('trim', explode(',', (string) input('industries')))), 0, 3);
    $validInds = array_column(rows('SELECT name FROM industries WHERE level <> "no"'), 'name');
    $inds = array_values(array_intersect($inds, $validInds));
    if (!$b) $errors[] = '지점을 선택해 주세요.';
    elseif (!$b['accept_contracts']) $errors[] = $b['name'] . '은 지금 온라인 계약을 받지 않아요. 다른 지점을 고르거나 문의를 남겨 주세요.';
    if (!$inds) $errors[] = '업종을 1개 이상 선택해 주세요.';
    if (input('ceo_name') === '') $errors[] = '대표자명을 입력해 주세요.';
    if (!preg_match('/^01\d{8,9}$/', preg_replace('/\D/', '', input('ceo_phone')))) $errors[] = '대표자 휴대폰 번호를 확인해 주세요.';
    if (!preg_match('/^\d{6}$/', input('ceo_birth'))) $errors[] = '생년월일 6자리를 입력해 주세요.';
    if ($type === 'corp' && input('company_name') === '') $errors[] = '법인명을 입력해 주세요.';
    if (!input('agree')) $errors[] = '약관 및 임대 조건에 동의해 주세요.';
    if (!$errors) {
        $price = branch_price($b, $type, $cycle);
        $rate = referral_discount_rate($u);
        $discount = (int) floor($price * $rate / 100);
        $cid = insert('contracts', [
            'doc_no' => new_doc_no(), 'user_id' => $u['id'], 'branch_id' => $b['id'], 'biz_type' => $type,
            'industries' => implode(',', $inds), 'company_name' => input('company_name'), 'ceo_name' => input('ceo_name'),
            'ceo_phone' => phone_fmt(input('ceo_phone')), 'ceo_birth' => input('ceo_birth'), 'ceo_address' => input('ceo_address'),
            'cycle' => $cycle, 'amount' => $price, 'discount' => $discount,
            'customer_key' => 'CUST' . $u['id'] . '-' . bin2hex(random_bytes(6)),
        ]);
        $orderId = new_order_id();
        $name = $b['name'] . ' 비상주사무실 (' . ($type === 'corp' ? '법인' : '개인') . '·' . ($cycle === 'month' ? '월간' : '연간') . ')';
        insert('payments', ['order_id' => $orderId, 'user_id' => $u['id'], 'contract_id' => $cid, 'order_name' => $name, 'amount' => $price - $discount, 'buyer_name' => input('ceo_name')]);
        redirect('/contract/pay.php?order=' . urlencode($orderId));
    }
}

$industries = rows('SELECT name, example, level, note FROM industries ORDER BY sort');
$branches = [];
foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) {
    $branches[$b['region']][] = ['id' => (int) $b['id'], 'name' => $b['name'], 'addr' => trim($b['address'] . ' ' . $b['address_detail']), 'direct' => (int) $b['is_direct'], 'meet' => (int) $b['has_meeting_room'], 'ok' => (int) $b['accept_contracts'], 'ask' => branch_inquiry_url($b),
        'p' => ['personal' => ['year' => (int) $b['price_personal_year'], 'month' => (int) $b['price_personal_month']], 'corp' => ['year' => (int) $b['price_corp_year'], 'month' => (int) $b['price_corp_month']]]];
}
$pre = row('SELECT id, region, name, accept_contracts FROM branches WHERE id = ? AND active = 1', [(int) (input('branch') ?: input('branch_id'))]);
$preBranch = $pre && $pre['accept_contracts'] ? (int) $pre['id'] : 0;
$minP = min_prices();
$init = [
    'type' => input('biz_type', input('type')) === 'corp' ? 'corp' : (input('biz_type', input('type')) === 'personal' ? 'personal' : ''),
    'cycle' => input('cycle') === 'month' ? 'month' : 'year',
    'inds' => array_values(array_filter(explode(',', (string) input('industries')))),
    'region' => $pre['region'] ?? (string) input('region'), 'branch' => $preBranch,
    'step' => $errors ? 4 : 1,
];
// 주소로 직접 지정한 값은 전에 고르다 만 내용보다 우선
$given = array_values(array_filter([input('type') || input('biz_type') ? 'type' : '', input('cycle') ? 'cycle' : '', input('branch') || input('region') ? 'region' : '', input('branch') || input('region') ? 'branch' : '']));
$refRate = $u ? referral_discount_rate($u) : (!empty($_COOKIE['vop_ref']) ? (int) setting('referral_discount', '10') : 0);

page_head('비상주사무실 계약하기', '', ['body_class' => 'wz-page']);
?>
<div class="wz" id="wz">
  <ol class="wz-steps" aria-label="진행 단계">
    <li data-s="1"><span>1</span>사업자·업종</li><li data-s="2"><span>2</span>지역</li><li data-s="3"><span>3</span>지점</li><li data-s="4"><span>4</span>계약 정보·결제</li>
  </ol>
  <form method="post" class="wz-body" id="wzf" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="biz_type" id="f-type"><input type="hidden" name="industries" id="f-inds"><input type="hidden" name="branch_id" id="f-branch"><input type="hidden" name="cycle" id="f-cycle">
    <section class="wz-main">
      <?php foreach ($errors as $er): ?><p class="err" role="alert"><?= e($er) ?></p><?php endforeach; ?>

      <div data-step="1">
        <h1>사업자 유형과 업종을 알려 주세요</h1>
        <p class="lead" style="margin-top:8px">아직 사업자가 없어도 계약할 수 있어요.</p>
        <div class="lbl" style="margin-top:28px">사업자 유형</div>
        <div class="opt-grid g2">
          <button type="button" class="opt" data-type="personal"><b>개인사업자</b><small>연 <?= number_format($minP['py']) ?>원부터</small></button>
          <button type="button" class="opt" data-type="corp"><b>법인사업자</b><small>연 <?= number_format($minP['cy']) ?>원부터 · 본점 등기 가능</small></button>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:32px"><span class="lbl">업종 (최대 3개)</span><span class="hint"><span id="ind-n">0</span>/3</span></div>
        <div class="opt-grid g3" id="ind-grid"></div>
      </div>

      <div data-step="2" hidden>
        <h1>어느 지역 주소가 필요하세요?</h1>
        <div class="opt-grid g4" id="reg-grid" style="margin-top:28px"></div>
      </div>

      <div data-step="3" hidden>
        <h1>지점을 선택하세요</h1>
        <p class="hint" id="br-note" style="margin-top:8px" hidden></p>
        <div class="opt-grid" id="br-grid" style="margin-top:28px"></div>
      </div>

      <div data-step="4" hidden>
        <h1>계약 정보를 입력해 주세요</h1>
        <div class="lbl" style="margin-top:24px">결제 주기</div>
        <div class="opt-grid g2" id="cyc-grid">
          <button type="button" class="opt" data-cycle="year"><b>연간 결제</b><small id="cyc-year"></small></button>
          <button type="button" class="opt" data-cycle="month"><b>월간 결제</b><small id="cyc-month"></small></button>
        </div>
        <div style="margin-top:24px">
          <div class="field" id="fld-company"><label for="company_name"><span id="lbl-company">상호명 (선택)</span></label><input id="company_name" class="inp" name="company_name" value="<?= e(input('company_name')) ?>" placeholder="사업자등록 예정 상호"></div>
          <div class="row2">
            <div class="field"><label for="ceo_name">대표자명</label><input id="ceo_name" class="inp" name="ceo_name" value="<?= e(input('ceo_name', $u['name'] ?? '')) ?>" required></div>
            <div class="field"><label for="ceo_phone">대표자 휴대폰</label><input id="ceo_phone" class="inp" name="ceo_phone" inputmode="tel" value="<?= e(input('ceo_phone', $u['phone'] ?? '')) ?>" required></div>
          </div>
          <div class="row2">
            <div class="field"><label for="ceo_birth">생년월일 6자리</label><input id="ceo_birth" class="inp" name="ceo_birth" inputmode="numeric" maxlength="6" placeholder="예) 900101" value="<?= e(input('ceo_birth')) ?>" required></div>
            <div class="field"><label for="ceo_address">대표자 주소 (계약서 기재용)</label><input id="ceo_address" class="inp" name="ceo_address" value="<?= e(input('ceo_address')) ?>"></div>
          </div>
        </div>
        <label class="chk"><input type="checkbox" name="agree" value="1"> (필수) <a class="link-u" href="/terms.php" target="_blank">이용약관</a>, 임대 조건, <a class="link-u" href="/privacy.php" target="_blank">개인정보 수집·이용</a>에 동의합니다</label>
        <p class="hint">결제 후 전자계약서 서명 화면으로 이동합니다. 사업자등록 반려 시 100% 환불됩니다.</p>
        <?php if (!$u): ?><p class="hint" style="color:var(--amber)">다음 단계에서 로그인(또는 3초 간편가입)이 필요해요. 입력한 내용은 유지됩니다.</p><?php endif; ?>
      </div>

      <div class="wz-nav">
        <button type="button" class="btn btn-line" id="btn-prev">이전</button>
        <button type="button" class="btn btn-navy" id="btn-next">다음 단계</button>
      </div>
    </section>

    <aside class="wz-side">
      <div class="kicker">선택한 내용</div>
      <dl><dt>유형</dt><dd id="s-type">-</dd><dt>업종</dt><dd id="s-inds">-</dd><dt>지역</dt><dd id="s-reg">-</dd><dt>지점</dt><dd id="s-br">-</dd><dt>결제</dt><dd id="s-cyc">-</dd></dl>
      <div class="wz-total"><span style="color:#A9B1BF;font-size:14px">결제 금액 (VAT 포함)</span><b id="s-total">-</b></div>
      <p id="s-disc" style="font-size:12px;color:var(--gold-l);margin:8px 0 0" hidden></p>
      <p style="font-size:12px;color:#A9B1BF;margin:12px 0 0">보증금 0원 · 반려 시 100% 환불</p>
    </aside>
  </form>
</div>
<script>
(function(){
  var IND = <?= json_encode($industries, JSON_UNESCAPED_UNICODE) ?>;
  var BR = <?= json_encode($branches, JSON_UNESCAPED_UNICODE) ?>;
  var REGIONS = <?= json_encode(regions(), JSON_UNESCAPED_UNICODE) ?>;
  var S = <?= json_encode($init, JSON_UNESCAPED_UNICODE) ?>;
  var REF = <?= (int) $refRate ?>;
  var LOGGED = <?= $u ? 'true' : 'false' ?>;
  var KEY = 'vop_wz';
  var GIVEN = <?= json_encode($given) ?>;
  var FIELDS = ['company_name','ceo_name','ceo_phone','ceo_birth','ceo_address'];
  // 고르다 만 내용 되살리기. 입력 오류로 돌아온 화면은 방금 보낸 값을 그대로 씀
  <?php if (!$errors): ?>
  try {
    var saved = JSON.parse(sessionStorage.getItem(KEY) || 'null');
    if (saved) {
      var url = {}; GIVEN.forEach(function(k){ url[k] = S[k]; });
      S = Object.assign(S, saved, url);
      FIELDS.forEach(function(k){ var el = document.getElementById(k); if (el && saved.f && saved.f[k]) el.value = saved.f[k]; });
    }
  } catch(e){}
  <?php endif; ?>
  var $ = function(id){return document.getElementById(id);};
  function esc(s){var d=document.createElement('div');d.textContent=s==null?'':s;return d.innerHTML;}
  function won(n){return Number(n).toLocaleString('ko-KR')+'원';}
  function findBranch(){ for (var r in BR) for (var i=0;i<BR[r].length;i++) if (BR[r][i].id == S.branch) return BR[r][i]; return null; }
  function save(){ S.f = {}; FIELDS.forEach(function(k){ S.f[k] = $(k).value; }); try{sessionStorage.setItem(KEY, JSON.stringify(S));}catch(e){} }

  function drawInds(){
    $('ind-grid').innerHTML = IND.map(function(i){
      var on = S.inds.indexOf(i.name) > -1, no = i.level === 'no';
      return '<button type="button" class="opt lv-'+i.level+(on?' on':'')+'" data-ind="'+esc(i.name)+'"'+(no?' disabled aria-disabled="true"':'')+' aria-pressed="'+on+'"><b>'+esc(i.name)+'</b><small>'+esc(no ? '비상주 불가 · '+i.note : (i.level==='check' ? '확인 필요 · '+(i.note||i.example) : i.example))+'</small></button>';
    }).join('');
    $('ind-n').textContent = S.inds.length;
  }
  function drawRegions(){
    $('reg-grid').innerHTML = REGIONS.filter(function(r){return BR[r];}).map(function(r){
      return '<button type="button" class="opt'+(S.region===r?' on':'')+'" data-reg="'+esc(r)+'" style="text-align:center"><b>'+esc(r)+'</b><small>'+BR[r].length+'개 지점'+(BR[r].some(function(b){return b.ok;})?' · 바로 계약':' · 문의')+'</small></button>';
    }).join('');
  }
  function drawBranches(){
    var list = BR[S.region] || [], open = list.filter(function(b){return b.ok;}), where = REGIONS.filter(function(r){ return (BR[r]||[]).some(function(b){return b.ok;}); });
    $('br-note').hidden = list.length === open.length;
    $('br-note').innerHTML = open.length ? '흐리게 보이는 지점은 문의로 안내해 드려요. <a class="link-u" href="/inquiry.php?type=general">문의 남기기</a>'
      : '이 지역은 지금 문의로 안내해 드려요. <a class="link-u" href="'+esc(list.length===1 ? list[0].ask : '/inquiry.php?type=general&subject='+encodeURIComponent(S.region+' 지역 입점 문의'))+'">입점 문의 남기기</a>'+(where.length ? ' · 바로 계약할 수 있는 지역: '+esc(where.join(', ')) : '');
    $('br-grid').innerHTML = list.map(function(b){
      var p = b.p[S.type||'personal'];
      return '<button type="button" class="opt'+(S.branch==b.id?' on':'')+'" data-br="'+b.id+'"'+(b.ok?'':' disabled')+' style="display:flex;justify-content:space-between;gap:12px;align-items:center"><span><b>'+esc(b.name)+'</b><small>'+esc(b.addr)+'</small></span><span style="text-align:right;flex:none"><small>'+(b.ok?(b.direct?'직영 ':'')+(b.meet?'· 회의실':''):'문의')+'</small><b>연 '+won(p.year)+'</b></span></button>';
    }).join('') || '<div class="empty">이 지역에 지점이 없어요</div>';
  }
  function price(){ var b = findBranch(); if (!b || !S.type) return 0; return b.p[S.type][S.cycle]; }
  function summary(){
    $('s-type').textContent = S.type ? (S.type==='corp'?'법인사업자':'개인사업자') : '-';
    $('s-inds').textContent = S.inds.join(', ') || '-';
    $('s-reg').textContent = S.region || '-';
    var b = findBranch(); $('s-br').textContent = b ? b.name : '-';
    $('s-cyc').textContent = S.cycle==='month' ? '월간 (매달 자동결제)' : '연간 (일시 결제)';
    var p = price();
    if (p && REF) { var d = Math.floor(p*REF/100); $('s-total').textContent = won(p-d); $('s-disc').hidden = false; $('s-disc').textContent = '추천 할인 '+REF+'% 적용 (−'+won(d)+')'; }
    else { $('s-total').textContent = p ? won(p) : '-'; $('s-disc').hidden = true; }
    if (b && S.type) { $('cyc-year').textContent = '연 '+won(b.p[S.type].year)+' · 월 '+won(Math.round(b.p[S.type].year/12))+' 꼴'; $('cyc-month').textContent = '월 '+won(b.p[S.type].month)+' · 약정 없음'; }
    $('lbl-company').textContent = S.type==='corp' ? '법인명 (필수)' : '상호명 (선택)';
    document.querySelectorAll('[data-type]').forEach(function(x){x.classList.toggle('on', x.getAttribute('data-type')===S.type);});
    document.querySelectorAll('[data-cycle]').forEach(function(x){x.classList.toggle('on', x.getAttribute('data-cycle')===S.cycle);});
    $('f-type').value = S.type; $('f-inds').value = S.inds.join(','); $('f-branch').value = S.branch || ''; $('f-cycle').value = S.cycle;
  }
  function canNext(){
    if (S.step===1) return S.type && S.inds.length>0;
    if (S.step===2) return !!S.region;
    if (S.step===3) { var b = findBranch(); return !!b && !!b.ok; }
    return true;
  }
  function go(){
    document.querySelectorAll('[data-step]').forEach(function(el){ el.hidden = +el.getAttribute('data-step') !== S.step; });
    document.querySelectorAll('.wz-steps li').forEach(function(li){ var n=+li.getAttribute('data-s'); li.className = n===S.step?'on':(n<S.step?'done':''); });
    $('btn-prev').style.visibility = S.step===1 ? 'hidden' : 'visible';
    $('btn-next').textContent = S.step===4 ? (LOGGED ? '결제하기' : '로그인하고 결제하기') : '다음 단계';
    $('btn-next').disabled = !canNext();
    if (S.step===2) drawRegions(); if (S.step===3) drawBranches();
    summary(); save();
  }
  document.addEventListener('click', function(e){
    var t = e.target.closest('button'), was = S.step; if (!t) return;
    if (t.hasAttribute('data-type')) { S.type = t.getAttribute('data-type'); }
    else if (t.hasAttribute('data-ind')) { var n=t.getAttribute('data-ind'), k=S.inds.indexOf(n); if (k>-1) S.inds.splice(k,1); else if (S.inds.length<3) S.inds.push(n); drawInds(); }
    else if (t.hasAttribute('data-reg')) { if (S.region!==t.getAttribute('data-reg')) S.branch=0; S.region=t.getAttribute('data-reg'); drawRegions(); S.step=3; }
    else if (t.hasAttribute('data-br')) { S.branch=+t.getAttribute('data-br'); drawBranches(); }
    else if (t.hasAttribute('data-cycle')) { S.cycle=t.getAttribute('data-cycle'); }
    else if (t.id==='btn-prev') { S.step=Math.max(1,S.step-1); }
    else if (t.id==='btn-next') {
      if (!canNext()) return;
      if (S.step<4) { S.step++; if (S.step===3 && !S.region) S.step=2; }
      else {
        if (!LOGGED) { save(); location.href='/login.php?next='+encodeURIComponent('/contract/?resume=1'); return; }
        summary(); save(); $('wzf').submit(); return; // 저장분은 결제 화면에서 지움
      }
    } else return;
    go();
    // 단계가 바뀌면 새 단계의 첫 줄부터 보이게
    if (S.step !== was) document.querySelector('.wz-steps').scrollIntoView({ block: 'start' });
  });
  var cur = findBranch(); if (S.branch && (!cur || !cur.ok)) S.branch = 0;
  if (S.branch && !S.region) { for (var r in BR) BR[r].forEach(function(b){ if (b.id==S.branch) S.region=r; }); }
  if (<?= isset($_GET['resume']) ? 'true' : 'false' ?> && S.type && S.branch) S.step = 4;
  // 앞 단계가 비어 있으면 그 단계로
  if (!S.type || !S.inds.length) S.step = 1; else if (S.step > 2 && !S.region) S.step = 2; else if (S.step > 3 && !S.branch) S.step = 3;
  FIELDS.forEach(function(k){ $(k).addEventListener('input', save); });
  drawInds(); go();
})();
</script>
<?php page_foot(['scripts' => '<style>.wz-page .float-cta{display:none}</style>']); ?>
