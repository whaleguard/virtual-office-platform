<?php
/**
 * 서버 자동 설치용 (deploy/goodps 가 실행). 값은 환경변수로 받습니다. 웹에서는 실행되지 않습니다.
 *   php install/cli.php <만들 config.php 경로>
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require __DIR__ . '/lib.php';
$out = $argv[1] ?? '';
$env = fn(string $k) => (string) getenv($k);
try {
    if ($out === '') throw new Exception('config.php 경로가 필요합니다.');
    if (is_file($out)) throw new Exception("이미 있습니다: $out");
    $in = ['brand' => '', 'site_url' => $env('SITE_URL'), 'db_host' => 'localhost', 'db_port' => '3306', 'db_name' => $env('DB_NAME'), 'db_user' => $env('DB_USER'), 'db_pass' => $env('DB_PASS')];
    $pdo = new PDO("mysql:host=localhost;dbname={$in['db_name']};charset=utf8mb4", $in['db_user'], $in['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    install_database($pdo, $env('ADMIN_EMAIL'), $env('ADMIN_PASS'));
    umask(0077);
    if (file_put_contents($out, install_config(dirname(__DIR__), $in)) === false) throw new Exception("쓸 수 없습니다: $out");
} catch (Throwable $e) {
    fwrite(STDERR, '설치 실패: ' . $e->getMessage() . "\n");
    exit(1);
}
