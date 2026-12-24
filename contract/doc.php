<?php
/** 계약서 인쇄/PDF 저장 페이지 (본인 또는 관리자) */
require dirname(__DIR__) . '/inc/boot.php';
require_once dirname(__DIR__) . '/inc/contract_doc.php';
$u = require_login();
$isAdmin = in_array($u['role'], ['admin', 'staff'], true);
$c = row('SELECT * FROM contracts WHERE id = ?' . ($isAdmin ? '' : ' AND user_id = ' . (int) $u['id']), [(int) input('id')]);
if (!$c || !in_array($c['status'], ['active', 'ended'], true)) { http_response_code(404); exit('계약서를 찾을 수 없습니다.'); }
$b = row('SELECT * FROM branches WHERE id = ?', [$c['branch_id']]);
?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>계약서 <?= e($c['doc_no']) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=2">
<style>body{background:#fff}.doc{max-height:none;border:0;max-width:820px;margin:0 auto;padding:48px}.bar{max-width:820px;margin:24px auto 0;display:flex;gap:8px;justify-content:flex-end;padding:0 48px}@media print{.bar{display:none}.doc{padding:0}}</style>
</head><body>
<div class="bar"><button class="btn btn-navy btn-sm" onclick="window.print()">인쇄 / PDF 저장</button><a class="btn btn-line btn-sm" href="/mypage/contracts.php">돌아가기</a></div>
<div class="doc"><?= contract_html($c, $b) ?></div>
</body></html>
