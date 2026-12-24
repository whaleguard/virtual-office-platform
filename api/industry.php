<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/chatbot.php';
$q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 40);
if ($q === '') json_out(['level' => 'none', 'title' => '업종명을 입력해 주세요.']);

$best = null; $score = 0;
foreach (rows('SELECT * FROM industries') as $i) {
    $s = 0;
    if (mb_strlen($q) >= 2 && mb_stripos($i['name'], $q) !== false || mb_stripos($q, $i['name']) !== false) $s = 3;
    foreach (array_filter(array_map('trim', explode(',', $i['keywords']))) as $kw) {
        // 한 글자('앱', '웹')는 똑같을 때만. 아니면 'a' 하나로 SaaS 가 잡힘
        if (mb_strlen($q) < 2 ? $kw === $q : (mb_stripos($q, $kw) !== false || mb_stripos($kw, $q) !== false)) { $s = max($s, mb_strlen($kw) >= 2 ? 2 : 1); }
    }
    if ($s > $score) { $score = $s; $best = $i; }
}
if (!$best) json_out(['level' => 'none', 'title' => '목록에서 찾지 못했어요.', 'message' => '업종 상담을 남겨 주시면 계약 전에 확인해 드립니다.']);
$msg = industry_message($best);
json_out(['level' => $best['level'], 'industry' => $best['name'], 'title' => $msg[0], 'message' => $msg[1]]);
