<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/chatbot.php';
if (!is_post() || setting('float_bot', '1') !== '1') json_out(['error' => 'not_available'], 404);

// 한 사람이 10분에 60번까지
$t = array_filter($_SESSION['chat_t'] ?? [], fn($x) => $x > time() - 600);
if (count($t) >= 60) json_out(['text' => '잠시 후 다시 물어봐 주세요.', 'links' => [], 'chips' => []], 429);
$t[] = time();
$_SESSION['chat_t'] = array_values($t);

$id = (int) input('id');
$q = input('q');
$q = is_string($q) ? mb_substr(mb_scrub($q), 0, 100) : '';
if ($id) {
    $f = row('SELECT * FROM faqs WHERE id = ?', [$id]);
    json_out($f ? chat_faq_reply($f) : chat_welcome());
}
if (chat_norm($q) === '') json_out(chat_welcome());
$r = chat_answer($q);
if (!$r['found']) chat_log_miss($q);
json_out($r);
