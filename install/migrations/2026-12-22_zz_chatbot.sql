-- 챗봇: 답변(FAQ)에 찾을 단어·버튼을 추가하고 질문 14개를 늘립니다 (chat_misses 테이블은 schema.sql 로 생김)
SET NAMES utf8mb4;
ALTER TABLE faqs
  ADD COLUMN keywords VARCHAR(500) NOT NULL DEFAULT '' AFTER a,
  ADD COLUMN link_label VARCHAR(40) NOT NULL DEFAULT '' AFTER keywords,
  ADD COLUMN link_url VARCHAR(255) NOT NULL DEFAULT '' AFTER link_label;
UPDATE faqs SET keywords = '불법,합법,위법,괜찮은가,문제없', link_label = '비상주사무실 안내', link_url = '/virtual-office.php' WHERE q = '비상주사무실은 불법 아닌가요?';
UPDATE faqs SET keywords = '가격,요금,비용,얼마,보증금,월세,부가세,할인,싼', link_label = '가격 보기', link_url = '/pricing.php' WHERE q = '비상주사무실 가격은 얼마인가요? 추가 비용이 있나요?';
UPDATE faqs SET keywords = '업종', link_label = '업종 확인하기', link_url = '/industry.php' WHERE q = '제 업종도 비상주사무실로 사업자등록이 되나요?';
UPDATE faqs SET keywords = '사업자없,사업자가없,예비창업,창업전,홈택스,사업자등록신청,사업자등록방법,사업자내기', link_label = '바로 계약', link_url = '/contract/' WHERE q = '사업자가 아직 없는데 계약할 수 있나요?';
UPDATE faqs SET keywords = '반려,거절,환불', link_label = '문의 남기기', link_url = '/inquiry.php?type=general' WHERE q = '사업자등록이 반려되면 환불받을 수 있나요?';
UPDATE faqs SET keywords = '실사,현장확인,방문조사,세무서', link_label = '실사 예약', link_url = '/mypage/inspection.php' WHERE q = '세무서 실사가 나오면 어떻게 하나요?';
UPDATE faqs SET keywords = '우편,우편물,등기우편,택배,소포,알림톡,스캔,착불,받아주,수령', link_label = '내 우편물', link_url = '/mypage/mails.php' WHERE q = '우편물과 등기, 택배는 어떻게 받나요?';
UPDATE faqs SET keywords = '본점,법인등기,본점등기,법인주소', link_label = '법인으로 계약', link_url = '/contract/?type=corp&cycle=year' WHERE q = '법인 본점 주소로도 쓸 수 있나요?';
UPDATE faqs SET keywords = '해지,취소,중도,그만,만료,환불,끝나', link_label = '내 계약', link_url = '/mypage/contracts.php' WHERE q = '계약 기간이 끝나거나 중간에 해지하면 어떻게 되나요?';
INSERT INTO faqs (q, a, keywords, link_label, link_url, featured, sort) VALUES
('비상주사무실이 뭔가요?', '출근하지 않고 사업자등록에 필요한 주소와 우편물 수령만 이용하는 서비스입니다. 일은 집이나 카페 등 원하는 곳에서 하시면 됩니다.', '비상주가뭐,비상주사무실이뭐,비상주란,비상주사무실이란,무슨서비스,뭐하는곳', '비상주사무실 안내', '/virtual-office.php', 0, 10),
('계약은 어떻게 진행되나요? 방문해야 하나요?', '방문 없이 PC나 휴대폰으로 진행합니다. 사업자 유형과 업종, 지점을 고르고 결제한 뒤 전자서명을 하면 계약이 끝납니다.', '계약방법,계약절차,계약어떻게,계약하려,어떻게계약,신청방법,절차,방문해야,방문없이,직접가야,온라인계약,가입방법', '바로 계약', '/contract/', 0, 11),
('결제는 어떤 방법으로 할 수 있나요?', '연간 결제는 카드·간편결제, 계좌이체, 무통장입금(가상계좌) 중에서 고를 수 있습니다. 월간 결제는 등록한 카드로 매달 자동 결제됩니다.', '결제방법,결제수단,어떻게결제,카드,계좌이체,무통장,가상계좌,간편결제,카카오페이,토스,자동결제,월납,결제', '가격 보기', '/pricing.php', 0, 12),
('계약서는 언제 받을 수 있나요?', '전자서명을 마치면 바로 발급됩니다. 마이페이지의 내 계약에서 언제든 다시 열어 내려받을 수 있습니다.', '계약서,임대차,임대차계약서,서류,발급', '내 계약', '/mypage/contracts.php', 0, 13),
('우편물은 얼마 동안 보관해 주나요?', '수령일로부터 30일간 보관합니다. 그 전에 마이페이지에서 스캔이나 착불 발송을 요청해 주세요. 요청이 없으면 이후 폐기될 수 있습니다.', '보관,보관기간,며칠,폐기', '내 우편물', '/mypage/mails.php', 0, 14),
('계약을 연장하려면 어떻게 하나요?', '마이페이지의 내 계약에서 관리 버튼을 누르면 연간 계약은 1년 연장 결제를 할 수 있습니다. 월간 계약은 등록한 카드로 매달 자동으로 이어집니다.', '연장,갱신,재계약,자동갱신', '내 계약', '/mypage/contracts.php', 0, 15),
('상호를 바꾸고 싶어요.', '마이페이지의 내 계약에서 관리 버튼을 누르면 상호명을 바꿀 수 있습니다.', '상호,상호변경,회사이름,회사명,이름변경', '내 계약', '/mypage/contracts.php', 0, 16),
('지점은 어디에 있나요?', '지점 찾기에서 지역별 주소와 가격을 볼 수 있습니다. 여기에 지역 이름을 적어 주셔도 바로 알려 드립니다.', '지점,위치,어디', '지점 찾기', '/branches.php', 0, 17),
('회의실도 쓸 수 있나요?', '회의실이 있는 지점이 따로 있습니다. 지점 찾기에서 지점별로 확인하고, 이용 방법은 문의로 남겨 주세요.', '회의실,미팅,미팅룸', '지점 찾기', '/branches.php', 0, 18),
('매일 출근해서 일할 자리도 있나요?', '공유오피스를 문의해 주세요. 1인석부터 팀 전용 오피스까지 있고, 지점별 좌석과 가격은 상담으로 안내해 드립니다.', '공유오피스,출근,좌석,자리,일할공간,상주', '공유오피스 안내', '/shared-office.php', 0, 19),
('법인설립이나 세무기장, 통신판매업 신고도 맡길 수 있나요?', '네. 법인설립, 세무기장, 상표 등록, 통신판매업 같은 인허가 신고를 대행합니다. 가격은 사업자 서비스에서 볼 수 있습니다.', '법인설립,법인만들,세무기장,기장,세무사,상표,인허가,통신판매업신고,통신판매신고,대행', '사업자 서비스', '/services.php', 0, 20),
('건물에 빈 공간이 있는데 등록할 수 있나요?', '네. 건물주 공간 등록에서 가입하고 공간을 올려 주시면 확인 후 승인해 드립니다. 손님 모집과 계약, 결제는 본사가 합니다.', '건물주,빈공간,공간등록,공실,제휴,임대인', '건물주 공간 등록', '/owner/join.php', 0, 21),
('친구에게 추천하면 혜택이 있나요?', '회원이 되면 추천 링크가 생깁니다. 링크로 들어온 친구는 첫 결제가 할인되고, 추천한 분은 결제 금액의 일부를 받습니다.', '추천,추천인,친구,소개,수수료', '내 추천 링크', '/mypage/referral.php', 0, 22),
('집 주소를 공개하지 않아도 되나요?', '네. 사업자 정보에는 집 주소 대신 계약한 사무실 주소가 올라갑니다.', '집주소,자택,주소노출,주소공개', '비상주사무실 안내', '/virtual-office.php', 0, 23);
INSERT IGNORE INTO settings (k, v) VALUES ('float_bot', '1');
