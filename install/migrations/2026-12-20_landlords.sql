-- 이미 설치된 서버에 건물주 기능을 추가할 때 한 번 실행하세요. (새 설치는 schema.sql 에 포함)
ALTER TABLE users MODIFY role ENUM('user','admin','staff','partner','landlord') NOT NULL DEFAULT 'user';
ALTER TABLE users ADD COLUMN landlord_id INT UNSIGNED NULL AFTER partner_id;
ALTER TABLE branches ADD COLUMN landlord_id INT UNSIGNED NULL AFTER partner_id, ADD COLUMN capacity INT UNSIGNED NULL AFTER landlord_id;
-- 이어서 schema.sql 맨 아래 landlords · landlord_tenant_signs · landlord_settlements 의 CREATE TABLE 문을 실행하세요.
