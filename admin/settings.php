<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin();
$groups = [
    '회사 정보 (푸터·계약서·견적서)' => ['company_name' => '회사명', 'company_ceo' => '대표자', 'company_bizno' => '사업자번호', 'company_mailorder' => '통신판매업 신고번호', 'company_address' => '본사 주소', 'company_phone' => '고객센터 전화', 'company_email' => '고객센터 이메일'],
    '메인 신뢰 지표' => ['stat_contracts' => '누적 계약', 'stat_branches' => '운영 지점', 'stat_renewal' => '재계약률', 'stat_issue_time' => '계약서 발급 시간', 'yearly_max_discount' => '연간 최대 할인율(%)'],
    '파트너스' => ['referral_rate' => '추천 수수료율(%)', 'referral_discount' => '친구 할인율(%)', 'referral_window_days' => '추천 유효기간(일)', 'quest_reward' => '퀘스트 보상(원)', 'payout_min' => '지급 기준액(원)', 'quest_disclosure' => '대가성 표시 문구'],
    '운영' => ['inspection_times' => '실사 예약 시간 (쉼표 구분)', 'quote_monthly_credits' => '견적서 월 크레딧', 'channel_talk_key' => '채널톡 플러그인 키'],
    '문서' => ['contract_special' => '계약서 특약사항', 'terms_body' => '이용약관 (비우면 기본 골격)', 'privacy_body' => '개인정보처리방침 (비우면 기본 골격)'],
];
$long = ['quest_disclosure', 'contract_special', 'terms_body', 'privacy_body'];
if (is_post()) {
    csrf_check();
    if ($me['role'] !== 'admin') { flash('관리자만 변경할 수 있어요.', 'err'); redirect('/admin/settings.php'); }
    foreach ($groups as $fields) foreach ($fields as $k => $l) if (isset($_POST[$k])) set_setting($k, trim((string) $_POST[$k]));
    flash('설정을 저장했어요.'); redirect('/admin/settings.php');
}
ad_head('사이트 설정', 'settings');
?>
<h1>사이트 설정</h1>
<p class="hint">결제·알림톡·소셜로그인·지도·공공데이터 API 키는 보안상 서버의 <code>config.php</code>에서 설정합니다.</p>
<form method="post"><?= csrf_field() ?>
<?php foreach ($groups as $g => $fields): ?>
  <section class="panel"><h2><?= e($g) ?></h2><div class="ad-form" style="margin-top:12px">
  <?php foreach ($fields as $k => $l): ?><div class="field <?= in_array($k, $long, true) ? 'full' : '' ?>"><label for="s_<?= $k ?>"><?= e($l) ?></label><?php if (in_array($k, $long, true)): ?><textarea id="s_<?= $k ?>" class="inp" name="<?= $k ?>" style="min-height:<?= $k === 'quest_disclosure' ? '80' : '220' ?>px"><?= e(setting($k)) ?></textarea><?php else: ?><input id="s_<?= $k ?>" class="inp" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php endif; ?></div><?php endforeach; ?>
  </div></section>
<?php endforeach; ?>
<button class="btn btn-gold btn-lg" style="margin-top:20px">저장</button>
</form>
<section class="panel"><h2>연동 상태</h2><table class="tbl" style="min-width:0;margin-top:8px"><tbody>
<?php foreach (['토스페이먼츠' => cfg('toss.secret_key') && strpos((string) cfg('toss.secret_key'), 'XXXX') === false, '토스 라이브 키' => strpos((string) cfg('toss.secret_key'), 'live_') === 0, '알림톡(솔라피)' => (bool) cfg('solapi.api_key'), '카카오 로그인' => (bool) cfg('kakao.rest_key'), '카카오맵' => (bool) cfg('kakao.js_key'), '네이버 로그인' => (bool) cfg('naver.client_id'), '나라장터 API' => (bool) cfg('public_data.g2b_service_key'), '기업마당 API' => (bool) cfg('public_data.bizinfo_key')] as $n => $ok): ?>
<tr><td><?= $n ?></td><td><?= $ok ? '<span class="badge badge-green">설정됨</span>' : '<span class="badge badge-gray">미설정</span>' ?></td></tr>
<?php endforeach; ?></tbody></table></section>
<?php ad_foot(); ?>
