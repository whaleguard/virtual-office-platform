<?php
/** 단순 데이터 테이블 공용 관리 화면 (지점·업종·서비스·제휴사·글·FAQ·후기·홍보소재) */
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
require_admin();

$regionOpts = array_combine(regions(), regions());
$T = [
    'branches' => ['title' => '지점', 'order' => 'sort, id', 'list' => ['region' => '지역', 'name' => '지점명', 'address' => '주소', 'price_personal_year' => '개인/연', 'price_corp_year' => '법인/연', 'active' => '노출', 'accept_contracts' => '계약 받기'], 'search' => ['name', 'address'], 'fields' => [
        'region' => ['지역', 'select', $regionOpts], 'name' => ['지점명', 'text'], 'address' => ['도로명 주소', 'text'], 'address_detail' => ['상세 주소 (층)', 'text'],
        'lat' => ['위도', 'text'], 'lng' => ['경도', 'text'], 'room_prefix' => ['호수 접두어 (예: BS)', 'text'],
        'price_personal_year' => ['개인 연간가', 'number'], 'price_corp_year' => ['법인 연간가', 'number'], 'price_personal_month' => ['개인 월간가', 'number'], 'price_corp_month' => ['법인 월간가', 'number'],
        'is_direct' => ['직영점', 'check'], 'has_meeting_room' => ['회의실 있음', 'check'], 'image' => ['지점 사진', 'image'], 'description' => ['설명', 'textarea'], 'sort' => ['정렬', 'number'], 'active' => ['노출', 'check'],
        'accept_contracts' => ['계약 받기 (끄면 사이트에 보이기만 하고, 계약 대신 문의로 연결)', 'check'],
    ]],
    'industries' => ['title' => '업종', 'order' => 'sort, id', 'list' => ['name' => '업종', 'level' => '가능 여부', 'example' => '예시'], 'search' => ['name', 'keywords'], 'fields' => [
        'name' => ['업종명', 'text'], 'level' => ['가능 여부', 'select', ['ok' => '바로 가능', 'check' => '확인 필요', 'no' => '불가']], 'example' => ['예시', 'text'],
        'keywords' => ['검색 키워드 (쉼표 구분)', 'textarea'], 'note' => ['안내 문구', 'text'], 'sort' => ['정렬', 'number'],
    ]],
    'services' => ['title' => '사업자 서비스', 'order' => 'sort, id', 'list' => ['name' => '서비스', 'price' => '가격', 'active' => '노출'], 'search' => ['name'], 'fields' => [
        'code' => ['코드 (영문, URL용)', 'text'], 'name' => ['서비스명', 'text'], 'summary' => ['요약', 'text'], 'body' => ['추가 안내 (기본 상세 안내 아래에 붙습니다. ## 제목, - 목록 지원)', 'textarea'],
        'price' => ['가격 (VAT 포함)', 'number'], 'price_note' => ['가격 비고', 'text'], 'sort' => ['정렬', 'number'], 'active' => ['노출', 'check'],
    ]],
    'affiliates' => ['title' => '제휴사', 'order' => 'sort, id', 'list' => ['name' => '제휴사', 'benefit' => '혜택', 'status' => '상태'], 'search' => ['name'], 'fields' => [
        'name' => ['제휴사명', 'text'], 'logo' => ['로고', 'image'], 'summary' => ['한 줄 소개', 'text'], 'benefit' => ['혜택 요약', 'text'], 'body' => ['상세 안내 (회원 공개)', 'textarea'],
        'coupon_code' => ['쿠폰 코드 (회원 공개)', 'text'], 'url' => ['신청 링크', 'text'], 'status' => ['상태', 'select', ['active' => '이용 가능', 'soon' => '준비중', 'hidden' => '숨김']], 'sort' => ['정렬', 'number'],
    ]],
    'posts' => ['title' => '블로그·자료실', 'order' => 'id DESC', 'list' => ['type' => '분류', 'title' => '제목', 'published' => '공개', 'views' => '조회'], 'search' => ['title'], 'fields' => [
        'type' => ['분류', 'select', ['blog' => '블로그', 'resource' => '자료실', 'template' => '서류 템플릿', 'notice' => '공지']], 'title' => ['제목', 'text'], 'slug' => ['슬러그 (URL, 영문-숫자)', 'text'],
        'summary' => ['요약 (검색 설명)', 'text'], 'body' => ['본문 (## 제목, - 목록, **굵게**)', 'textarea'], 'thumb' => ['썸네일', 'image'], 'attachment' => ['첨부파일 (PDF/이미지)', 'file'], 'published' => ['공개', 'check'],
    ]],
    'faqs' => ['title' => 'FAQ', 'order' => 'sort, id', 'list' => ['q' => '질문', 'keywords' => '챗봇이 찾을 단어', 'featured' => '챗봇 첫 화면'], 'search' => ['q', 'a'], 'fields' => [
        'q' => ['질문', 'text'], 'a' => ['답변', 'textarea'],
        'keywords' => ['챗봇이 찾을 단어 (쉼표 구분, 두 글자 이상. 예: 해지,취소,환불)', 'textarea'], 'link_label' => ['답변 아래 버튼 이름 (비우면 없음)', 'text'], 'link_url' => ['버튼 주소 (예: /pricing.php)', 'text'],
        'featured' => ['챗봇 첫 화면에 노출', 'check'], 'sort' => ['정렬', 'number'],
    ]],
    'reviews' => ['title' => '고객 후기', 'order' => 'sort, id', 'list' => ['company' => '회사', 'person' => '이름', 'body' => '후기', 'active' => '노출'], 'search' => ['company', 'body'], 'fields' => [
        'company' => ['회사명', 'text'], 'person' => ['이름/직함', 'text'], 'industry' => ['업종', 'text'], 'body' => ['후기', 'textarea'], 'photo' => ['사진', 'image'], 'sort' => ['정렬', 'number'], 'active' => ['노출', 'check'],
    ]],
    'guides' => ['title' => '홍보 소재', 'order' => 'month DESC, id DESC', 'list' => ['month' => '월', 'title' => '제목'], 'search' => ['title'], 'fields' => [
        'month' => ['월 (YYYY-MM)', 'text'], 'title' => ['제목', 'text'], 'body' => ['본문', 'textarea'],
    ]],
];
$t = (string) input('t');
if (!isset($T[$t])) redirect('/admin/');
$cfg = $T[$t];
$id = (int) input('id');

if (is_post()) {
    csrf_check();
    if (input('act') === 'delete' && $id) {
        try { q("DELETE FROM `$t` WHERE id = ?", [$id]); flash('삭제했어요.'); } catch (Throwable $e) { flash('삭제할 수 없어요 (연결된 데이터가 있음).', 'err'); }
        redirect("/admin/crud.php?t=$t");
    }
    $data = [];
    foreach ($cfg['fields'] as $f => $def) {
        [$label, $type] = $def;
        if ($type === 'check') { $data[$f] = input($f) ? 1 : 0; continue; }
        if ($type === 'image' || $type === 'file') {
            if (!empty($_FILES[$f]['name'])) { $path = save_upload($_FILES[$f], $t, $type === 'image' ? ['jpg', 'jpeg', 'png', 'webp', 'gif'] : ['pdf', 'jpg', 'jpeg', 'png']); if ($path) $data[$f] = $path; }
            if (input($f . '_del')) $data[$f] = null;
            continue;
        }
        $v = input($f);
        if ($type === 'number') $v = (int) str_replace(',', '', (string) $v);
        if ($type === 'select' && !array_key_exists((string) $v, $def[2])) $v = array_key_first($def[2]);
        if (in_array($f, ['lat', 'lng'], true)) $v = $v === '' ? null : (float) $v;
        $data[$f] = $v;
    }
    if ($t === 'posts' && empty($data['slug'])) $data['slug'] = date('Ymd') . '-' . rand_code(5);
    if ($t === 'posts') $data['slug'] = preg_replace('/[^a-z0-9\-]/', '', strtolower(str_replace(' ', '-', (string) $data['slug']))) ?: rand_code(8);
    try {
        if ($id) update($t, $data, 'id = ?', [$id]); else $id = insert($t, $data);
        flash('저장했어요.');
    } catch (Throwable $e) { flash('저장 실패: ' . (strpos($e->getMessage(), 'Duplicate') !== false ? '중복된 값이 있어요 (코드/슬러그).' : '입력값을 확인하세요.'), 'err'); }
    redirect("/admin/crud.php?t=$t&id=$id");
}

ad_head($cfg['title'], $t);
if ($id || input('new')) {
    $r = $id ? row("SELECT * FROM `$t` WHERE id = ?", [$id]) : [];
    if ($id && !$r) redirect("/admin/crud.php?t=$t");
    if (!$id && $t === 'faqs') $r = ['q' => (string) input('ask'), 'featured' => 0]; // 챗봇 질문에서 '답 만들기'
    ?>
    <div class="mp-head"><h1><?= e($cfg['title']) ?> <?= $id ? '수정' : '추가' ?></h1><a class="btn btn-sm btn-line" href="?t=<?= $t ?>">목록</a></div>
    <form method="post" enctype="multipart/form-data" class="panel ad-form" style="margin-top:0"><?= csrf_field() ?><input type="hidden" name="t" value="<?= $t ?>"><input type="hidden" name="id" value="<?= $id ?>">
    <?php foreach ($cfg['fields'] as $f => $def): [$label, $type] = $def; $v = $r[$f] ?? ($type === 'check' ? 1 : ''); $fid = 'f_' . $f; ?>
      <?php if ($type === 'check'): ?><label class="chk"><input type="checkbox" name="<?= $f ?>" value="1" <?= $v ? 'checked' : '' ?>> <?= e($label) ?></label>
      <?php else: ?>
      <div class="field <?= $type === 'textarea' ? 'full' : '' ?>"><label for="<?= $fid ?>"><?= e($label) ?></label>
        <?php if ($type === 'textarea'): ?><textarea id="<?= $fid ?>" class="inp" name="<?= $f ?>" style="min-height:<?= in_array($f, ['body', 'a'], true) ? '260px' : '100px' ?>"><?= e($v) ?></textarea>
        <?php elseif ($type === 'select'): ?><?= ad_sel($f, $def[2], $v, 'id="' . $fid . '"') ?>
        <?php elseif ($type === 'image' || $type === 'file'): ?><?php if ($v): ?><div style="display:flex;gap:8px;align-items:center"><?= $type === 'image' ? '<img src="' . e($v) . '" alt="" style="height:48px;border-radius:6px">' : '<a class="link-u" href="' . e($v) . '" target="_blank">현재 파일</a>' ?><label class="chk" style="margin:0"><input type="checkbox" name="<?= $f ?>_del" value="1"> 삭제</label></div><?php endif; ?><input id="<?= $fid ?>" class="inp" type="file" name="<?= $f ?>">
        <?php else: ?><input id="<?= $fid ?>" class="inp" type="<?= $type === 'number' ? 'number' : 'text' ?>" name="<?= $f ?>" value="<?= e($v) ?>"><?php endif; ?>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>
      <div class="full" style="display:flex;justify-content:space-between;gap:8px"><button class="btn btn-navy">저장</button></div>
    </form>
    <?php if ($id): ?><form method="post" data-confirm="정말 삭제할까요? 한 번 더" style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="t" value="<?= $t ?>"><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="act" value="delete"><button type="submit" class="btn btn-sm btn-danger">삭제</button></form><?php endif; ?>
    <?php ad_foot(); exit;
}
$w = '1=1'; $p = [];
if ($qq = input('q')) { $w = '(' . implode(' OR ', array_map(fn($c) => "`$c` LIKE ?", $cfg['search'])) . ')'; $p = array_fill(0, count($cfg['search']), "%$qq%"); }
$list = rows("SELECT * FROM `$t` WHERE $w ORDER BY {$cfg['order']} LIMIT 500", $p);
?>
<div class="mp-head"><h1><?= e($cfg['title']) ?> (<?= count($list) ?>)</h1><a class="btn btn-sm btn-gold" href="?t=<?= $t ?>&new=1">+ 추가</a></div>
<form class="filters"><input type="hidden" name="t" value="<?= $t ?>"><input class="inp" name="q" value="<?= e(input('q')) ?>" placeholder="검색"><button class="btn btn-sm btn-navy">검색</button></form>
<div class="panel" style="margin-top:0"><div class="tbl-wrap"><table class="tbl"><thead><tr><?php foreach ($cfg['list'] as $c => $l): ?><th><?= e($l) ?></th><?php endforeach; ?><th></th></tr></thead><tbody>
<?php if (!$list): ?><tr><td colspan="<?= count($cfg['list']) + 1 ?>" class="empty">데이터가 없어요.</td></tr><?php endif; ?>
<?php foreach ($list as $r): ?><tr><?php foreach ($cfg['list'] as $c => $l): $v = $r[$c]; $def = $cfg['fields'][$c] ?? null; ?>
  <td><?php if ($def && $def[1] === 'check') echo $v ? '●' : '-'; elseif ($def && $def[1] === 'select') echo e($def[2][$v] ?? $v); elseif ($def && $def[1] === 'number' && strpos($c, 'price') === 0) echo won($v); else echo e(mb_strimwidth((string) $v, 0, 60, '…')); ?></td>
<?php endforeach; ?><td><a class="btn btn-sm btn-line" href="?t=<?= $t ?>&id=<?= (int) $r['id'] ?>">수정</a></td></tr><?php endforeach; ?>
</tbody></table></div></div>
<?php ad_foot(); ?>
