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
        'papp' => (int) val('SELECT COUNT(*) FROM partner_applications WHERE status IN ("new","reviewing")'),
        'pset' => (int) val('SELECT COUNT(*) FROM partner_settlements WHERE status = "confirmed"'),
        'lspace' => (int) val('SELECT COUNT(*) FROM branches WHERE landlord_id IS NOT NULL AND review_status = "pending"'),
    ];
    ?><!doctype html>
<html lang="ko"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" type="image/svg+xml" href="/assets/img/gps-symbol.svg">
<title><?= e($title) ?> · 관리자 · <?= e(brand()) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/orioncactus/pretendard@v1.3.9/dist/web/variable/pretendardvariable-dynamic-subset.min.css">
<link rel="stylesheet" href="/assets/css/app.css?v=15"><link rel="stylesheet" href="/assets/css/admin.css?v=10">
</head><body class="ad">
<?php
    $tabs = [
        'biz' => ['계약·결제', [
            ['/admin/', '대시보드', 'home'], ['/admin/contracts.php', '계약', 'contracts'], ['/admin/payments.php', '결제', 'payments'],
            ['/admin/orders.php', '서비스 주문', 'orders', $cnt['svc']], ['/admin/members.php', '회원', 'members'],
            ['/admin/referrals.php', '추천 정산', 'ref'], ['/admin/quests.php', '퀘스트 검수', 'quests', $cnt['quest']],
        ]],
        'care' => ['우편물·고객 응대', [
            ['/admin/mails.php', '우편물', 'mails', $cnt['mails']], ['/admin/inspections.php', '실사 예약', 'insp', $cnt['insp']],
            ['/admin/inquiries.php', '문의', 'inq', $cnt['inq']], ['/admin/chat.php', '챗봇 질문', 'chat'], ['/admin/logs.php', '알림 발송 기록', 'logs'],
        ]],
        'partner' => ['건물주·지사', [
            ['/admin/landlords.php', '건물주·공간 승인', 'landlords', $cnt['lspace']], ['/admin/partners.php', '소개 지사', 'partners', $cnt['papp']], ['/admin/partner_settle.php', '지사 정산', 'psettle', $cnt['pset']],
        ]],
        'site' => ['사이트 운영', [
            ['/admin/settings.php', '사이트 설정', 'settings'], ['/admin/crud.php?t=branches', '지점', 'branches'], ['/admin/crud.php?t=industries', '업종', 'industries'],
            ['/admin/crud.php?t=services', '사업자 서비스', 'services'], ['/admin/crud.php?t=affiliates', '제휴사', 'affiliates'],
            ['/admin/crud.php?t=posts', '블로그·자료실', 'posts'], ['/admin/crud.php?t=faqs', 'FAQ', 'faqs'], ['/admin/crud.php?t=reviews', '후기', 'reviews'],
            ['/admin/crud.php?t=guides', '홍보 소재', 'guides'], ['/admin/gov.php', '공공데이터 수집', 'gov'],
        ]],
    ];
    if ($u['role'] === 'admin') array_splice($tabs['site'][1], 1, 0, [['/admin/staff.php', '관리자 계정', 'staff']]);
    $curTab = $active === 'account' ? 'site' : 'biz';
    foreach ($tabs as $tk => [$tl, $items]) foreach ($items as $it) if ($it[2] === $active) $curTab = $tk;
    ?>
<header class="ad-top">
  <div class="ad-top-in">
    <a class="ad-logo" href="/admin/"><img src="/assets/img/gps-logo.svg" alt="GPS <?= e(brand()) ?>"><small>관리자</small></a>
    <nav class="ad-tabs" aria-label="관리자 메뉴 분류">
      <?php foreach ($tabs as $tk => [$tl, $items]): $n = array_sum(array_map(fn($i) => $i[3] ?? 0, $items)); ?>
        <a href="<?= e($items[0][0]) ?>" class="<?= $tk === $curTab ? 'on' : '' ?>" <?= $tk === $curTab ? 'aria-current="page"' : '' ?>><?= e($tl) ?><?php if ($n): ?><span class="b"><?= $n ?></span><?php endif; ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="ad-util"><a href="/" target="_blank" rel="noopener">사이트 보기 ↗</a><a href="/admin/account.php" class="<?= $active === 'account' ? 'on' : '' ?>">내 계정 (<?= e($u['name'] ?: '이름 없음') ?>)</a><a href="/logout.php">로그아웃</a></div>
  </div>
  <nav class="ad-sub" aria-label="<?= e($tabs[$curTab][0]) ?> 메뉴">
    <div class="ad-top-in">
    <?php foreach ($tabs[$curTab][1] as $it): ?><a href="<?= e($it[0]) ?>" class="<?= $it[2] === $active ? 'on' : '' ?>"><?= e($it[1]) ?><?php if (!empty($it[3])): ?><span class="b"><?= (int) $it[3] ?></span><?php endif; ?></a><?php endforeach; ?>
    </div>
  </nav>
</header>
<main class="mp-main ad-main" id="main">
<?php if ($f = flash()): ?><div class="flash flash-<?= e($f['type']) ?>" style="margin:0 0 16px" role="status"><?= e($f['msg']) ?></div><?php endif; ?>
<?php
    return $u;
}

function ad_foot(): void
{
    echo '</main><script src="/assets/js/app.js?v=4" defer></script></body></html>';
}

function ad_sel(string $name, array $opts, $cur, string $attrs = ''): string
{
    $h = '<select class="inp" name="' . e($name) . '" ' . $attrs . '>';
    foreach ($opts as $k => $v) $h .= '<option value="' . e((string) $k) . '"' . ((string) $k === (string) $cur ? ' selected' : '') . '>' . e($v) . '</option>';
    return $h . '</select>';
}

function role_label(string $r): string
{
    return ['user' => '손님', 'staff' => '직원', 'admin' => '관리자', 'partner' => '지사', 'landlord' => '건물주'][$r] ?? $r;
}

function user_status_badge(string $s): string
{
    [$l, $c] = ['active' => ['정상', 'green'], 'blocked' => ['차단', 'red'], 'withdrawn' => ['탈퇴', 'gray']][$s] ?? [$s, 'gray'];
    return '<span class="badge badge-' . $c . '">' . $l . '</span>';
}

/** 전화로 불러 주기 쉬운 임시 비밀번호 */
function temp_password(): string
{
    return rand_code(4) . '-' . rand_code(4) . '-' . rand_code(4);
}

/** 임시 비밀번호는 화면에 한 번만 보여 줌 */
function temp_password_notice(string $email, string $pw): void
{
    $_SESSION['temp_pw'] = ['email' => $email, 'pw' => $pw];
}

function temp_password_box(): string
{
    $t = $_SESSION['temp_pw'] ?? null;
    unset($_SESSION['temp_pw']);
    if (!$t) return '';
    return '<div class="tmp-pw" role="status"><div><b>' . e($t['email']) . '</b> 임시 비밀번호<br><small>이 화면에서만 보여요. 지금 적어서 전달하고, 로그인 뒤 바꾸라고 안내해 주세요.</small></div><code>' . e($t['pw']) . '</code></div>';
}
