<?php
/** 설치 공통 함수 — 웹 설치 마법사(install/index.php)와 서버 자동 설치(install/cli.php)가 함께 씁니다. */
declare(strict_types=1);

/** 빈 DB 에 테이블·기본 데이터를 넣고 관리자 계정을 만듭니다. */
function install_database(PDO $pdo, string $adminEmail, string $adminPass): void
{
    if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL) || strlen($adminPass) < 10) throw new Exception('관리자 이메일과 10자 이상 비밀번호를 입력하세요.');
    foreach (['schema.sql', 'seed.sql'] as $f) {
        $sql = file_get_contents(__DIR__ . '/' . $f);
        foreach (array_filter(array_map('trim', preg_split('/;\s*\n/', $sql))) as $stmt) {
            if ($stmt === '' || strpos($stmt, '--') === 0 && strpos($stmt, "\n") === false) continue;
            $pdo->exec($stmt);
        }
    }
    $code = substr(str_shuffle('abcdefghjkmnpqrstuvwxyz23456789'), 0, 6);
    $st = $pdo->prepare('INSERT INTO users (email, password_hash, name, role, ref_code) VALUES (?,?,?,?,?)');
    $st->execute([strtolower($adminEmail), password_hash($adminPass, PASSWORD_DEFAULT), '관리자', 'admin', $code]);
}

/** config.sample.php 에 입력값을 채운 config.php 내용을 돌려줍니다. */
function install_config(string $root, array $in): string
{
    $rep = [
        "'name'     => '굿파트너스페이스'" => "'name'     => " . var_export($in['brand'] ?: '굿파트너스페이스', true),
        "'url'      => 'https://example.com'" => "'url'      => " . var_export(rtrim($in['site_url'], '/'), true),
        "'secret'   => 'CHANGE_ME_RANDOM_64_CHARS'" => "'secret'   => " . var_export(bin2hex(random_bytes(32)), true),
        "'host'    => 'localhost'" => "'host'    => " . var_export($in['db_host'], true),
        "'port'    => 3306" => "'port'    => " . (int) ($in['db_port'] ?: 3306),
        "'name'    => 'vop'" => "'name'    => " . var_export($in['db_name'], true),
        "'user'    => 'vop'" => "'user'    => " . var_export($in['db_user'], true),
        "'pass'    => ''" => "'pass'    => " . var_export($in['db_pass'], true),
    ];
    return str_replace(array_keys($rep), array_values($rep), file_get_contents($root . '/config.sample.php'));
}
