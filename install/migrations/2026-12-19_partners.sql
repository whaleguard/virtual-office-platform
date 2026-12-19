-- 이미 설치된 서버에 지사(가맹) 기능을 추가할 때 한 번 실행하세요.
-- (새로 설치하는 경우 schema.sql 에 이미 포함되어 있어 필요 없습니다)
ALTER TABLE users MODIFY role ENUM('user','admin','staff','partner') NOT NULL DEFAULT 'user';
ALTER TABLE users ADD COLUMN partner_id INT UNSIGNED NULL AFTER role;
ALTER TABLE branches ADD COLUMN partner_id INT UNSIGNED NULL AFTER is_direct;
-- 이어서 schema.sql 맨 아래 partner_applications · partners · partner_settlements · partner_settlement_items 의 CREATE TABLE 문을 실행하세요.
