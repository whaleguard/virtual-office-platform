<?php
require dirname(__DIR__) . '/inc/boot.php';
require dirname(__DIR__) . '/inc/admin.php';
$me = require_admin();
$groups = [
    '검색엔진 (SEO)' => ['seo_title' => '사이트 기본 제목 (브라우저 탭·검색결과)', 'seo_description' => '사이트 설명 (검색결과 요약, 80자 내외)', 'seo_keywords' => '검색 키워드 (쉼표 구분)', 'og_image' => '공유 대표 이미지 주소 (카톡·SNS 미리보기, 1200×630)', 'naver_verification' => '네이버 서치어드바이저 확인 태그', 'google_verification' => '구글 서치콘솔 확인 태그', 'daum_webmaster' => '다음 웹마스터도구 확인 코드', 'bing_verification' => '빙(Bing) 웹마스터 확인 태그', 'ga4_id' => '구글 애널리틱스 측정 ID (G-로 시작)', 'naver_wa_id' => '네이버 애널리틱스 ID', 'head_extra' => '추가 head 태그 (메타 픽셀·광고 전환 스크립트 등 그대로 붙여넣기)'],
    '따라다니는 버튼 (화면 오른쪽 아래)' => ['float_kakao' => '카카오톡 채널 버튼', 'float_kakao_url' => '카카오톡 채널 주소 (예: https://pf.kakao.com/_xxxx/chat)', 'float_phone' => '전화 걸기 버튼', 'float_phone_number' => '전화번호 (비우면 고객센터 전화 사용)', 'float_bot' => '자주 묻는 질문 챗봇', 'float_contract' => '계약하기 버튼', 'float_position' => '버튼 위치'],
    '회사 정보 (푸터·계약서·견적서)' => ['company_name' => '회사명', 'company_ceo' => '대표자', 'company_bizno' => '사업자번호', 'company_mailorder' => '통신판매업 신고번호', 'company_address' => '본사 주소', 'company_phone' => '고객센터 전화', 'company_email' => '고객센터 이메일'],
    '우편물 자동 분류' => ['mail_ocr' => '1단계: 글자 인식(OCR)', 'google_vision_key' => '구글 Cloud Vision API 키', 'mail_ai_fallback' => '2단계: OCR로 못 찾은 것만 AI로 넘기기'],
    '메인 대표 인사말' => ['ceo_greeting' => '대표 인사말 (메인 후기 옆, 줄바꿈 그대로 표시)', 'ceo_photo' => '대표 사진 주소 (비우면 자리만 표시)'],
    '메인 신뢰 지표 (비우면 메인에서 숨김)' => ['stat_contracts' => '누적 계약', 'stat_branches' => '운영 지점', 'stat_renewal' => '재계약률', 'stat_issue_time' => '계약서 발급 시간', 'yearly_max_discount' => '연간 최대 할인율(%)'],
    '파트너스' => ['referral_rate' => '추천 수수료율(%)', 'referral_discount' => '친구 할인율(%)', 'referral_window_days' => '추천 유효기간(일)', 'quest_reward' => '퀘스트 보상(원)', 'payout_min' => '지급 기준액(원)', 'quest_disclosure' => '대가성 표시 문구'],
    '건물주' => ['landlord_default_share' => '건물주 기본 정산 비율 (결제액−환불−PG 수수료의 %, 약관 제9조)', 'landlord_pay_day' => '건물주 정산금 지급일 (정산월의 익익월 N일)', 'partner_terms_body' => '제휴 파트너 이용약관 (비우면 거래처 약관 원문)', 'landlord_tenant_text' => '고객별 주소지 사용 승낙서 문구 (비우면 기본 문구)'],
    '지사 (가맹)' => ['partner_default_fee' => '신규 지사 기본 본사 수수료(%)', 'partner_pg_rate' => '정산 시 빼는 결제 수수료(%)', 'partner_confirm_day' => '지난달 정산 자동 확정일 (매월 N일)', 'partner_pay_day' => '지사 지급일 (매월 N일)', 'partner_auto_confirm' => '정산 자동 확정'],
    '운영' => ['partner_notify_phone' => '본사 알림 받을 휴대폰 (새 문의·해지 요청·결제 실패·지사 신청)', 'renew_grace_days' => '월 결제 실패 시 다시 시도하는 기간(일, 비우면 7). 지나면 계약 종료', 'inspection_times' => '실사 예약 시간 (쉼표 구분)', 'quote_monthly_credits' => '견적서 월 크레딧', 'channel_talk_key' => '채널톡 플러그인 키'],
    '문서' => ['contract_special' => '계약서 특약사항', 'terms_body' => '이용약관 (비우면 기본 골격)', 'privacy_body' => '개인정보처리방침 (비우면 기본 골격)'],
];
// 서비스 키: 암호화해서 저장하고 화면에는 다시 보여 주지 않음
$keyGroups = [
    '카카오' => ['https://developers.kakao.com/', ['kakao.rest_key' => 'REST API 키', 'kakao.client_secret' => 'Client Secret', 'kakao.js_key' => 'JavaScript 키 (지점 지도)'], 'oauth/kakao.php'],
    '네이버' => ['https://developers.naver.com/apps/', ['naver.client_id' => 'Client ID', 'naver.client_secret' => 'Client Secret'], 'oauth/naver.php'],
    '구글' => ['https://console.cloud.google.com/apis/credentials', ['google.client_id' => '클라이언트 ID', 'google.client_secret' => '클라이언트 보안 비밀번호'], 'oauth/google.php'],
];
$long = ['partner_terms_body', 'landlord_tenant_text', 'ceo_greeting', 'head_extra', 'quest_disclosure', 'contract_special', 'terms_body', 'privacy_body'];
$radios = [
    'float_kakao' => ['1' => '사용', '0' => '사용 안 함'],
    'float_phone' => ['1' => '사용', '0' => '사용 안 함'],
    'float_bot' => ['1' => '사용', '0' => '사용 안 함'],
    'float_contract' => ['1' => '사용', '0' => '사용 안 함'],
    'float_position' => ['right' => '오른쪽', 'left' => '왼쪽'],
    'mail_ocr' => ['google' => '구글 Vision 사용', 'off' => '사용 안 함'],
    'mail_ai_fallback' => ['1' => '사용', '0' => '사용 안 함'],
    'partner_auto_confirm' => ['1' => '확정일에 자동 확정', '0' => '본사가 직접 확정'],
];
$radioDefault = ['float_kakao' => '0', 'float_phone' => '0', 'float_bot' => '1', 'float_contract' => '1', 'float_position' => 'right', 'mail_ocr' => 'google', 'mail_ai_fallback' => '1', 'partner_auto_confirm' => '1'];
$hints = [
    'naver_verification' => '<a class="link-u" href="https://searchadvisor.naver.com/" target="_blank" rel="noopener">네이버 서치어드바이저</a>에서 사이트를 등록하고 HTML 태그를 골라, 나온 태그를 통째로 붙여넣으세요.',
    'google_verification' => '<a class="link-u" href="https://search.google.com/search-console" target="_blank" rel="noopener">구글 서치콘솔</a>에서 URL 접두어로 등록하고 HTML 태그를 골라, 나온 태그를 통째로 붙여넣으세요.',
    'daum_webmaster' => '<a class="link-u" href="https://webmaster.daum.net/" target="_blank" rel="noopener">다음 웹마스터도구</a>에서 받은 #DaumWebMasterTool: 로 시작하는 줄을 붙여넣으세요.',
    'bing_verification' => '<a class="link-u" href="https://www.bing.com/webmasters" target="_blank" rel="noopener">빙 웹마스터도구</a>의 HTML 메타 태그를 통째로 붙여넣으세요.',
    'og_image' => '비우면 건물 사진이 나가요.',
    'head_extra' => '모든 페이지의 &lt;head&gt; 안에 그대로 들어갑니다. 출처를 알 수 없는 코드는 넣지 마세요.',
    'partner_pg_rate' => '토스페이먼츠 계약 수수료율에 맞춰 주세요. 0으로 두면 결제 수수료를 본사가 부담합니다.',
    'landlord_tenant_text' => '거래처와 확정한 문구를 넣으세요. 넣을 수 있는 칸: {건물주} {지점} {주소} {호수} {상호} {대표자} {업종} {기간}. 비우면 임시 기본 문구가 쓰여요.',
    'partner_terms_body' => '비워 두면 거래처가 보낸 약관 원문(install/partner_terms.md)이 쓰여요. 내용을 바꾸면 기존 건물주에게 다시 동의를 받아요.',
    'partner_default_fee' => '지사별 수수료는 지사 관리에서 따로 바꿀 수 있어요.',
    'google_vision_key' => '구글 클라우드 콘솔 › Cloud Vision API 사용 설정 › 사용자 인증 정보 › API 키. 월 1,000장까지 무료, 그 뒤 1,000장당 약 1.5달러.',
    'mail_ai_fallback' => 'OCR로 호수·상호를 못 찾은 사진만 AI(Claude)가 한 번 더 봅니다. 그래도 못 찾으면 미분류로 남아요. AI 키는 config.php에 넣습니다.',
    'float_bot' => 'FAQ에 적어 둔 답으로만 답하고 사용료가 없어요. 답을 못 한 질문은 <a class="link-u" href="/admin/chat.php">챗봇 질문</a>에 모여요.',
    'float_kakao_url' => '카카오톡 채널 관리자센터 → 채널 URL 끝에 /chat 을 붙이면 바로 채팅이 열립니다.',
];
if (is_post()) {
    csrf_check();
    if ($me['role'] !== 'admin') { flash('관리자만 변경할 수 있어요.', 'err'); redirect('/admin/settings.php'); }
    if (input('act') === 'keys') {
        foreach ($keyGroups as [, $ks]) foreach ($ks as $path => $l) {
            $k = 'key_' . str_replace('.', '_', $path); $v = trim((string) ($_POST[$k] ?? ''));
            if (!empty($_POST['del_' . $k])) set_setting($k, '');
            elseif ($v !== '') set_setting($k, encrypt_str($v));
        }
        flash('키를 저장했어요. 로그인 화면에서 버튼을 눌러 확인해 보세요.'); redirect('/admin/settings.php#keys');
    }
    // 확인 태그를 통째로 붙여넣어도 content 값만 저장
    foreach (['naver_verification', 'google_verification', 'bing_verification'] as $k)
        if (preg_match('/content\s*=\s*["\']([^"\']+)["\']/i', (string) ($_POST[$k] ?? ''), $m)) $_POST[$k] = $m[1];
    foreach ($groups as $fields) foreach ($fields as $k => $l) if (isset($_POST[$k])) set_setting($k, trim((string) $_POST[$k]));
    flash('설정을 저장했어요.'); redirect('/admin/settings.php');
}
ad_head('사이트 설정', 'settings');
?>
<h1>사이트 설정</h1>
<?php if ($me['role'] === 'admin'): ?>
<section class="panel" id="keys"><h2>간편 가입·지도 키</h2>
  <p class="hint" style="margin:4px 0 0">키를 넣은 서비스만 로그인·회원가입 화면에 버튼이 나와요. 저장한 키는 암호화하고 다시 보여 주지 않아요.</p>
  <form method="post" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="act" value="keys">
  <?php foreach ($keyGroups as $gn => [$site, $ks, $cb]): ?>
    <h3 style="font-size:15px;margin:20px 0 4px"><?= $gn ?> <a class="link-u" style="font-size:13px" href="<?= $site ?>" target="_blank" rel="noopener">키 받으러 가기</a></h3>
    <p class="hint" style="margin:0 0 10px">Redirect URI(콜백 주소)에 넣을 값 <code style="user-select:all"><?= e(url($cb)) ?></code></p>
    <div class="ad-form"><?php foreach ($ks as $path => $l): $k = 'key_' . str_replace('.', '_', $path); $saved = setting($k) !== ''; ?><div class="field"><label for="<?= $k ?>"><?= $l ?> <span class="key-state"><?= api_key($path) !== '' ? '저장됨' : '없음' ?></span></label><input id="<?= $k ?>" class="inp" type="password" name="<?= $k ?>" autocomplete="new-password" placeholder="<?= $saved ? '바꿀 때만 입력' : '' ?>"><?php if ($saved): ?><label class="chk" style="margin:0;font-size:13px;font-weight:400"><input type="checkbox" name="del_<?= $k ?>" value="1"> 지우기</label><?php endif; ?></div><?php endforeach; ?></div>
  <?php endforeach; ?>
  <button class="btn btn-navy btn-sm">키 저장</button>
  </form>
</section>
<?php endif; ?>
<p class="hint" style="margin-top:20px">결제·알림톡·공공데이터 키는 서버의 <code>config.php</code>에서 설정합니다.</p>
<form method="post"><?= csrf_field() ?>
<?php foreach ($groups as $g => $fields): ?>
  <section class="panel"><h2><?= e($g) ?></h2><div class="ad-form" style="margin-top:12px">
  <?php foreach ($fields as $k => $l): ?><div class="field <?= in_array($k, $long, true) ? 'full' : '' ?>">
    <?php if (isset($radios[$k])): $cur = setting($k, $radioDefault[$k]); ?>
      <span class="lbl-r"><?= e($l) ?></span><div class="radios" role="radiogroup" aria-label="<?= e($l) ?>"><?php foreach ($radios[$k] as $v => $rl): ?><label class="radio"><input type="radio" name="<?= $k ?>" value="<?= e($v) ?>" <?= $cur === (string) $v ? 'checked' : '' ?>> <?= e($rl) ?></label><?php endforeach; ?></div>
    <?php else: ?>
      <label for="s_<?= $k ?>"><?= e($l) ?></label><?php if (in_array($k, $long, true)): ?><textarea id="s_<?= $k ?>" class="inp" name="<?= $k ?>" style="min-height:<?= in_array($k, ['quest_disclosure', 'head_extra', 'ceo_greeting'], true) ? '100' : '220' ?>px;<?= $k === 'head_extra' ? 'font-family:monospace;font-size:13px' : '' ?>"><?= e(setting($k)) ?></textarea><?php else: ?><input id="s_<?= $k ?>" class="inp" name="<?= $k ?>" value="<?= e(setting($k)) ?>"><?php endif; ?>
    <?php endif; ?>
    <?php if (isset($hints[$k])): ?><p class="hint" style="margin:4px 0 0;font-size:12px"><?= $hints[$k] ?></p><?php endif; ?>
  </div><?php endforeach; ?>
  </div></section>
<?php endforeach; ?>
<button class="btn btn-gold btn-lg" style="margin-top:20px">저장</button>
</form>
<section class="panel"><h2>연동 상태</h2><table class="tbl" style="min-width:0;margin-top:8px"><tbody>
<?php foreach (['토스페이먼츠' => cfg('toss.secret_key') && strpos((string) cfg('toss.secret_key'), 'XXXX') === false, '토스 라이브 키' => strpos((string) cfg('toss.secret_key'), 'live_') === 0, '알림톡(솔라피)' => (bool) cfg('solapi.api_key'), '카카오 로그인' => isset(social_providers()['kakao']), '카카오맵' => api_key('kakao.js_key') !== '', '네이버 로그인' => isset(social_providers()['naver']), '구글 로그인' => isset(social_providers()['google']), '나라장터 API' => (bool) cfg('public_data.g2b_service_key'), '기업마당 API' => (bool) cfg('public_data.bizinfo_key')] as $n => $ok): ?>
<tr><td><?= $n ?></td><td><?= $ok ? '<span class="badge badge-green">설정됨</span>' : '<span class="badge badge-gray">미설정</span>' ?></td></tr>
<?php endforeach; ?></tbody></table></section>
<?php ad_foot(); ?>
