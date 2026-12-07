<?php
require dirname(__DIR__) . '/inc/boot.php';
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 40);
if ($q === '') json_out(['level' => 'none', 'title' => '업종명을 입력해 주세요.']);

$best = null; $score = 0;
foreach (rows('SELECT * FROM industries') as $i) {
    $s = 0;
    if (mb_strpos($i['name'], $q) !== false || mb_strpos($q, $i['name']) !== false) $s = 3;
    foreach (array_filter(array_map('trim', explode(',', $i['keywords']))) as $kw) {
        if (mb_strpos($q, $kw) !== false || mb_strpos($kw, $q) !== false) { $s = max($s, mb_strlen($kw) >= 2 ? 2 : 1); }
    }
    if ($s > $score) { $score = $s; $best = $i; }
}
if (!$best) json_out(['level' => 'none', 'title' => '목록에서 찾지 못했어요.', 'message' => '업종 상담을 남겨 주시면 계약 전에 확인해 드립니다.']);
$msg = [
    'ok' => ['바로 계약 가능한 업종이에요.', '[' . $best['name'] . '] ' . $best['example']],
    'check' => ['계약 전 확인이 필요해요.', '[' . $best['name'] . '] ' . ($best['note'] ?: '인허가·시설 기준 확인 후 안내드려요.')],
    'no' => ['비상주 주소로는 어려운 업종이에요.', '[' . $best['name'] . '] ' . ($best['note'] ?: '영업 공간이 필요한 업종입니다.')],
][$best['level']];
json_out(['level' => $best['level'], 'industry' => $best['name'], 'title' => $msg[0], 'message' => $msg[1]]);
