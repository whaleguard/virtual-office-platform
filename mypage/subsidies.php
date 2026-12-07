<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/mypage.php';
require dirname(__DIR__) . '/inc/gov.php';
$u = require_login(); $uid = (int) $u['id'];
$mode = input('mode') === 'search' ? 'search' : 'rec';
$list = [];
if ($mode === 'rec') {
    // 내 계약 업종·지역 기반 추천
    $mine = rows('SELECT c.industries, b.region FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND c.status = "active"', [$uid]);
    $map = ['통신판매' => ['판로', '온라인', '수출', '마케팅'], '정보통신' => ['기술', 'R&D', 'SW', '디지털'], '전문' => ['컨설팅', '창업', '기술'], '교육' => ['교육', '콘텐츠'], '출판' => ['콘텐츠', '영상'], '도소매' => ['판로', '수출', '유통'], '식품' => ['식품', '판로'], '화장품' => ['수출', '판로'], '제조' => ['제조', '기술', '스마트공장']];
    $kw = ['창업', '소상공인'];
    $regs = [];
    foreach ($mine as $m) {
        $regs[] = $m['region'];
        foreach (explode(',', $m['industries']) as $ind) foreach ($map as $k => $v) if (mb_strpos($ind, $k) !== false) $kw = array_merge($kw, $v);
    }
    $list = gov_search('subsidy', ['keywords' => array_unique($kw), 'regions' => array_unique($regs)]);
} elseif (input('q') !== '' || input('cat') !== '') {
    $list = gov_search('subsidy', ['q' => trim(input('q') . ' ' . input('cat'))]);
}
mp_head('정부지원금', 'subsidies');
?>
<div class="mp-head"><div><h1>정부지원금</h1><p class="lead" style="margin-top:6px">중소기업·소상공인을 위한 정부 지원사업을 검색하고 확인할 수 있습니다.</p></div></div>
<div class="tabs" style="margin-top:0"><a class="<?= $mode === 'rec' ? 'on' : '' ?>" href="?mode=rec">맞춤 추천</a><a class="<?= $mode === 'search' ? 'on' : '' ?>" href="?mode=search">직접 검색</a></div>
<?php if ($mode === 'search'): ?>
<section class="panel"><form class="filters" style="margin:0"><input type="hidden" name="mode" value="search"><div style="flex:1;min-width:220px"><label class="lbl" for="sq">사업명 · 기관</label><input id="sq" class="inp" style="width:100%" name="q" value="<?= e(input('q')) ?>"></div>
  <div><label class="lbl" for="sc">분야</label><select id="sc" class="inp" name="cat"><option value="">전체</option><?php foreach (['금융', '기술', '인력', '수출', '내수', '창업', '경영'] as $cat): ?><option <?= input('cat') === $cat ? 'selected' : '' ?>><?= $cat ?></option><?php endforeach; ?></select></div><button class="btn btn-sm btn-navy">검색</button></form></section>
<?php endif; ?>
<section class="panel"><h2><?= $mode === 'rec' ? '추천 공고' : '검색 결과' ?> (<?= count($list) ?>건)</h2>
  <?php if ($mode === 'rec'): ?><p class="hint">계약 업종과 지점 지역을 기준으로 추천합니다.</p><?php endif; ?>
  <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><thead><tr><th>지원사업</th><th>소관기관</th><th>분야</th><th>신청기간</th></tr></thead><tbody>
  <?php if (!$list): ?><tr><td colspan="4" class="empty">조건에 맞는 추천 공고가 없습니다.<?= cfg('public_data.bizinfo_key') ? '' : ' (관리자: 기업마당 API 키 설정 필요)' ?></td></tr><?php endif; ?>
  <?php foreach ($list as $g): ?><tr><td><a class="link-u" href="<?= e($g['url']) ?>" target="_blank" rel="noopener"><?= e($g['title']) ?></a></td><td><?= e($g['org']) ?></td><td class="muted"><?= e($g['category']) ?></td><td><?= date_kr($g['start_date']) ?> ~ <?= date_kr($g['end_date']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</section>
<?php mp_foot(); ?>
