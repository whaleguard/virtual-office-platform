<?php
/**
 * 우편물 봉투 사진 → AI 판독 (Claude API, 공식 PHP SDK).
 * - 받는 사람(상호·대표자·호수), 발신처, 종류(일반/등기/택배)를 읽고
 *   계약중인 고객 목록에서 가장 맞는 계약을 고릅니다.
 * - 결과는 "추천"일 뿐이고, 관리자가 확인 버튼을 눌러야 등록·알림이 나갑니다.
 * - vendor/ (composer install) 또는 API 키가 없으면 판독을 건너뛰고 수동 선택으로 둡니다.
 */

function ai_mail_ready(): bool
{
    return is_file(ROOT . '/vendor/autoload.php') && ai_mail_key() !== '';
}

function ai_mail_key(): string
{
    return (string) (cfg('anthropic.api_key', '') ?: getenv('ANTHROPIC_API_KEY') ?: '');
}

function ai_mail_table(): void
{
    db()->exec("CREATE TABLE IF NOT EXISTS mail_scans (
      id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
      photo VARCHAR(255) NOT NULL,
      status ENUM('pending','registered','skipped','archived') NOT NULL DEFAULT 'pending',
      contract_id INT UNSIGNED NULL,
      sender VARCHAR(120) NOT NULL DEFAULT '',
      mail_type ENUM('normal','registered','parcel') NOT NULL DEFAULT 'normal',
      ai_recipient VARCHAR(160) NOT NULL DEFAULT '',
      ai_confidence ENUM('high','medium','low','none') NOT NULL DEFAULT 'none',
      ai_note VARCHAR(255) NOT NULL DEFAULT '',
      mail_id INT UNSIGNED NULL,
      archive_state VARCHAR(20) NOT NULL DEFAULT '',
      handled_at DATETIME NULL,
      landlord_id INT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 이전 버전 테이블 보강
    if (!val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_scans' AND COLUMN_NAME = 'archive_state'")) {
        db()->exec("ALTER TABLE mail_scans MODIFY status ENUM('pending','registered','skipped','archived') NOT NULL DEFAULT 'pending', ADD archive_state VARCHAR(20) NOT NULL DEFAULT '' AFTER mail_id, ADD handled_at DATETIME NULL AFTER archive_state");
    }
    if (!val("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mail_scans' AND COLUMN_NAME = 'landlord_id'")) {
        db()->exec("ALTER TABLE mail_scans ADD landlord_id INT UNSIGNED NULL AFTER handled_at"); // 건물주가 올린 사진
    }
}

/** 사진을 긴 변 1600px JPEG로 줄여 base64로 돌려줍니다 (GD 없으면 원본). */
function ai_mail_image(string $abs): array
{
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($abs);
    if (function_exists('imagecreatefromstring')) {
        $im = @imagecreatefromstring((string) file_get_contents($abs));
        if ($im) {
            $w = imagesx($im); $h = imagesy($im); $s = min(1, 1600 / max($w, $h));
            if ($s < 1) { $im2 = imagescale($im, (int) round($w * $s), (int) round($h * $s)); imagedestroy($im); $im = $im2; }
            ob_start(); imagejpeg($im, null, 85); $bin = ob_get_clean(); imagedestroy($im);
            return ['image/jpeg', base64_encode($bin)];
        }
    }
    return [$mime, base64_encode((string) file_get_contents($abs))];
}

/**
 * @param array $contracts rows: id, bname, room_no, company_name, ceo_name
 * @return array{contract_id:int, recipient:string, sender:string, mail_type:string, confidence:string, note:string}|null
 */
function ai_read_envelope(string $photoPath, array $contracts): ?array
{
    if (!ai_mail_ready()) return null;
    require_once ROOT . '/vendor/autoload.php';

    $list = [];
    foreach ($contracts as $c) $list[] = $c['id'] . ' | ' . $c['bname'] . ' ' . $c['room_no'] . ' | 상호: ' . ($c['company_name'] ?: '-') . ' | 대표: ' . $c['ceo_name'];
    [$mime, $data] = ai_mail_image(ROOT . $photoPath);

    $prompt = "This is a photo of a mail item (envelope, registered mail or parcel) that arrived at our virtual office in Busan, Korea. "
        . "Many client companies share this address and are told apart by room number (호수), company name (상호) or CEO name (대표자).\n\n"
        . "Read the recipient block (받는 사람) and the sender block (보내는 사람). Then pick the one contract below that this mail is addressed to.\n"
        . "- Match on room number first, then company name, then person name. Small spelling differences, (주)/주식회사 and spacing do not matter.\n"
        . "- If no contract clearly matches, or two contracts fit equally well, set contract_id to 0. A wrong match sends someone else's mail notice to a customer, so prefer 0 over a guess.\n"
        . "- mail_type: registered for 등기 (registered-mail barcode or 등기 stamp), parcel for boxes and courier labels (택배), otherwise normal.\n"
        . "- sender: the sending organization or person as printed, in Korean, short (e.g. 부산진세무서, 국민건강보험공단). Empty string if unreadable.\n"
        . "- recipient: the recipient text exactly as you read it.\n"
        . "- note: one short Korean sentence on why you chose this contract, or what was unclear.\n\n"
        . "Contracts (id | branch room | company | CEO):\n" . implode("\n", $list);

    $schema = [
        'type' => 'object',
        'properties' => [
            'contract_id' => ['type' => 'integer'],
            'recipient' => ['type' => 'string'],
            'sender' => ['type' => 'string'],
            'mail_type' => ['type' => 'string', 'enum' => ['normal', 'registered', 'parcel']],
            'confidence' => ['type' => 'string', 'enum' => ['high', 'medium', 'low']],
            'note' => ['type' => 'string'],
        ],
        'required' => ['contract_id', 'recipient', 'sender', 'mail_type', 'confidence', 'note'],
        'additionalProperties' => false,
    ];

    try {
        $client = new \Anthropic\Client(apiKey: ai_mail_key());
        $msg = $client->beta->messages->create(
            model: (string) cfg('anthropic.model', 'claude-opus-5-5'),
            maxTokens: 16000,
            messages: [[
                'role' => 'user',
                'content' => [
                    ['type' => 'image', 'source' => ['type' => 'base64', 'mediaType' => $mime, 'data' => $data]],
                    ['type' => 'text', 'text' => $prompt],
                ],
            ]],
            outputConfig: ['format' => ['type' => 'json_schema', 'schema' => $schema]],
            fallbacks: 'default',
            betas: ['server-side-fallback-2026-07-01'],
        );
        if ($msg->stopReason === 'refusal') {
            log_to('ai_mail.log', 'REFUSAL ' . $photoPath);
            return null;
        }
        foreach ($msg->content as $block) {
            if ($block->type !== 'text') continue;
            $r = json_decode($block->text, true);
            if (!is_array($r)) break;
            $ids = array_map('intval', array_column($contracts, 'id'));
            $cid = in_array((int) $r['contract_id'], $ids, true) ? (int) $r['contract_id'] : 0;
            return [
                'contract_id' => $cid,
                'recipient' => mb_substr((string) $r['recipient'], 0, 160),
                'sender' => mb_substr((string) $r['sender'], 0, 120),
                'mail_type' => in_array($r['mail_type'], ['normal', 'registered', 'parcel'], true) ? $r['mail_type'] : 'normal',
                'confidence' => $cid ? (in_array($r['confidence'], ['high', 'medium', 'low'], true) ? $r['confidence'] : 'low') : 'none',
                'note' => mb_substr((string) $r['note'], 0, 255),
            ];
        }
    } catch (\Anthropic\Core\Exceptions\APIStatusException $e) {
        log_to('ai_mail.log', 'API ' . $e->getType() . ' ' . $photoPath);
    } catch (\Throwable $e) {
        log_to('ai_mail.log', 'ERR ' . get_class($e) . ' ' . $e->getMessage());
    }
    return null;
}

/** 등록 + 알림톡(실패 시 문자 대체 발송). 반환: mails.id */
function mail_register_and_notify(array $c, string $photo, string $sender, string $type, string $memo, bool $notify): int
{
    $mid = insert('mails', ['contract_id' => $c['id'], 'user_id' => $c['user_id'], 'branch_id' => $c['branch_id'], 'sender' => $sender, 'mail_type' => $type, 'photo' => $photo ?: null, 'memo' => $memo]);
    $phone = $c['uphone'] ?: $c['ceo_phone'];
    if ($phone && $notify) {
        $kind = ['normal' => '일반', 'registered' => '등기', 'parcel' => '택배'][$type] ?? '일반';
        $name = $c['company_name'] ?: $c['ceo_name'];
        $sms = '[' . brand() . '] ' . $name . '님, ' . $kind . ' 우편물이 도착했어요. 발신: ' . ($sender ?: '미상') . ' / 확인: ' . url('mypage/mails.php');
        alimtalk('mail_arrived', $phone, ['고객명' => $c['uname'] ?: $c['ceo_name'], '상호' => $name, '발신인' => $sender ?: '미상', '종류' => $kind, '링크' => url('mypage/mails.php')], (int) $c['user_id'], $sms);
        update('mails', ['notified_at' => date('Y-m-d H:i:s')], 'id = ?', [$mid]);
    }
    return $mid;
}

/* ===== 1단계: 글자 인식(OCR, 구글 Cloud Vision) + 호수·상호 규칙 매칭 ===== */

function ocr_ready(): bool
{
    return setting('mail_ocr', 'google') === 'google' && trim(setting('google_vision_key')) !== '';
}

/** 봉투 사진의 글자 전체를 읽어 문자열로 돌려줍니다. 실패하면 null. */
function ocr_read_text(string $photoPath): ?string
{
    if (!ocr_ready()) return null;
    [, $data] = ai_mail_image(ROOT . $photoPath);
    $base = rtrim((string) (getenv('VISION_BASE_URL') ?: 'https://vision.googleapis.com'), '/');
    $res = http_json('POST', $base . '/v1/images:annotate?key=' . rawurlencode(trim(setting('google_vision_key'))), ['requests' => [[
        'image' => ['content' => $data],
        'features' => [['type' => 'DOCUMENT_TEXT_DETECTION']],
        'imageContext' => ['languageHints' => ['ko']],
    ]]], [], 30);
    $text = $res['json']['responses'][0]['fullTextAnnotation']['text'] ?? null;
    if ($res['status'] !== 200 || !is_string($text)) {
        log_to('ai_mail.log', 'OCR ' . $res['status'] . ' ' . substr($res['raw'], 0, 200));
        return null;
    }
    return $text;
}

function ocr_norm(string $s): string
{
    $s = str_replace(['주식회사', '(주)', '㈜', '(유)', '유한회사', '귀하', '귀중', '님', '대표'], '', $s);
    return mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $s));
}

/**
 * OCR 글자에서 받는 고객을 규칙으로 찾습니다.
 * 점수: 호수 +3, 상호 +2, 대표자명 +1. 1등이 2등보다 높고 2점 이상일 때만 매칭.
 */
function ocr_match(string $text, array $contracts): array
{
    $flat = ocr_norm($text);
    $digits = preg_replace('/\D+/', ' ', $text);
    $best = null; $bestScore = 0; $second = 0; $why = [];
    foreach ($contracts as $c) {
        $score = 0; $w = [];
        $room = ocr_norm($c['room_no']);
        $roomNum = ltrim(preg_replace('/\D+/', '', $c['room_no']), '0');
        if ($room !== '' && str_contains($flat, $room)) { $score += 3; $w[] = '호수'; }
        elseif ($roomNum !== '' && preg_match('/(^|\s)0*' . preg_quote($roomNum, '/') . '(\s|$)/', $digits) && mb_strlen($roomNum) >= 3) { $score += 2; $w[] = '호수 번호'; }
        $co = ocr_norm((string) $c['company_name']);
        if (mb_strlen($co) >= 2 && str_contains($flat, $co)) { $score += 2; $w[] = '상호'; }
        $ceo = ocr_norm((string) $c['ceo_name']);
        if (mb_strlen($ceo) >= 2 && str_contains($flat, $ceo)) { $score += 1; $w[] = '대표자명'; }
        if ($score > $bestScore) { $second = $bestScore; $bestScore = $score; $best = $c; $why = $w; }
        elseif ($score > $second) { $second = $score; }
    }
    $ok = $best && $bestScore >= 2 && $bestScore > $second;
    return [
        'contract_id' => $ok ? (int) $best['id'] : 0,
        'confidence' => !$ok ? 'none' : ($bestScore >= 4 ? 'high' : 'medium'),
        'note' => $ok ? '글자 인식으로 찾음: ' . implode('·', $why) . ' 일치' : '',
    ];
}

/** OCR 글자에서 발신처·종류·받는 사람 줄을 대략 뽑습니다. */
function ocr_fields(string $text): array
{
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $text)), 'strlen'));
    $sender = ''; $rcpt = '';
    foreach ($lines as $i => $l) {
        if ($sender === '' && preg_match('/보내는\s*(사람|분|곳)|발신/u', $l)) {
            $rest = trim(preg_replace('/.*(보내는\s*(사람|분|곳)|발신(인|처)?)\s*[:：]?/u', '', $l));
            $sender = $rest !== '' ? $rest : ($lines[$i + 1] ?? '');
        }
        if ($rcpt === '' && preg_match('/받는\s*(사람|분|곳)|수신/u', $l)) {
            $rest = trim(preg_replace('/.*(받는\s*(사람|분|곳)|수신(인|처)?)\s*[:：]?/u', '', $l));
            $rcpt = trim($rest . ' ' . implode(' ', array_slice($lines, $i + 1, 2)));
        }
    }
    $type = preg_match('/등\s*기/u', $text) ? 'registered' : (preg_match('/택배|운송장|송장/u', $text) ? 'parcel' : 'normal');
    return ['sender' => mb_substr($sender, 0, 120), 'recipient' => mb_substr($rcpt, 0, 160), 'mail_type' => $type];
}

/**
 * 판독 순서: ① 글자 인식(OCR)+규칙 → ② 못 찾으면 AI(설정에서 켠 경우) → ③ 그래도 못 찾으면 미분류.
 * 반환 형식은 ai_read_envelope 와 같고 'engine' (ocr|ai|none) 이 추가됩니다.
 */
function mail_scan_read(string $photoPath, array $contracts): array
{
    $fields = ['sender' => '', 'recipient' => '', 'mail_type' => 'normal'];
    $text = ocr_read_text($photoPath);
    if ($text !== null) {
        $fields = ocr_fields($text);
        $m = ocr_match($text, $contracts);
        if ($m['contract_id']) return $fields + $m + ['engine' => 'ocr'];
    }
    if (setting('mail_ai_fallback', '1') === '1' && ai_mail_ready()) {
        $r = ai_read_envelope($photoPath, $contracts);
        if ($r && $r['contract_id']) { $r['note'] = 'AI로 찾음: ' . $r['note']; return $r + ['engine' => 'ai']; }
        if ($r) { $fields = ['sender' => $r['sender'] ?: $fields['sender'], 'recipient' => $r['recipient'] ?: $fields['recipient'], 'mail_type' => $r['mail_type']]; }
    }
    $why = $text === null && !ocr_ready() ? '글자 인식(OCR)이 꺼져 있어요.' : '글자 인식으로 받는 고객을 못 찾았어요.';
    if (setting('mail_ai_fallback', '1') === '1' && ai_mail_ready()) $why = '글자 인식과 AI 모두 받는 고객을 못 찾았어요.';
    return $fields + ['contract_id' => 0, 'confidence' => 'none', 'note' => '미분류: ' . $why . ' 직접 골라 주세요.', 'engine' => 'none'];
}

function mail_scan_ready(): bool
{
    return ocr_ready() || (setting('mail_ai_fallback', '1') === '1' && ai_mail_ready());
}
