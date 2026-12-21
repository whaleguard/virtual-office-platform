-- 건물주 직접 가입(공간 등록·승인) · 고객별 건물주 서명 · 건물주 우편물 사진 등록
-- 2026-12-20 마이그레이션을 이미 실행한 서버에서 한 번 실행하세요. (새 설치는 schema.sql 에 포함)
ALTER TABLE branches ADD COLUMN review_status ENUM('approved','pending','rejected') NOT NULL DEFAULT 'approved' AFTER capacity,
  ADD COLUMN review_note VARCHAR(255) NOT NULL DEFAULT '' AFTER review_status, ADD COLUMN ownership_file VARCHAR(255) NULL AFTER review_note;
ALTER TABLE landlords MODIFY status ENUM('pending','active','ended') NOT NULL DEFAULT 'active', ADD COLUMN referrer_partner_id INT UNSIGNED NULL AFTER status;
ALTER TABLE mail_scans ADD COLUMN landlord_id INT UNSIGNED NULL AFTER mail_id;
DROP TABLE IF EXISTS landlord_consents;
-- 이어서 schema.sql 의 landlord_tenant_signs CREATE TABLE 문을 실행하세요.
