-- 제휴 파트너 이용약관 동의 기록 + 약관 제9조 정산(환불·PG 공제, 익익월 지급)
ALTER TABLE landlords
  ADD COLUMN terms_version VARCHAR(12) NULL AFTER referrer_partner_id,
  ADD COLUMN terms_agreed_at DATETIME NULL AFTER terms_version,
  ADD COLUMN terms_ip VARCHAR(45) NULL AFTER terms_agreed_at;
ALTER TABLE landlord_settlements
  ADD COLUMN refund INT NOT NULL DEFAULT 0 AFTER gross,
  ADD COLUMN pg_fee INT NOT NULL DEFAULT 0 AFTER refund,
  ADD COLUMN net INT NOT NULL DEFAULT 0 AFTER pg_fee,
  ADD COLUMN adjust INT NOT NULL DEFAULT 0 AFTER net,
  ADD COLUMN adjust_note VARCHAR(200) NOT NULL DEFAULT '' AFTER adjust,
  ADD COLUMN pay_date DATE NULL AFTER share;
INSERT IGNORE INTO settings (k, v) VALUES ('landlord_pay_day', '5'), ('partner_terms_body', '');
UPDATE settings SET v = '50' WHERE k = 'landlord_default_share' AND v = '10';
