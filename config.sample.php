<?php
/**
 * 설정 파일 — 이 파일을 config.php 로 복사한 뒤 값을 채우세요.
 * config.php 는 .gitignore 에 포함되어 저장소에 올라가지 않습니다.
 */
return [
    'app' => [
        'name'     => 'HQ ADDRESS',              // 브랜드명 (사이트 전역 표기)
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
    'solapi' => [
        'api_key'    => '',
        'api_secret' => '',
        'pf_id'      => '',   // 카카오 채널 발신프로필 ID
        'from'       => '',   // 대체발송 문자 발신번호
        'templates'  => [     // 템플릿 코드 (카카오 검수 완료 코드 입력)
            'mail_arrived'   => '',
            'contract_done'  => '',
            'payment_done'   => '',
            'inspection_set' => '',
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
    // 공공데이터포털 (조달청 나라장터 입찰공고) / 기업마당 (지원사업)
    'public_data' => [
        'g2b_service_key' => '',
        'bizinfo_key'     => '',
    ],
    'mail' => [
        'from'      => 'no-reply@example.com',
        'from_name' => 'HQ ADDRESS',
    ],
];
