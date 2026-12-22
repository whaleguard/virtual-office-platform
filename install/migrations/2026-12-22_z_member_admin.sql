-- 회원 관리 메모 (login_fails 테이블은 schema.sql 의 CREATE TABLE IF NOT EXISTS 로 생김)
ALTER TABLE users ADD COLUMN admin_memo TEXT NULL AFTER last_login_at;
