-- 오류 점검(12/24) 반영: 예시 지점 계약 막기 + 초량점 추가, 서명 계약서 보관, 일부 환불 금액, 정기결제 실패 기록, 업종 검색어
SET NAMES utf8mb4;
ALTER TABLE branches ADD COLUMN accept_contracts TINYINT(1) NOT NULL DEFAULT 1 AFTER active;
ALTER TABLE contracts
  ADD COLUMN doc_html MEDIUMTEXT NULL AFTER sign_hash,
  ADD COLUMN renew_fails INT UNSIGNED NOT NULL DEFAULT 0 AFTER doc_html,
  ADD COLUMN renew_failed_at DATE NULL AFTER renew_fails;
ALTER TABLE payments ADD COLUMN refunded_amount INT UNSIGNED NOT NULL DEFAULT 0 AFTER vbank_info;
UPDATE payments SET refunded_amount = amount WHERE status = 'refunded';
-- 설치할 때 들어간 예시 지점 14곳 (주소를 그대로 둔 곳만). 건물주·지사 지점은 건드리지 않음
UPDATE branches SET accept_contracts = 0 WHERE partner_id IS NULL AND landlord_id IS NULL AND address IN (
  '서울 강남구 테헤란로 1',
  '서울 강남구 역삼로 1',
  '서울 서대문구 신촌로 1',
  '서울 영등포구 당산로 1',
  '서울 송파구 올림픽로 1',
  '경기 성남시 분당구 판교역로 1',
  '경기 수원시 팔달구 중부대로 1',
  '부산 부산진구 중앙대로 1',
  '부산 해운대구 센텀중앙로 1',
  '대전 서구 둔산로 1',
  '인천 연수구 송도과학로 1',
  '대구 중구 동성로 1',
  '광주 서구 상무중앙로 1',
  '제주 제주시 연동 1');
INSERT INTO branches (region, name, address, address_detail, is_direct, room_prefix, sort)
SELECT '부산', '부산 초량점', '부산 동구 중앙대로221번길 43', '5층 501호·502호 (초량동, 초량골든힐오피스텔)', 1, IF(EXISTS(SELECT 1 FROM branches WHERE room_prefix = 'CR') OR EXISTS(SELECT 1 FROM partners WHERE code = 'CR'), 'CRY', 'CR'), 19
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM branches WHERE address LIKE '%중앙대로221번길 43%' AND active = 1);
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '의류,옷,패션,잡화,악세서리,액세서리,공동구매,온라인몰,위탁판매,라이브커머스') WHERE name = '통신판매업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '컨설턴트,디자이너,마케터,통역') WHERE name = '전문·과학·기술 서비스업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '유튜버,블로거,인플루언서,웹툰,영상편집') WHERE name = '출판·영상·콘텐츠' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '앱개발,웹개발,홈페이지제작,쇼핑몰제작') WHERE name = '정보통신업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '도소매,병행수입,납품') WHERE name = '도소매업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '반찬,밀키트,원두,농산물,수산물') WHERE name = '식품 관련' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '커피,커피숍,음식,치킨,분식,포장마차,제과,디저트가게') WHERE name = '음식점업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '공인중개사,공인중개,중개업,부동산중개,임대업,임대사업자') WHERE name = '부동산업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '위탁생산') WHERE name = '제조업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '미용실,헤어샵,네일샵,메이크업,마사지') WHERE name = '미용업' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '동물병원,병의원') WHERE name = '의료기관' AND CHAR_LENGTH(keywords) < 400;
UPDATE industries SET keywords = CONCAT_WS(',', NULLIF(keywords, ''), '과외방,태권도,음악학원,미술학원') WHERE name = '학원·교습소' AND CHAR_LENGTH(keywords) < 400;
