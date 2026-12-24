<?php
/**
 * 설정 파일 — 이 파일을 config.php 로 복사한 뒤 값을 채우세요.
 * config.php 는 .gitignore 에 포함되어 저장소에 올라가지 않습니다.
 */
return [
    'app' => [
        'name'     => '굿파트너스페이스',              // 브랜드명 (사이트 전역 표기)
        'url'      => 'https://example.com',     // 끝에 / 없이
        'debug'    => false,
        'timezone' => 'Asia/Seoul',
        'secret'   => 'CHANGE_ME_RANDOM_64_CHARS', // 세션/서명용 임의 문자열
    ],
    'db' => [
        'host'    => 'localhost',
        'port'    => 3306,
        'name'    => 'vop',
        'user'    => 'vop',
        'pass'    => '',
        'charset' => 'utf8mb4',
    ],
    // 토스페이먼츠 (테스트 키로 시작 → 운영 시 라이브 키로 교체)
    'toss' => [
        'client_key' => 'test_ck_XXXXXXXXXXXXXXXXXXXX',
        'secret_key' => 'test_sk_XXXXXXXXXXXXXXXXXXXX',
    ],
    // 카카오 알림톡 (솔라피) — 비워두면 storage/logs/alimtalk.log 에 기록만 함
    // 우편물 사진 AI 판독 (Claude API). 키가 비어 있으면 AI 없이 직접 고르는 방식으로 동작합니다.
    // 서버에 vendor/ 폴더가 있어야 합니다: composer install 후 vendor 폴더째 업로드.
    'anthropic' => [
        'api_key' => '',              // console.anthropic.com 에서 발급 (sk-ant-...)
        'model'   => 'claude-opus-5-5',
    ],
    'solapi' => [
        'api_key'    => '',
        'api_secret' => '',
        'pf_id'      => '',   // 카카오 채널 발신프로필 ID
        'from'       => '',   // 대체발송 문자 발신번호
        'templates'  => [     // 템플릿 코드 (카카오 검수 완료 코드 입력)
            'mail_arrived'   => '',
            'contract_done'  => '',
            'contract_expiring' => '',  // 고객: 계약 만료 7일 전
            'renew_failed'   => '',  // 고객: 월 이용료 결제 실패
            'renew_ended'    => '',  // 고객: 미납으로 계약 종료
            'renew_failed_hq' => '',  // 본사: 월 이용료 결제 실패
            'renew_ended_hq' => '',  // 본사: 미납 종료
            'payment_check'  => '',  // 본사: 확인이 필요한 결제
            'inquiry_new'    => '',  // 본사: 새 문의
            'payment_done'   => '',
            'inspection_set' => '',
            // 지사(가맹) — 템플릿 검수 전에는 발송 없이 알림 기록에만 남음
            'partner_apply'    => '',  // 신청자: 접수 안내
            'partner_new'      => '',  // 본사: 새 지사 신청
            'partner_approved' => '',  // 신청자: 승인 + 비밀번호 설정 링크
            'partner_rejected' => '',  // 신청자: 반려 안내
            'partner_signed'   => '',  // 본사: 지사 계약서 서명 완료
            'partner_settle'   => '',  // 지사: 정산서 확정 · 지급 예정
            'partner_paid'     => '',  // 지사: 지급 완료
            'partner_expiring' => '',  // 본사: 지사 계약 만료 30일 전
            'landlord_invite'  => '',  // 건물주: 비밀번호 설정 링크 (본사가 대신 등록한 경우)
            'landlord_joined'  => '',  // 건물주: 가입·공간 등록 접수
            'landlord_space_new' => '',  // 본사: 새 공간 등록 신청
            'landlord_approved'  => '',  // 건물주: 공간 승인·공개
            'landlord_rejected'  => '',  // 건물주: 공간 반려
            'landlord_sign_request' => '',  // 건물주: 새 고객 주소지 사용 승낙 서명 링크
            'landlord_settle'  => '',  // 건물주: 정산금 확정
            'landlord_paid'    => '',  // 건물주: 지급 완료
        ],
    ],
    // 소셜 로그인
    'kakao' => [
        'rest_key'     => '',
        'js_key'       => '',  // 카카오맵 JS 키 겸용
        'client_secret'=> '',
    ],
    'naver' => [
        'client_id'     => '',
        'client_secret' => '',
    ],
    'google' => [
        'client_id'     => '',
        'client_secret' => '',
    ],
    // 공공데이터포털 (조달청 나라장터 입찰공고) / 기업마당 (지원사업)
    'public_data' => [
        'g2b_service_key' => '',
        'bizinfo_key'     => '',
    ],
    'mail' => [
        'from'      => 'no-reply@example.com',
        'from_name' => '굿파트너스페이스',
    ],
];
