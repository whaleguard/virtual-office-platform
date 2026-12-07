<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
require dirname(__DIR__) . '/inc/gov.php';
$u = require_login(); $uid = (int) $u['id'];
$LIC = ['소프트웨어개발', '정보통신', '건축설계', '전기공사', '토목공사', '시설물유지관리', '환경컨설팅', '교육서비스', '인쇄출판', '광고홍보', '학술연구', '행사기획', '디자인', '청소용역'];
$REV = ['' => '선택하세요', '100000000' => '1억 미만', '500000000' => '5억 미만', '1000000000' => '10억 미만', '5000000000' => '50억 미만', '0' => '50억 이상'];
$pref = row('SELECT * FROM gov_prefs WHERE user_id = ?', [$uid]) ?: ['licenses' => '', 'regions' => '', 'revenue' => ''];
if (is_post()) {
    csrf_check();
    $lic = array_values(array_intersect((array) ($_POST['lic'] ?? []), $LIC));
    $reg = array_values(array_intersect((array) ($_POST['reg'] ?? []), regions()));
    $rev = array_key_exists((string) input('revenue'), $REV) ? (string) input('revenue') : '';
    q('REPLACE INTO gov_prefs (user_id, licenses, regions, revenue) VALUES (?,?,?,?)', [$uid, implode(',', $lic), implode(',', $reg), $rev]);
    flash('조건을 저장했어요. 맞는 공고를 추천해 드릴게요.');
    redirect('/mypage/gov.php');
}
$mode = input('mode') === 'search' ? 'search' : 'rec';
$myLic = array_filter(explode(',', $pref['licenses'])); $myReg = array_filter(explode(',', $pref['regions']));
$list = [];
if ($mode === 'rec' && $myLic) {
    $kw = [];
    foreach ($myLic as $l) $kw = array_merge($kw, [$l, mb_substr($l, 0, 2)]);
    $list = gov_search('bid', ['keywords' => array_unique($kw), 'regions' => $myReg, 'max_amount' => $pref['revenue'] ? (int) $pref['revenue'] : 0]);
} elseif ($mode === 'search' && input('q') !== '') {
    $list = gov_search('bid', ['q' => input('q'), 'regions' => array_filter([(string) input('region')])]);
}
mp_head('나라장터 조회', 'gov');
?>
<div class="mp-head"><div><h1>나라장터조회</h1><p class="lead" style="margin-top:6px">나라장터 입찰공고를 검색하고 맞춤 추천을 받을 수 있습니다.</p></div></div>
<div class="tabs" style="margin-top:0"><a class="<?= $mode === 'rec' ? 'on' : '' ?>" href="?mode=rec">맞춤 추천</a><a class="<?= $mode === 'search' ? 'on' : '' ?>" href="?mode=search">직접 검색</a></div>
<?php if ($mode === 'rec'): ?>
<section class="panel">
  <h2>맞춤공고 추천받기</h2><p class="hint">업종과 지역을 설정하면 참가 가능한 공고를 추천해 드립니다.</p>
  <form method="post"><?= csrf_field() ?>
    <div class="lbl" style="margin-top:12px">업종 / 면허</div>
    <div class="chips"><?php foreach ($LIC as $l): ?><label class="chip" style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" name="lic[]" value="<?= e($l) ?>" <?= in_array($l, $myLic, true) ? 'checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?></div>
    <div class="lbl" style="margin-top:16px">참가 가능 지역</div>
    <div class="chips"><?php foreach (regions() as $r): ?><label class="chip" style="display:inline-flex;gap:6px;align-items:center"><input type="checkbox" name="reg[]" value="<?= e($r) ?>" <?= in_array($r, $myReg, true) ? 'checked' : '' ?>> <?= e($r) ?></label><?php endforeach; ?></div>
    <div class="field" style="margin-top:16px;max-width:280px"><label for="rv">연매출 (선택)</label><select id="rv" class="inp" name="revenue"><?php foreach ($REV as $k => $v): ?><option value="<?= e($k) ?>" <?= (string) $pref['revenue'] === (string) $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select><span class="hint">매출 대비 적정 규모의 공고를 우선 추천합니다.</span></div>
    <button class="btn btn-navy">설정 저장 및 추천받기</button>
  </form>
</section>
<?php else: ?>
<section class="panel"><form class="filters" style="margin:0"><input type="hidden" name="mode" value="search"><div style="flex:1;min-width:220px"><label class="lbl" for="gq">공고명 · 기관명</label><input id="gq" class="inp" style="width:100%" name="q" value="<?= e(input('q')) ?>" placeholder="예) 홈페이지 구축"></div><div><label class="lbl" for="gr">지역</label><select id="gr" class="inp" name="region"><option value="">전체</option><?php foreach (regions() as $r): ?><option <?= input('region') === $r ? 'selected' : '' ?>><?= e($r) ?></option><?php endforeach; ?></select></div><button class="btn btn-sm btn-navy">검색</button></form></section>
<?php endif; ?>
<?php if ($list || ($mode === 'rec' && $myLic) || input('q') !== ''): ?>
<section class="panel"><h2>공고 (<?= count($list) ?>건)</h2>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>공고명</th><th>기관</th><th>분류</th><th>추정가격</th><th>마감</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="5" class="empty">조건에 맞는 공고가 없습니다.<?= cfg('public_data.g2b_service_key') ? '' : ' (관리자: 공공데이터 서비스키 설정 필요)' ?></td></tr><?php endif; ?>
  <?php foreach ($list as $g): ?><tr><td><a class="link-u" href="<?= e($g['url']) ?>" target="_blank" rel="noopener"><?= e($g['title']) ?></a></td><td><?= e($g['org']) ?></td><td class="muted"><?= e($g['category']) ?></td><td><?= $g['amount'] ? won($g['amount']) : '-' ?></td><td><?= date_kr($g['end_date']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php endif; ?>
<?php mp_foot(); ?>
