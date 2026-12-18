<?php
function ad_head(string $title, string $active): array
{
    $u = require_admin();
    $cnt = [
        'mails' => (int) val('SELECT COUNT(*) FROM mails WHERE request_status = "requested"'),
        'insp' => (int) val('SELECT COUNT(*) FROM inspections WHERE status = "requested"'),
        'inq' => (int) val('SELECT COUNT(*) FROM inquiries WHERE status = "new"'),
        'quest' => (int) val('SELECT COUNT(*) FROM quests WHERE status = "pending"'),
        'svc' => (int) val('SELECT COUNT(*) FROM service_orders WHERE status = "paid"'),
    ];
    ?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/img/spg-symbol.svg">
<title><?= e($title) ?> · 관리자 · <?= e(brand()) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=4"><link rel="stylesheet" href="/assets/css/admin.css?v=2">
</head><body class="ad">
<div class="mp">
<aside class="mp-side">
  <a class="logo" href="/admin/" style="display:flex;align-items:center;padding:0 12px 8px;font-size:18px"><img class="logo-sym" src="/assets/img/spg-symbol.svg" alt="" width="26" height="26"><span class="logo-wm">SPG</span> <small style="font-size:11px;color:var(--blue);font-weight:700">관리자</small></a>
  <nav aria-label="관리자 메뉴">
  <?php
    $m = function ($href, $label, $key, $n = 0) use ($active) { echo '<a href="' . $href . '" class="' . ($active === $key ? 'on' : '') . '">' . $label . ($n ? '<span class="b">' . $n . '</span>' : '') . '</a>'; };
    echo '<div class="grp">운영</div>';
    $m('/admin/', '대시보드', 'home'); $m('/admin/contracts.php', '계약', 'contracts'); $m('/admin/payments.php', '결제', 'payments');
    $m('/admin/mails.php', '우편물', 'mails', $cnt['mails']); $m('/admin/inspections.php', '실사 예약', 'insp', $cnt['insp']);
    $m('/admin/orders.php', '서비스 주문', 'orders', $cnt['svc']); $m('/admin/inquiries.php', '문의', 'inq', $cnt['inq']); $m('/admin/members.php', '회원', 'members');
    echo '<div class="grp">파트너스</div>';
    $m('/admin/referrals.php', '추천 정산', 'ref'); $m('/admin/quests.php', '퀘스트 검수', 'quests', $cnt['quest']);
    echo '<div class="grp">데이터</div>';
    $m('/admin/crud.php?t=branches', '지점', 'branches'); $m('/admin/crud.php?t=industries', '업종', 'industries'); $m('/admin/crud.php?t=services', '사업자 서비스', 'services');
    $m('/admin/crud.php?t=affiliates', '제휴사', 'affiliates');
    echo '<div class="grp">콘텐츠</div>';
    $m('/admin/crud.php?t=posts', '블로그·자료실', 'posts'); $m('/admin/crud.php?t=faqs', 'FAQ', 'faqs'); $m('/admin/crud.php?t=reviews', '후기', 'reviews'); $m('/admin/crud.php?t=guides', '홍보 소재', 'guides');
    echo '<div class="grp">시스템</div>';
    $m('/admin/settings.php', '사이트 설정', 'settings'); $m('/admin/gov.php', '공공데이터 수집', 'gov'); $m('/admin/logs.php', '알림 로그', 'logs');
    echo '<a href="/">사이트 보기 ↗</a><a href="/logout.php">로그아웃</a>';
  ?>
  </nav>
</aside>
<main class="mp-main" id="main">
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" style="margin:0 0 16px" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
    return $u;
}

function ad_foot(): void
{
    echo '</main></div><script src="/assets/js/app.js?v=1" defer></script></body></html>';
}

function ad_sel(string $name, array $opts, $cur, string $attrs = ''): string
{
    $h = '<select class="inp" name="' . e($name) . '" ' . $attrs . '>';
    foreach ($opts as $k => $v) $h .= '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $cur ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h . '</select>';
}
