<?php
/**
 * 카카오 알림톡 발송 (솔라피 API v4).
 * 키가 비어 있으면 실제 발송 없이 로그만 남깁니다.
 * 템플릿 변수는 카카오에 검수 등록한 #{변수명} 과 일치해야 합니다.
 */
function alimtalk(string $template, string $phone, array $vars, ?int $userId = null, string $fallbackText = ''): bool
{
    $phone = preg_replace('/\D/', '', $phone);
    if ($phone === '') return false;
    $tplId = cfg("solapi.templates.$template", '');
    $key = cfg('solapi.api_key', '');
    $payload = ['template' => $template, 'vars' => $vars];

    if (!$key || !$tplId) {
        log_to('alimtalk.log', "SKIP(no key) $template -> $phone " . json_encode($vars, JSON_UNESCAPED_UNICODE));
        insert('notifications_log', ['user_id' => $userId, 'channel' => 'alimtalk', 'template' => $template, 'target' => $phone, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE), 'result' => 'skipped:no-key']);
        return false;
    }

    $variables = [];
    foreach ($vars as $k => $v) $variables['#{' . $k . '}'] = (string) $v;
    $body = ['message' => [
        'to' => $phone,
        'from' => cfg('solapi.from', ''),
        'text' => $fallbackText ?: null,
        'kakaoOptions' => ['pfId' => cfg('solapi.pf_id'), 'templateId' => $tplId, 'variables' => $variables, 'disableSms' => $fallbackText === ''],
    ]];
    $date = gmdate('Y-m-d\TH:i:s\Z');
    $salt = bin2hex(random_bytes(16));
    $sig = hash_hmac('sha256', $date . $salt, (string) cfg('solapi.api_secret'));
    $res = http_json('POST', 'https://api.solapi.com/messages/v4/send', $body, [
        'Authorization: HMAC-SHA256 apiKey=' . $key . ', date=' . $date . ', salt=' . $salt . ', signature=' . $sig,
    ]);
    $ok = $res['status'] >= 200 && $res['status'] < 300;
    insert('notifications_log', ['user_id' => $userId, 'channel' => 'alimtalk', 'template' => $template, 'target' => $phone, 'payload' => json_encode($payload, JSON_UNESCAPED_UNICODE), 'result' => substr($res['status'] . ' ' . $res['raw'], 0, 500)]);
    return $ok;
}

function http_json(string $method, string $url, ?array $body = null, array $headers = [], int $timeout = 15): array
{
    $ch = curl_init($url);
    $h = array_merge(['Content-Type: application/json', 'Accept: application/json'], $headers);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => $h,
        CURLOPT_TIMEOUT => $timeout,
    ]);
    if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    return ['status' => $status, 'raw' => (string) ($raw ?: $err), 'json' => json_decode((string) $raw, true)];
}

function http_get(string $url, int $timeout = 15): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $timeout, CURLOPT_FOLLOWLOCATION => true]);
    $raw = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return ['status' => $status, 'raw' => (string) $raw, 'json' => json_decode((string) $raw, true)];
}

function send_mail(string $to, string $subject, string $html): bool
{
    $from = cfg('mail.from', 'no-reply@example.com');
    $name = '=?UTF-8?B?' . base64_encode((string) cfg('mail.from_name', brand())) . '?=';
    $headers = "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: $name <$from>\r\n";
    $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, $headers);
    log_to('mail.log', ($ok ? 'SENT ' : 'FAIL ') . "$to $subject");
    return $ok;
}
