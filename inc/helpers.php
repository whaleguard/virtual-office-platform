<?php
function e($s): string
{
    return htmlspecialchars((string) ($s ?? ''), ENT_QUOTES, 'UTF-8');
}

function won($n): string
{
    return number_format((int) $n) . '원';
}

function redirect(string $to): void
{
    header('Location: ' . $to);
    exit;
}

function url(string $path = ''): string
{
    return rtrim((string) cfg('app.url'), '/') . '/' . ltrim($path, '/');
}

function brand(): string
{
    return (string) cfg('app.name', '굿파트너스페이스');
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $k, $default = '')
{
    $v = $_POST[$k] ?? $_GET[$k] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!hash_equals(csrf_token(), (string) $t)) {
        http_response_code(419);
        exit('요청이 만료되었습니다. 새로고침 후 다시 시도해 주세요.');
    }
}

function flash(string $msg = null, string $type = 'ok')
{
    if ($msg === null) {
        $f = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $f;
    }
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

function rand_code(int $len = 8): string
{
    $chars = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < $len; $i++) $s .= $chars[random_int(0, strlen($chars) - 1)];
    return $s;
}

function phone_fmt(string $p): string
{
    $d = preg_replace('/\D/', '', $p);
    if (strlen($d) === 11) return substr($d, 0, 3) . '-' . substr($d, 3, 4) . '-' . substr($d, 7);
    if (strlen($d) === 10) return substr($d, 0, 3) . '-' . substr($d, 3, 3) . '-' . substr($d, 6);
    return $p;
}

function date_kr($d, string $fmt = 'Y.m.d'): string
{
    if (!$d) return '-';
    return date($fmt, strtotime((string) $d));
}

function regions(): array
{
    return ['서울', '경기', '부산', '대전', '인천', '대구', '충북', '세종', '전북', '경남', '충남', '광주', '경북', '강원', '울산', '제주'];
}

function status_label(string $s): array
{
    $map = [
        'pending' => ['결제대기', 'gray'], 'paid' => ['서명대기', 'amber'], 'active' => ['계약중', 'green'],
        'ended' => ['종료', 'gray'], 'cancelled' => ['취소', 'red'], 'refunded' => ['환불', 'red'],
        'ready' => ['대기', 'gray'], 'waiting_deposit' => ['입금대기', 'amber'], 'done' => ['완료', 'green'],
        'failed' => ['실패', 'red'], 'requested' => ['요청', 'amber'], 'confirmed' => ['확정', 'green'],
        'scheduled' => ['정산예정', 'amber'], 'carried' => ['이월', 'gray'], 'approved' => ['승인', 'green'],
        'rejected' => ['반려', 'red'], 'in_progress' => ['진행중', 'amber'], 'new' => ['신규', 'amber'],
        'reviewing' => ['검토중', 'amber'], 'draft' => ['집계중', 'gray'], 'transferred' => ['지급완료', 'green'],
    ];
    return $map[$s] ?? [$s, 'gray'];
}

function badge(string $s): string
{
    [$l, $c] = status_label($s);
    return '<span class="badge badge-' . $c . '">' . e($l) . '</span>';
}

function encrypt_str(string $plain): string
{
    $key = hash('sha256', (string) cfg('app.secret'), true);
    $iv = random_bytes(12);
    $tag = '';
    $c = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
    return base64_encode($iv . $tag . $c);
}

function decrypt_str(string $enc): string
{
    $raw = base64_decode($enc);
    $key = hash('sha256', (string) cfg('app.secret'), true);
    $iv = substr($raw, 0, 12);
    $tag = substr($raw, 12, 16);
    return (string) openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
}

/**
 * 업로드 처리: 이미지/PDF만, public_uploads/uploads/<dir>/ 에 저장 후 경로 반환
 * 누구나 봐도 되는 폴더는 .htaccess 에 적힌 것뿐이고, 나머지 폴더는 file.php 가 권한을 확인한 뒤 보여 줌
 */
function save_upload(array $file, string $dir, array $allow = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > 10 * 1024 * 1024) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allow, true)) return null;
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!preg_match('#^(image/(jpeg|png|webp|gif)|application/pdf)$#', (string) $mime)) return null;
    $sub = 'uploads/' . $dir . '/' . date('Ym');
    $abs = ROOT . '/public_uploads/' . $sub;
    if (!is_dir($abs)) mkdir($abs, 0775, true);
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $abs . '/' . $name)) return null;
    return '/public_uploads/' . $sub . '/' . $name;
}

/** 공개 폴더가 아닌 업로드 파일을 볼 수 있는 사람인지 */
function can_view_upload(array $u, string $path): bool
{
    if (in_array($u['role'], ['admin', 'staff'], true)) return true;
    if (val('SELECT 1 FROM mails WHERE user_id = ? AND (photo = ? OR scan_file = ?)', [$u['id'], $path, $path])) return true;
    if ($u['role'] === 'landlord' && $u['landlord_id']) {
        return (bool) (val('SELECT 1 FROM mail_scans WHERE landlord_id = ? AND photo = ?', [$u['landlord_id'], $path])
            ?: val('SELECT 1 FROM branches WHERE landlord_id = ? AND ownership_file = ?', [$u['landlord_id'], $path])
            ?: val('SELECT 1 FROM mails m JOIN branches b ON b.id = m.branch_id WHERE b.landlord_id = ? AND (m.photo = ? OR m.scan_file = ?)', [$u['landlord_id'], $path, $path]));
    }
    if ($u['role'] === 'partner' && $u['partner_id']) {
        return (bool) (val('SELECT 1 FROM partner_applications WHERE partner_id = ? AND (biz_file = ? OR lease_file = ?)', [$u['partner_id'], $path, $path])
            ?: val('SELECT 1 FROM mails m JOIN branches b ON b.id = m.branch_id WHERE b.partner_id = ? AND (m.photo = ? OR m.scan_file = ?)', [$u['partner_id'], $path, $path]));
    }
    return false;
}

function paginate(int $total, int $per, int $page, string $base): string
{
    $pages = max(1, (int) ceil($total / $per));
    if ($pages <= 1) return '';
    $sep = strpos($base, '?') === false ? '?' : '&';
    $h = '<nav class="pager" aria-label="페이지">';
    for ($i = max(1, $page - 4); $i <= min($pages, $page + 4); $i++) {
        $h .= $i === $page ? '<span class="on">' . $i . '</span>' : '<a href="' . e($base . $sep . 'page=' . $i) . '">' . $i . '</a>';
    }
    return $h . '</nav>';
}

function md_lite(string $text): string
{
    $out = [];
    $inList = false;
    foreach (preg_split('/\r?\n/', e($text)) as $line) {
        if (preg_match('/^## (.+)/', $line, $m)) { if ($inList) { $out[] = '</ul>'; $inList = false; } $out[] = '<h2>' . $m[1] . '</h2>'; continue; }
        if (preg_match('/^### (.+)/', $line, $m)) { if ($inList) { $out[] = '</ul>'; $inList = false; } $out[] = '<h3>' . $m[1] . '</h3>'; continue; }
        if (preg_match('/^- (.+)/', $line, $m)) { if (!$inList) { $out[] = '<ul>'; $inList = true; } $out[] = '<li>' . $m[1] . '</li>'; continue; }
        if ($inList) { $out[] = '</ul>'; $inList = false; }
        if (trim($line) !== '') $out[] = '<p>' . preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', $line) . '</p>';
    }
    if ($inList) $out[] = '</ul>';
    return implode("\n", $out);
}

function log_to(string $file, string $msg): void
{
    $dir = STORAGE . '/logs';
    if (!is_dir($dir)) @mkdir($dir, 0775, true);
    @file_put_contents($dir . '/' . $file, '[' . date('Y-m-d H:i:s') . '] ' . $msg . "\n", FILE_APPEND);
}

/** 서비스 키: 관리자 화면에서 넣은 값(암호화 저장)이 먼저, 없으면 config.php */
function api_key(string $path): string
{
    $v = setting('key_' . str_replace('.', '_', $path));
    if ($v !== '' && ($d = decrypt_str($v)) !== '') return $d;
    return (string) cfg($path, '');
}

/** 켜져 있는 간편 로그인 */
function social_providers(): array
{
    $on = [];
    if (api_key('kakao.rest_key') !== '') $on['kakao'] = '카카오';
    if (api_key('naver.client_id') !== '' && api_key('naver.client_secret') !== '') $on['naver'] = '네이버';
    if (api_key('google.client_id') !== '' && api_key('google.client_secret') !== '') $on['google'] = '구글';
    return $on;
}

function social_buttons(string $next, string $suffix): string
{
    $h = '';
    foreach (social_providers() as $k => $l) $h .= '<a class="btn btn-' . $k . '" href="/oauth/' . $k . '.php?next=' . e(urlencode($next)) . '">' . $l . $suffix . '</a>';
    return $h;
}
