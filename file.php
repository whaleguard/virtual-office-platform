<?php
/**
 * 손님 서류(우편물 사진·스캔, 사업자등록증, 임대차계약서, 소유 확인 서류) 보여 주기
 * .htaccess 가 /public_uploads/uploads/ 아래 공개 폴더가 아닌 주소를 모두 이리로 보냅니다.
 * 본사는 전부, 손님은 자기 것만, 건물주·지사는 자기 지점 것만 볼 수 있습니다.
 */
require __DIR__ . '/inc/boot.php';
$p = (string) input('p');
if (!preg_match('#^[a-z0-9_-]+/\d{6}/[a-f0-9]{20}\.(jpg|jpeg|png|webp|gif|pdf)$#', $p, $m)) { http_response_code(404); exit; }
$u = user();
if (!$u) redirect('/login.php?next=' . urlencode('/public_uploads/uploads/' . $p));
if (!can_view_upload($u, '/public_uploads/uploads/' . $p)) { http_response_code(403); exit('볼 수 있는 권한이 없어요.'); }
$file = ROOT . '/public_uploads/uploads/' . $p;
if (!is_file($file)) { http_response_code(404); exit; }
session_write_close();
header('Content-Type: ' . (['png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'pdf' => 'application/pdf'][$m[1]] ?? 'image/jpeg'));
header('Content-Length: ' . filesize($file));
header('Cache-Control: private, no-store');
header('X-Robots-Tag: noindex');
readfile($file);
