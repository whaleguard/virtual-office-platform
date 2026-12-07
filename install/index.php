<?php
/**
 * 웹 설치 마법사 — 최초 1회. 설치 후 install/ 폴더 접근은 자동 차단됩니다(install/.lock).
 */
declare(strict_types=1);
$root = dirname(__DIR__);
if (is_file(__DIR__ . '/.lock')) { http_response_code(403); exit('이미 설치되었습니다. 재설치하려면 install/.lock 파일을 삭제하세요.'); }
session_start();
$err = ''; $done = false;
function h($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
$req = ['PHP 8.0+' => version_compare(PHP_VERSION, '8.0.0', '>='), 'pdo_mysql' => extension_loaded('pdo_mysql'), 'curl' => extension_loaded('curl'), 'mbstring' => extension_loaded('mbstring'), 'openssl' => extension_loaded('openssl'), 'fileinfo' => extension_loaded('fileinfo'), '쓰기 권한 (루트)' => is_writable($root)];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $in = fn($k) => trim((string) ($_POST[$k] ?? ''));
    try {
        if (!filter_var($in('admin_email'), FILTER_VALIDATE_EMAIL) || strlen($in('admin_pass')) < 10) throw new Exception('관리자 이메일과 10자 이상 비밀번호를 입력하세요.');
        $pdo = new PDO(sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $in('db_host'), (int) ($in('db_port') ?: 3306), $in('db_name')), $in('db_user'), $_POST['db_pass'] ?? '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        foreach (['schema.sql', 'seed.sql'] as $f) {
            $sql = file_get_contents(__DIR__ . '/' . $f);
            foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', $sql))) as $stmt) {
                if ($stmt === '' || strpos($stmt, '--') === 0 && strpos($stmt, "\n") === false) continue;
                $pdo->exec($stmt);
            }
        }
        $code = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 6);
        $st = $pdo->prepare('INSERT INTO users (email, password_hash, name, role, ref_code) VALUES (?,?,?,?,?)');
        $st->execute([strtolower($in('admin_email')), password_hash($in('admin_pass'), PASSWORD_DEFAULT), '관리자', 'admin', $code]);
        $cfg = file_get_contents($root . '/config.sample.php');
        $rep = [
            "'name'     => 'HQ ADDRESS'" => "'name'     => " . var_export($in('brand') ?: 'HQ ADDRESS', true),
            "'url'      => 'https://example.com'" => "'url'      => " . var_export(rtrim($in('site_url'), '/'), true),
            "'secret'   => 'CHANGE_ME_RANDOM_64_CHARS'" => "'secret'   => " . var_export(bin2hex(random_bytes(32)), true),
            "'host'    => 'localhost'" => "'host'    => " . var_export($in('db_host'), true),
            "'port'    => 3306" => "'port'    => " . (int) ($in('db_port') ?: 3306),
            "'name'    => 'vop'" => "'name'    => " . var_export($in('db_name'), true),
            "'user'    => 'vop'" => "'user'    => " . var_export($in('db_user'), true),
            "'pass'    => ''" => "'pass'    => " . var_export($_POST['db_pass'] ?? '', true),
        ];
        $cfg = str_replace(array_keys($rep), array_values($rep), $cfg);
        if (file_put_contents($root . '/config.php', $cfg) === false) throw new Exception('config.php 를 쓸 수 없습니다. 루트 폴더 쓰기 권한을 확인하세요.');
        @mkdir($root . '/storage/logs', 0775, true); @mkdir($root . '/public_uploads/uploads', 0775, true);
        file_put_contents(__DIR__ . '/.lock', date('c'));
        $done = true;
    } catch (Throwable $e) { $err = $e->getMessage(); }
}
$guessUrl = ((($_SERVER['HTTPS'] ?? '') === 'on') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
?><!doctype html><html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>설치</title><link rel="stylesheet" href="/assets/css/app.css"></head>
<body><div class="auth" style="max-width:560px"><h1>비상주사무실 플랫폼 설치</h1>
<?php if ($done): ?>
  <p>설치가 끝났습니다. <b>config.php</b>에서 토스페이먼츠·알림톡·카카오·네이버·공공데이터 키를 입력하세요.</p>
  <a class="btn btn-gold btn-block" href="/admin/login.php">관리자 로그인</a>
<?php else: ?>
  <table class="tbl" style="min-width:0;margin-bottom:16px"><tbody><?php foreach ($req as $k => $ok): ?><tr><td><?= h($k) ?></td><td><?= $ok ? '✔' : '<b class="err">✘</b>' ?></td></tr><?php endforeach; ?></tbody></table>
  <?php if ($err): ?><p class="err"><?= h($err) ?></p><?php endif; ?>
  <form method="post">
    <div class="row2"><div class="field"><label>브랜드명</label><input class="inp" name="brand" value="<?= h($_POST['brand'] ?? 'HQ ADDRESS') ?>"></div><div class="field"><label>사이트 URL</label><input class="inp" name="site_url" value="<?= h($_POST['site_url'] ?? $guessUrl) ?>"></div></div>
    <div class="row2"><div class="field"><label>DB 호스트</label><input class="inp" name="db_host" value="<?= h($_POST['db_host'] ?? 'localhost') ?>"></div><div class="field"><label>DB 포트</label><input class="inp" name="db_port" value="<?= h($_POST['db_port'] ?? '3306') ?>"></div></div>
    <div class="row2"><div class="field"><label>DB 이름</label><input class="inp" name="db_name" value="<?= h($_POST['db_name'] ?? '') ?>" required></div><div class="field"><label>DB 사용자</label><input class="inp" name="db_user" value="<?= h($_POST['db_user'] ?? '') ?>" required></div></div>
    <div class="field"><label>DB 비밀번호</label><input class="inp" type="password" name="db_pass"></div>
    <div class="row2"><div class="field"><label>관리자 이메일</label><input class="inp" type="email" name="admin_email" value="<?= h($_POST['admin_email'] ?? '') ?>" required></div><div class="field"><label>관리자 비밀번호 (10자+)</label><input class="inp" type="password" name="admin_pass" minlength="10" required></div></div>
    <button class="btn btn-navy btn-block">설치하기</button>
  </form>
<?php endif; ?>
</div></body></html>
