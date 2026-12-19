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
      status ENUM('pending','registered','skipped') NOT NULL DEFAULT 'pending',
      contract_id INT UNSIGNED NULL,
      sender VARCHAR(120) NOT NULL DEFAULT '',
      mail_type ENUM('normal','registered','parcel') NOT NULL DEFAULT 'normal',
      ai_recipient VARCHAR(160) NOT NULL DEFAULT '',
      ai_confidence ENUM('high','medium','low','none') NOT NULL DEFAULT 'none',
      ai_note VARCHAR(255) NOT NULL DEFAULT '',
      mail_id INT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      KEY idx_status (status)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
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
