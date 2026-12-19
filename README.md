# 비상주사무실 온라인 계약 플랫폼

공개 사이트 · 4단계 계약 위저드 · 토스페이먼츠 결제(연간 일시 / 월 정기) · 전자서명 계약서 · 마이페이지 · 관리자까지 포함된 PHP + MySQL 플랫폼입니다.
프레임워크·Composer 없이 동작하며 카페24 같은 일반 PHP 호스팅에 그대로 올릴 수 있습니다.

## 기능 요약

| 영역 | 기능 |
| --- | --- |
| 공개 사이트 | 메인(히어로·업종 확인·신뢰지표·비교표·서비스·업종 3단·요금제 토글·지점 지도·4단계·체크리스트·후기·FAQ·CTA), 가격, 지점 찾기(카카오맵), 업종 확인(API), 비상주/공유오피스 안내, 사업자 서비스 + 장바구니, 블로그·자료실·서류 템플릿, FAQ(구조화 데이터), 문의(업종·기업견적·제휴), 약관, sitemap.xml |
| 회원 | 이메일 가입/로그인, 카카오·네이버 로그인, 비밀번호 재설정, 추천 링크 쿠키(/ref/코드) |
| 계약 | 사업자유형·업종(최대 3)·지역·지점 → 계약정보 → 결제 → 전자서명 → 계약서 PDF. 비로그인 진행 후 로그인 시 이어하기. 추천 할인 자동 적용 |
| 결제 | 토스페이먼츠 결제창: 카드·간편결제·계좌이체·가상계좌(무통장). 월간은 빌링키 정기결제. 웹훅으로 입금 확인. 관리자 부분/전액 환불 |
| 마이페이지 | 대시보드, 내 계약(연장·자동갱신·해지요청·상호 변경), 사업자 서비스 진행, 우편물(사진·스캔·착불발송·폐기 요청), 세무서 실사 예약, 제휴 혜택(쿠폰), 추천 수익(링크·퀘스트·정산·홍보소재·정산계좌 암호화 저장), 사업자등록 신청 도우미, 나라장터 맞춤 추천, 정부지원금, 견적서 작성기(월 크레딧·공유 링크·PDF), 구독/결제 내역·카드 변경, 설정·탈퇴 |
| 관리자 | 대시보드(매출 차트·지점별·실사 일정), 계약(검색·CSV·수정·상태·수기 입금확인·환불), 결제, 우편물 등록(사진 업로드 → 알림톡) 및 요청 처리, 실사 캘린더, 서비스 주문, 문의, 회원(권한·차단), 추천 정산(이월·이체 CSV·3.3% 계산·지급 처리), 퀘스트 검수, 지점·업종·서비스·제휴사·글·FAQ·후기·홍보소재 관리, 사이트 설정, 공공데이터 수집, 알림 로그 |
| 배치 | 정기결제 갱신, 만료 처리·사전 안내, 미결제 정리, 공공데이터 수집 |

## 폴더 구조

```
index.php · pricing.php · branches.php · ...   공개 페이지
contract/   계약 위저드 · 결제 · 서명 · 계약서 · 웹훅
mypage/     회원 마이페이지
admin/      관리자
api/        업종 확인 API
oauth/      카카오 · 네이버 로그인
inc/        공통 코드 (웹 접근 차단)
install/    설치 마법사 · schema.sql · seed.sql
cron/       일일 배치
assets/     CSS · JS · 이미지
public_uploads/  업로드 파일 (스크립트 실행 차단)
storage/    로그 (웹 접근 차단)
```

## 설치 (카페24 기준)

1. 카페24 호스팅 관리 › DB 생성 (utf8mb4).
2. 이 저장소 전체를 FTP(파일질라)로 `www/` 에 업로드.
3. 브라우저에서 `https://도메인/install/` 접속 → DB 정보·관리자 계정 입력 → 설치.
4. 서버의 `config.php` 를 열어 API 키 입력 (아래 표).
5. 관리자(`/admin/`) › 사이트 설정에서 회사 정보·약관 입력, 데이터 › 지점에서 실제 지점·가격·좌표 등록.

VPS(리눅스)에 올릴 때:

【서버 안 · /var/www】
```bash
cd /var/www
```
```bash
git clone https://github.com/<계정>/<저장소>.git vop
```

【서버 안 · /var/www/vop】
```bash
cd /var/www/vop
```
```bash
chown -R www-data:www-data /var/www/vop/storage /var/www/vop/public_uploads /var/www/vop
```

Apache 는 `.htaccess` 를 그대로 씁니다(AllowOverride All). Nginx 는 아래 규칙을 추가하세요.

```nginx
location ~ ^/(inc|storage)/ { deny all; }
location ~ \.(sql|lock|md)$ { deny all; }
location ~ ^/public_uploads/.*\.php$ { deny all; }
rewrite ^/ref/([a-zA-Z0-9]{4,16})/?$ /ref/index.php?code=$1 last;
rewrite ^/sitemap\.xml$ /sitemap.php last;
```

## config.php 키

| 항목 | 어디서 발급 | 비고 |
| --- | --- | --- |
| `toss.client_key / secret_key` | 토스페이먼츠 개발자센터 › API 키 (API 개별 연동 키) | 테스트 키로 먼저 확인 → 라이브 키 교체. 월간 정기결제는 **자동결제(빌링) 계약** 필요 |
| 토스 웹훅 | 개발자센터 › 웹훅 › `https://도메인/contract/webhook.php` | 가상계좌 입금 확인용 |
| `solapi.*` | 솔라피 콘솔 › API Key, 카카오 채널 연동(pfId) | 템플릿 4종 검수 후 코드 입력 (아래) |
| `kakao.rest_key / js_key` | Kakao Developers › 앱 › 플랫폼(Web 도메인), 카카오 로그인 Redirect URI `https://도메인/oauth/kakao.php` | JS 키는 카카오맵 겸용 |
| `naver.client_id / client_secret` | 네이버 개발자센터 › 네이버 로그인, Callback `https://도메인/oauth/naver.php` | |
| `public_data.g2b_service_key` | 공공데이터포털 › 조달청_나라장터 입찰공고정보서비스 활용신청 | 일반 인증키(Decoding) |
| `public_data.bizinfo_key` | 기업마당 › 정책정보 개방 API 신청 | |

### 알림톡 템플릿 변수 (카카오 검수 등록 시 그대로 사용)

| 템플릿 키 | 변수 |
| --- | --- |
| `mail_arrived` | `#{고객명}` `#{상호}` `#{발신인}` `#{종류}` `#{링크}` |
| `contract_done` | `#{고객명}` `#{지점명}` `#{호수}` `#{계약기간}` |
| `payment_done` | `#{고객명}` `#{상품명}` `#{금액}` |
| `inspection_set` | `#{고객명}` `#{지점명}` `#{일시}` |

키가 비어 있으면 실제 발송 없이 관리자 › 알림 로그에 `skipped` 로 기록됩니다.

## 크론 (매일 1회)

【서버 안 · /var/www/vop】
```bash
crontab -e
```
아래 한 줄 추가:
```
10 6 * * * /usr/bin/php /var/www/vop/cron/daily.php >> /var/www/vop/storage/logs/cron.log 2>&1
```
카페24처럼 crontab 이 없으면 외부 크론 서비스로 `https://도메인/cron/daily.php?key=<config.php app.secret 앞 16자>` 를 매일 호출하세요.

## 운영 전 체크리스트

- [ ] 약관·개인정보처리방침·계약서 특약을 법률 검토본으로 교체 (관리자 › 사이트 설정)
- [ ] 지점 실제 주소·좌표·가격·호수 접두어 입력, 시드 지점 삭제
- [ ] 후기·제휴사 시드 데이터(`[ ]` 표시)를 실제 내용으로 교체
- [ ] 토스 라이브 키 + 웹훅 등록, 자동결제(빌링) 계약 확인
- [ ] 알림톡 템플릿 검수 완료 후 코드 입력
- [ ] HTTPS 적용 후 `app.url` 을 https 주소로
- [ ] `config.php` 의 `debug` 가 false 인지 확인
- [ ] 사진(`assets/img`)은 Unsplash 라이선스 임시 사진 — 실제 지점 사진으로 교체 권장

## 보안 메모

- 모든 폼 CSRF 토큰, 비밀번호 `password_hash`, 로그인 시도 제한, 세션 재생성
- 결제 금액은 서버 DB 기준으로 검증 후 승인, 웹훅은 결제 조회 API로 재확인
- 정산 계좌번호 AES-256-GCM 암호화 저장
- 업로드는 확장자 + MIME 검사, 업로드 폴더 스크립트 실행 차단
- 전자서명: 서명 이미지·이름·IP·일시·문서 해시(SHA-256) 저장

## 우편물 사진 자동 분류 (관리자 › 우편물 › 사진으로 한 번에 등록)
- 봉투 사진을 여러 장 올리면 ① 구글 Cloud Vision OCR로 글자를 읽고 호수·상호·대표자명을 계약 목록과 규칙으로 맞춥니다.
  ② 못 찾은 사진만 Claude API가 한 번 더 봅니다(사이트 설정에서 켜고 끔). ③ 그래도 못 찾으면 미분류로 남깁니다.
- 관리자가 확인 후 **등록·알림**을 눌러야 저장되고, 고객에게 카카오 알림톡(실패 시 문자 대체 발송, 솔라피)이 나갑니다.
- 계약이 끝난 업체로 온 우편물은 알림 없이 **보관함**으로 가고, 반송·폐기·고객 수령 처리 상태를 남깁니다. 미분류도 보관함으로 보낼 수 있습니다.
- 켜는 법: 사이트 설정 › 우편물 자동 분류에 구글 Vision API 키(월 1,000장 무료). AI 단계는 `composer install` 후 `vendor/`를 함께 올리고 `config.php`의 `anthropic.api_key`를 채웁니다.
