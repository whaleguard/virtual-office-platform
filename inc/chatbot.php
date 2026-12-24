<?php
/**
 * 자주 묻는 질문 챗봇. 외부 AI 없이 관리자가 적어 둔 답(FAQ)과 지점·업종 데이터에서만 답을 찾습니다.
 * 답을 못 찾은 질문은 chat_misses 에 모아 관리자 › 챗봇 질문에서 답을 추가할 수 있게 합니다.
 */

/** 띄어쓰기·문장부호·대소문자를 무시하고 비교하기 위한 정리 */
function chat_norm(string $s): string
{
    return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($s));
}

function chat_words(string $csv): array
{
    return array_values(array_unique(array_filter(array_map('chat_norm', explode(',', $csv)), fn($w) => mb_strlen($w) >= 2)));
}

function chat_has(string $nq, array $words): bool
{
    foreach ($words as $w) if (mb_strpos($nq, $w) !== false) return true;
    return false;
}

/** 두 글자씩 겹치는 비율 (0~1). 질문을 거의 그대로 친 경우를 잡음 */
function chat_similarity(string $a, string $b): float
{
    $grams = function (string $s): array {
        $g = [];
        for ($i = 0, $n = mb_strlen($s) - 1; $i < $n; $i++) $g[mb_substr($s, $i, 2)] = true;
        return $g;
    };
    $x = $grams($a); $y = $grams($b);
    return $x && $y ? 2 * count(array_intersect_key($x, $y)) / (count($x) + count($y)) : 0.0;
}

/** 업종 확인 결과 문구 (첫 화면 업종 확인과 챗봇이 함께 씀) */
function industry_message(array $i): array
{
    return [
        'ok' => ['바로 계약 가능한 업종이에요.', '[' . $i['name'] . '] ' . $i['example']],
        'check' => ['계약 전 확인이 필요해요.', '[' . $i['name'] . '] ' . ($i['note'] ?: '인허가·시설 기준 확인 후 안내드려요.')],
        'no' => ['비상주 주소로는 어려운 업종이에요.', '[' . $i['name'] . '] ' . ($i['note'] ?: '영업 공간이 필요한 업종입니다.')],
    ][$i['level']];
}

function chat_reply(string $text, array $links = [], array $chips = [], bool $found = true): array
{
    return ['text' => $text, 'links' => array_map(fn($l) => ['label' => $l[0], 'url' => $l[1]], $links), 'chips' => $chips, 'found' => $found];
}

function chat_chips(array $faqs): array
{
    return array_map(fn($f) => ['id' => (int) $f['id'], 'label' => $f['q']], array_values($faqs));
}

function chat_faq_reply(array $f, array $related = []): array
{
    $links = $f['link_label'] !== '' && preg_match('#^(/(?!/)|https?://)#', $f['link_url']) ? [[$f['link_label'], $f['link_url']]] : [];
    return chat_reply($f['a'], $links, chat_chips($related));
}

function chat_contact_links(): array
{
    $l = [];
    if (setting('float_kakao', '0') === '1' && preg_match('#^https?://#', setting('float_kakao_url'))) $l[] = ['카카오톡 상담', setting('float_kakao_url')];
    if (preg_match('/\d{2,}/', setting('company_phone'))) $l[] = ['전화 ' . setting('company_phone'), 'tel:' . preg_replace('/[^0-9+]/', '', setting('company_phone'))];
    $l[] = ['문의 남기기', '/inquiry.php?type=general'];
    return $l;
}

/** 처음 열었을 때 */
function chat_welcome(): array
{
    return chat_reply("안녕하세요, " . brand() . "입니다.\n궁금한 점을 적어 주시거나 아래에서 골라 주세요.", [], chat_chips(rows('SELECT id, q FROM faqs WHERE featured = 1 ORDER BY sort, id LIMIT 5')));
}

/** "해운대에 지점 있나요" 처럼 지역 이름이 들어간 질문 */
function chat_branch(string $nq): ?array
{
    if (mb_strlen($nq) > 6 && !chat_has($nq, ['지점', '주소', '위치', '어디', '있나', '있어', '있는', '있습', '가격', '얼마', '비용', '요금', '가능'])) return null;
    $best = 0; $hit = []; $label = '';
    foreach (rows('SELECT * FROM branches WHERE active = 1 ORDER BY sort, id') as $b) {
        $tokens = [$b['region']];
        foreach (preg_split('/\s+/u', $b['name'] . ' ' . $b['address']) as $w) $tokens[] = preg_replace('/(점|시|구|군)$/u', '', $w);
        $s = 0; $t = '';
        foreach ($tokens as $w) if (mb_strlen($w) >= 2 && !preg_match('/\d/', $w) && mb_strpos($nq, chat_norm($w)) !== false) {
            // 동네 이름이 지역(부산 등)보다 구체적이라 우선
            $ws = mb_strlen($w) + ($w === $b['region'] ? 0 : 1);
            if ($ws > $s) { $s = $ws; $t = $w; }
        }
        if ($s > $best) { $best = $s; $hit = []; $label = $t; }
        if ($s && $s === $best) $hit[] = $b;
    }
    if ($hit) {
        $open = array_values(array_filter($hit, fn($b) => $b['accept_contracts']));
        $lines = [$label . ($open ? '에서 이용할 수 있는 지점이에요.' : '에 있는 지점이에요. 지금은 온라인 계약 대신 문의로 안내해 드려요.')];
        usort($hit, fn($a, $b) => $b['accept_contracts'] <=> $a['accept_contracts']); // 바로 계약할 수 있는 지점 먼저
        foreach (array_slice($hit, 0, 4) as $b) $lines[] = '· ' . $b['name'] . ': 개인 ' . won(round($b['price_personal_year'] / 12)) . ', 법인 ' . won(round($b['price_corp_year'] / 12)) . ($open && !$b['accept_contracts'] ? ' (문의)' : '');
        if (count($hit) > 4) $lines[] = '· 그 외 ' . (count($hit) - 4) . '곳';
        $lines[] = '연간 결제 기준 월 요금이고 부가세가 포함돼 있어요.';
        $links = [['지점 찾기', '/branches.php']];
        if (count($open) === 1) $links[] = [$open[0]['name'] . ' 계약하기', '/contract/?branch=' . (int) $open[0]['id']];
        elseif (!$open) $links[] = ['입점 문의', count($hit) === 1 ? branch_inquiry_url($hit[0]) : '/inquiry.php?type=general'];
        return [$best + 2, chat_reply(implode("\n", $lines), $links)];
    }
    foreach (regions() as $r) if (mb_strpos($nq, $r) !== false)
        return [4, chat_reply($r . '에는 아직 지점이 없어요. 가까운 지역의 지점은 지점 찾기에서 볼 수 있어요.', [['지점 찾기', '/branches.php'], ['문의 남기기', '/inquiry.php?type=general']])];
    return null;
}

/** "카페도 되나요" 처럼 업종 이름이 들어간 질문 */
function chat_industry(string $nq): ?array
{
    $ask = chat_has($nq, ['되나', '되요', '돼요', '될까', '되는', '되죠', '가능', '업종', '할수', '하려', '하는데', '인데', '창업', '차리']);
    $best = null; $len = 0;
    foreach (rows('SELECT * FROM industries ORDER BY sort, id') as $i) {
        foreach (chat_words($i['name'] . ',' . $i['keywords']) as $w) {
            if (mb_strlen($w) > $len && mb_strpos($nq, $w) !== false && ($ask || mb_strlen($nq) <= mb_strlen($w) + 3)) { $best = $i; $len = mb_strlen($w); }
        }
    }
    if (!$best) return null;
    [$title, $msg] = industry_message($best);
    $links = $best['level'] === 'ok' ? [['바로 계약', '/contract/']] : [['업종 상담 남기기', '/inquiry.php?type=industry']];
    return [min($len, 4) + 2, chat_reply($title . "\n" . $msg, $links)];
}

/** 질문 하나에 대한 답. found=false 면 준비된 답이 없음 */
function chat_answer(string $q): array
{
    $nq = chat_norm($q);
    $ranked = [];
    foreach (rows('SELECT * FROM faqs ORDER BY sort, id') as $f) {
        $s = 0.0;
        $on = array_filter(chat_words($f['keywords']), fn($w) => mb_strpos($nq, $w) !== false);
        // '우편물'이 맞으면 그 안의 '우편'은 따로 세지 않음
        foreach ($on as $w) if (!array_filter($on, fn($o) => $o !== $w && mb_strpos($o, $w) !== false)) $s += mb_strlen($w);
        $sim = chat_similarity($nq, chat_norm($f['q']));
        if ($sim >= 0.7) $s += 10 * $sim;
        if ($s > 0) $ranked[] = [$s, $f];
    }
    usort($ranked, fn($a, $b) => $b[0] <=> $a[0]); // 점수가 같으면 정렬 순서 유지
    $top = $ranked[0][0] ?? 0;

    $best = null;
    foreach ([chat_branch($nq), chat_industry($nq)] as $c) if ($c && $c[0] >= $top && (!$best || $c[0] > $best[0])) $best = $c;
    if ($best) return $best[1];
    if ($top > 0) return chat_faq_reply($ranked[0][1], array_column(array_slice($ranked, 1, 2), 1));

    if (chat_has($nq, ['상담', '전화', '연락처', '고객센터', '문의', '카톡', '이메일'])) {
        $mail = setting('company_email');
        return chat_reply('담당자에게 직접 물어보실 수 있어요. 문의를 남겨 주시면 영업일 기준 1일 이내에 연락드려요.' . ($mail !== '' ? "\n이메일: " . $mail : ''), chat_contact_links());
    }
    if (preg_match('/^(안녕|하이|hi|hello|반가)/u', $nq)) return chat_welcome();
    if (chat_has($nq, ['감사', '고마', '고맙'])) return chat_reply('도움이 되었다니 다행이에요. 더 궁금한 점이 있으면 적어 주세요.');
    return chat_reply('이 질문은 아직 준비된 답이 없어요. 문의를 남겨 주시면 담당자가 확인하고 연락드려요.', chat_contact_links(), chat_chips(rows('SELECT id, q FROM faqs WHERE featured = 1 ORDER BY sort, id LIMIT 3')), false);
}

/** 답을 못 찾은 질문 모으기. 연락처·이메일로 보이는 부분은 지우고 저장 */
function chat_log_miss(string $q): void
{
    $q = (string) preg_replace(['/[^\s@]+@[^\s@]+/u', '/\d[\d\s.\-]{3,}\d/u'], ['[이메일]', '[번호]'], $q);
    $key = chat_norm($q);
    if (mb_strlen($key) < 2) return;
    // 장난 입력으로 끝없이 쌓이지 않게 1,000개까지만
    if (!val('SELECT 1 FROM chat_misses WHERE qkey = ?', [$key]) && (int) val('SELECT COUNT(*) FROM chat_misses') >= 1000) return;
    q('INSERT INTO chat_misses (q, qkey) VALUES (?, ?) ON DUPLICATE KEY UPDATE hits = hits + 1, last_at = NOW()', [$q, $key]);
}
