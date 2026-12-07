<?php
require_once __DIR__ . '/layout.php';

function mp_head(string $title, string $active, array $opt = []): array
{
    $u = require_login();
    $unread = (int) val('SELECT COUNT(*) FROM mails WHERE user_id = ? AND is_read = 0', [$u['id']]);
    page_head($title . ' · 마이페이지', '', ['body_class' => 'mp-page', 'head' => '<meta name="robots" content="noindex">' . ($opt['head'] ?? '')]);
    $m = function (string $href, string $label, string $key, string $badge = '', string $cls = '') use ($active) {
        return '<a href="' . $href . '" class="' . ($active === $key ? 'on ' : '') . $cls . '"' . ($active === $key ? ' aria-current="page"' : '') . '>' . $label . ($badge !== '' ? '<span class="b">' . $badge . '</span>' : '') . '</a>';
    };
    $refOpen = in_array($active, ['referral', 'quests', 'settlements', 'guides'], true);
    echo '<div class="mp"><aside class="mp-side"><nav aria-label="마이페이지 메뉴">';
    echo '<div class="grp">내 사무실</div>';
    echo $m('/mypage/', '대시보드', 'home');
    echo $m('/mypage/contracts.php', '내 계약', 'contracts');
    echo $m('/mypage/services.php', '사업자 서비스', 'services');
    echo $m('/mypage/mails.php', '우편물 내역', 'mails', $unread ? (string) $unread : '');
    echo $m('/mypage/inspection.php', '세무서 실사 예약', 'inspection');
    echo $m('/mypage/affiliates.php', '제휴사 할인', 'affiliates');
    echo $m('/mypage/referral.php', '추천하고 수익받기', 'referral');
    if ($refOpen) {
        echo $m('/mypage/quests.php', '퀘스트', 'quests', '', 'sub');
        echo $m('/mypage/settlements.php', '정산 내역', 'settlements', '', 'sub');
        echo $m('/mypage/guides.php', '홍보 소재', 'guides', '', 'sub');
    }
    echo '<div class="grp">사업 도구 · BETA</div>';
    echo $m('/mypage/bizreg.php', '사업자등록 신청', 'bizreg');
    echo $m('/mypage/gov.php', '나라장터 조회', 'gov');
    echo $m('/mypage/subsidies.php', '정부지원금', 'subsidies');
    echo $m('/mypage/quotes.php', '견적서', 'quotes', 'NEW');
    echo '<div class="grp">설정</div>';
    echo $m('/mypage/billing.php', '구독 및 결제', 'billing');
    echo $m('/mypage/settings.php', '설정', 'settings');
    echo '</nav></aside><div class="mp-main">';
    return $u;
}

function mp_foot(): void
{
    echo '</div></div>';
    page_foot(['scripts' => '<style>.mp-page .foot{margin-top:0}.mp-page .float-cta{display:none}</style>']);
}

function my_contract(int $id, int $uid): ?array
{
    return row('SELECT c.*, b.name bname, b.address baddr, b.address_detail bdetail FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.id = ? AND c.user_id = ?', [$id, $uid]);
}

function active_contracts(int $uid): array
{
    return rows('SELECT c.*, b.name bname FROM contracts c JOIN branches b ON b.id = c.branch_id WHERE c.user_id = ? AND c.status = "active" ORDER BY c.id DESC', [$uid]);
}
