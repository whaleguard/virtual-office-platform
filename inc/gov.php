<?php
/**
 * 공공데이터 수집 — cron/daily.php 에서 하루 1~2회 호출
 * 1) 조달청 나라장터 입찰공고정보서비스 (공공데이터포털 서비스키)
 * 2) 기업마당 지원사업정보 API (bizinfo 인증키)
 */
function fetch_g2b_bids(int $days = 3): int
{
    $key = cfg('public_data.g2b_service_key');
    if (!$key) return 0;
    $n = 0;
    $ops = ['getBidPblancListInfoServc' => '용역', 'getBidPblancListInfoThng' => '물품', 'getBidPblancListInfoCnstwk' => '공사'];
    foreach ($ops as $op => $cat) {
        for ($page = 1; $page <= 5; $page++) {
            $url = 'https://apis.data.go.kr/1230000/ad/BidPublicInfoService/' . $op . '?' . http_build_query([
                'serviceKey' => $key, 'pageNo' => $page, 'numOfRows' => 100, 'type' => 'json', 'inqryDiv' => 1,
                'inqryBgnDt' => date('YmdHi', strtotime("-$days days")), 'inqryEndDt' => date('YmdHi'),
            ]);
            $res = http_get($url, 30);
            $items = $res['json']['response']['body']['items'] ?? [];
            if (!$items) break;
            foreach ($items as $it) {
                $id = ($it['bidNtceNo'] ?? '') . '-' . ($it['bidNtceOrd'] ?? '');
                if ($id === '-') continue;
                q('INSERT INTO gov_items (kind, ext_id, title, org, region, category, amount, start_date, end_date, url) VALUES ("bid",?,?,?,?,?,?,?,?,?)
                   ON DUPLICATE KEY UPDATE title = VALUES(title), end_date = VALUES(end_date), fetched_at = NOW()', [
                    $id, mb_substr($it['bidNtceNm'] ?? '', 0, 300), mb_substr($it['ntceInsttNm'] ?? '', 0, 150),
                    mb_substr($it['prtcptPsblRgnNm'] ?? ($it['rgnLmtYn'] ?? ''), 0, 50), $cat . (!empty($it['indstrytyNm']) ? ' · ' . $it['indstrytyNm'] : ''),
                    is_numeric($it['presmptPrce'] ?? null) ? (int) $it['presmptPrce'] : (is_numeric($it['asignBdgtAmt'] ?? null) ? (int) $it['asignBdgtAmt'] : null),
                    !empty($it['bidBeginDt']) ? substr($it['bidBeginDt'], 0, 10) : null, !empty($it['bidClseDt']) ? substr($it['bidClseDt'], 0, 10) : null,
                    $it['bidNtceDtlUrl'] ?? ($it['bidNtceUrl'] ?? ''),
                ]);
                $n++;
            }
            if (count($items) < 100) break;
        }
    }
    return $n;
}

function fetch_bizinfo(): int
{
    $key = cfg('public_data.bizinfo_key');
    if (!$key) return 0;
    $res = http_get('https://www.bizinfo.go.kr/uss/rss/bizinfoApi.do?' . http_build_query(['crtfcKey' => $key, 'dataType' => 'json', 'searchCnt' => 300]), 30);
    $items = $res['json']['jsonArray'] ?? [];
    $n = 0;
    foreach ($items as $it) {
        $period = (string) ($it['reqstBeginEndDe'] ?? '');
        $end = preg_match('/~\s*(\d{4}-?\d{2}-?\d{2})/', $period, $m) ? date('Y-m-d', strtotime(str_replace('-', '', $m[1]))) : null;
        $start = preg_match('/^(\d{4}-?\d{2}-?\d{2})/', $period, $m2) ? date('Y-m-d', strtotime(str_replace('-', '', $m2[1]))) : null;
        $link = $it['pblancUrl'] ?? '';
        if ($link && strpos($link, 'http') !== 0) $link = 'https://www.bizinfo.go.kr' . $link;
        q('INSERT INTO gov_items (kind, ext_id, title, org, region, category, start_date, end_date, url) VALUES ("subsidy",?,?,?,?,?,?,?,?)
           ON DUPLICATE KEY UPDATE title = VALUES(title), end_date = VALUES(end_date), fetched_at = NOW()', [
            (string) ($it['pblancId'] ?? md5($it['pblancNm'] ?? '')), mb_substr($it['pblancNm'] ?? '', 0, 300), mb_substr($it['jrsdInsttNm'] ?? '', 0, 150),
            mb_substr((string) ($it['hashtags'] ?? ''), 0, 50), mb_substr($it['pldirSportRealmLclasCodeNm'] ?? '', 0, 100), $start, $end, $link,
        ]);
        $n++;
    }
    return $n;
}

/** 사용자 조건으로 목록 조회 (맞춤 추천 / 직접 검색 공용) */
function gov_search(string $kind, array $f, int $limit = 50): array
{
    $where = ['kind = ?', '(end_date IS NULL OR end_date >= CURDATE())']; $p = [$kind];
    if (!empty($f['q'])) { $where[] = '(title LIKE ? OR org LIKE ?)'; $p[] = '%' . $f['q'] . '%'; $p[] = '%' . $f['q'] . '%'; }
    if (!empty($f['keywords'])) {
        $or = [];
        foreach ($f['keywords'] as $k) { $or[] = '(title LIKE ? OR category LIKE ?)'; $p[] = '%' . $k . '%'; $p[] = '%' . $k . '%'; }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    if (!empty($f['regions'])) {
        $or = ['region = ""', 'region LIKE "%전국%"'];
        foreach ($f['regions'] as $r) { $or[] = 'region LIKE ?'; $p[] = '%' . $r . '%'; }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    if (!empty($f['max_amount'])) { $where[] = '(amount IS NULL OR amount <= ?)'; $p[] = (int) $f['max_amount']; }
    return rows('SELECT * FROM gov_items WHERE ' . implode(' AND ', $where) . ' ORDER BY (end_date IS NULL), end_date ASC LIMIT ' . (int) $limit, $p);
}
