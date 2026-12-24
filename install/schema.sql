-- 비상주사무실 플랫폼 스키마 (MySQL 5.7+ / MariaDB 10.3+)
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  name VARCHAR(60) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  marketing_agree TINYINT(1) NOT NULL DEFAULT 0,
  role ENUM('user','admin','staff','partner','landlord') NOT NULL DEFAULT 'user',
  partner_id INT UNSIGNED NULL,
  landlord_id INT UNSIGNED NULL,
  ref_code VARCHAR(16) NOT NULL UNIQUE,
  referred_by INT UNSIGNED NULL,
  referred_at DATETIME NULL,
  provider VARCHAR(20) NULL,
  provider_id VARCHAR(100) NULL,
  status ENUM('active','blocked','withdrawn') NOT NULL DEFAULT 'active',
  last_login_at DATETIME NULL,
  admin_memo TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_provider (provider, provider_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS branches (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  region VARCHAR(10) NOT NULL,
  name VARCHAR(80) NOT NULL,
  address VARCHAR(200) NOT NULL,
  address_detail VARCHAR(100) NOT NULL DEFAULT '',
  lat DECIMAL(10,7) NULL,
  lng DECIMAL(10,7) NULL,
  is_direct TINYINT(1) NOT NULL DEFAULT 0,
  partner_id INT UNSIGNED NULL,
  landlord_id INT UNSIGNED NULL,
  capacity INT UNSIGNED NULL,
  review_status ENUM('approved','pending','rejected') NOT NULL DEFAULT 'approved',
  review_note VARCHAR(255) NOT NULL DEFAULT '',
  ownership_file VARCHAR(255) NULL,
  has_meeting_room TINYINT(1) NOT NULL DEFAULT 0,
  price_personal_year INT UNSIGNED NOT NULL DEFAULT 240000,
  price_corp_year INT UNSIGNED NOT NULL DEFAULT 396000,
  price_personal_month INT UNSIGNED NOT NULL DEFAULT 40000,
  price_corp_month INT UNSIGNED NOT NULL DEFAULT 55000,
  room_prefix VARCHAR(10) NOT NULL DEFAULT '',
  room_seq INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(255) NULL,
  description TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  accept_contracts TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_region (region, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS industries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  example VARCHAR(200) NOT NULL DEFAULT '',
  keywords VARCHAR(500) NOT NULL DEFAULT '',
  level ENUM('ok','check','no') NOT NULL DEFAULT 'ok',
  note VARCHAR(255) NOT NULL DEFAULT '',
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contracts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  doc_no VARCHAR(30) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  room_no VARCHAR(20) NOT NULL DEFAULT '',
  biz_type ENUM('personal','corp') NOT NULL,
  industries VARCHAR(255) NOT NULL DEFAULT '',
  company_name VARCHAR(100) NOT NULL DEFAULT '',
  ceo_name VARCHAR(60) NOT NULL DEFAULT '',
  ceo_phone VARCHAR(30) NOT NULL DEFAULT '',
  ceo_birth VARCHAR(10) NOT NULL DEFAULT '',
  ceo_address VARCHAR(255) NOT NULL DEFAULT '',
  cycle ENUM('month','year') NOT NULL DEFAULT 'year',
  amount INT UNSIGNED NOT NULL,
  discount INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','paid','active','ended','cancelled','refunded') NOT NULL DEFAULT 'pending',
  start_date DATE NULL,
  end_date DATE NULL,
  next_billing_date DATE NULL,
  billing_key VARCHAR(200) NULL,
  customer_key VARCHAR(64) NULL,
  auto_renew TINYINT(1) NOT NULL DEFAULT 1,
  signed_at DATETIME NULL,
  sign_name VARCHAR(60) NULL,
  sign_image MEDIUMTEXT NULL,
  sign_ip VARCHAR(45) NULL,
  sign_hash CHAR(64) NULL,
  doc_html MEDIUMTEXT NULL,
  renew_fails INT UNSIGNED NOT NULL DEFAULT 0,
  renew_failed_at DATE NULL,
  cancel_reason VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id),
  KEY idx_branch (branch_id),
  KEY idx_status (status, next_billing_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(64) NOT NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  contract_id INT UNSIGNED NULL,
  service_order_id INT UNSIGNED NULL,
  order_name VARCHAR(150) NOT NULL,
  amount INT UNSIGNED NOT NULL,
  method VARCHAR(30) NULL,
  status ENUM('ready','waiting_deposit','done','cancelled','failed','refunded') NOT NULL DEFAULT 'ready',
  payment_key VARCHAR(200) NULL,
  receipt_url VARCHAR(500) NULL,
  vbank_info VARCHAR(500) NULL,
  refunded_amount INT UNSIGNED NOT NULL DEFAULT 0,
  buyer_name VARCHAR(60) NOT NULL DEFAULT '',
  paid_at DATETIME NULL,
  raw MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id),
  KEY idx_contract (contract_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mails (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contract_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  sender VARCHAR(120) NOT NULL DEFAULT '',
  mail_type ENUM('normal','registered','parcel') NOT NULL DEFAULT 'normal',
  photo VARCHAR(255) NULL,
  scan_file VARCHAR(255) NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  request ENUM('none','scan','forward','discard') NOT NULL DEFAULT 'none',
  request_status ENUM('none','requested','done') NOT NULL DEFAULT 'none',
  forward_address VARCHAR(255) NULL,
  memo VARCHAR(255) NULL,
  notified_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inspections (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  contract_id INT UNSIGNED NOT NULL,
  visit_date DATE NOT NULL,
  visit_time VARCHAR(10) NOT NULL,
  tax_office VARCHAR(80) NOT NULL DEFAULT '',
  officer VARCHAR(60) NOT NULL DEFAULT '',
  memo VARCHAR(500) NOT NULL DEFAULT '',
  status ENUM('requested','confirmed','done','cancelled') NOT NULL DEFAULT 'requested',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_date (visit_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS services (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  summary VARCHAR(255) NOT NULL DEFAULT '',
  body TEXT NULL,
  price INT UNSIGNED NOT NULL DEFAULT 0,
  price_note VARCHAR(100) NOT NULL DEFAULT '',
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS service_orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  payment_order_id VARCHAR(64) NULL,
  amount INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','paid','in_progress','done','cancelled') NOT NULL DEFAULT 'pending',
  form_data TEXT NULL,
  admin_memo VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS affiliates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  logo VARCHAR(255) NULL,
  summary VARCHAR(200) NOT NULL DEFAULT '',
  benefit VARCHAR(200) NOT NULL DEFAULT '',
  body TEXT NULL,
  coupon_code VARCHAR(60) NULL,
  url VARCHAR(500) NULL,
  status ENUM('active','soon','hidden') NOT NULL DEFAULT 'active',
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS referral_rewards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  referrer_id INT UNSIGNED NOT NULL,
  referee_id INT UNSIGNED NOT NULL,
  payment_id INT UNSIGNED NOT NULL UNIQUE,
  pay_amount INT UNSIGNED NOT NULL,
  reward INT UNSIGNED NOT NULL,
  pay_month CHAR(7) NOT NULL,
  status ENUM('scheduled','carried','paid','cancelled') NOT NULL DEFAULT 'scheduled',
  reason VARCHAR(200) NOT NULL DEFAULT '',
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_referrer (referrer_id, pay_month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS payout_accounts (
  user_id INT UNSIGNED PRIMARY KEY,
  bank VARCHAR(40) NOT NULL,
  holder VARCHAR(60) NOT NULL,
  account_masked VARCHAR(40) NOT NULL,
  account_enc VARCHAR(500) NOT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  month CHAR(7) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  url VARCHAR(500) NOT NULL,
  status ENUM('pending','approved','rejected','paid') NOT NULL DEFAULT 'pending',
  reason VARCHAR(255) NOT NULL DEFAULT '',
  reward INT UNSIGNED NOT NULL DEFAULT 5000,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_phone_month (phone, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS guides (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  month CHAR(7) NOT NULL,
  title VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bizreg_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  contract_id INT UNSIGNED NOT NULL,
  kind ENUM('new','move') NOT NULL,
  data TEXT NULL,
  status ENUM('draft','submitted','done') NOT NULL DEFAULT 'draft',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS quotes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  quote_no VARCHAR(30) NOT NULL,
  client_name VARCHAR(100) NOT NULL,
  client_contact VARCHAR(100) NOT NULL DEFAULT '',
  title VARCHAR(150) NOT NULL DEFAULT '',
  items MEDIUMTEXT NOT NULL,
  supply INT UNSIGNED NOT NULL DEFAULT 0,
  vat INT UNSIGNED NOT NULL DEFAULT 0,
  total INT UNSIGNED NOT NULL DEFAULT 0,
  vat_mode ENUM('separate','included','none') NOT NULL DEFAULT 'separate',
  valid_days INT NOT NULL DEFAULT 30,
  memo TEXT NULL,
  share_token CHAR(32) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gov_prefs (
  user_id INT UNSIGNED PRIMARY KEY,
  licenses VARCHAR(500) NOT NULL DEFAULT '',
  regions VARCHAR(300) NOT NULL DEFAULT '',
  revenue VARCHAR(30) NOT NULL DEFAULT '',
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS gov_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kind ENUM('bid','subsidy') NOT NULL,
  ext_id VARCHAR(80) NOT NULL,
  title VARCHAR(300) NOT NULL,
  org VARCHAR(150) NOT NULL DEFAULT '',
  region VARCHAR(50) NOT NULL DEFAULT '',
  category VARCHAR(100) NOT NULL DEFAULT '',
  amount BIGINT UNSIGNED NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  url VARCHAR(600) NOT NULL DEFAULT '',
  fetched_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ext (kind, ext_id),
  KEY idx_kind_end (kind, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('blog','resource','template','notice') NOT NULL DEFAULT 'blog',
  title VARCHAR(200) NOT NULL,
  slug VARCHAR(200) NOT NULL UNIQUE,
  summary VARCHAR(300) NOT NULL DEFAULT '',
  body MEDIUMTEXT NOT NULL,
  thumb VARCHAR(255) NULL,
  attachment VARCHAR(255) NULL,
  published TINYINT(1) NOT NULL DEFAULT 1,
  views INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_type (type, published)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS faqs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  q VARCHAR(255) NOT NULL,
  a TEXT NOT NULL,
  keywords VARCHAR(500) NOT NULL DEFAULT '',
  link_label VARCHAR(40) NOT NULL DEFAULT '',
  link_url VARCHAR(255) NOT NULL DEFAULT '',
  featured TINYINT(1) NOT NULL DEFAULT 0,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company VARCHAR(80) NOT NULL,
  person VARCHAR(60) NOT NULL,
  industry VARCHAR(60) NOT NULL DEFAULT '',
  body VARCHAR(500) NOT NULL,
  photo VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS inquiries (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('industry','enterprise','partnership','general') NOT NULL DEFAULT 'general',
  user_id INT UNSIGNED NULL,
  name VARCHAR(60) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  status ENUM('new','in_progress','done') NOT NULL DEFAULT 'new',
  admin_memo VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(60) PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notifications_log (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NULL,
  channel VARCHAR(20) NOT NULL,
  template VARCHAR(40) NOT NULL,
  target VARCHAR(100) NOT NULL,
  payload TEXT NULL,
  result VARCHAR(500) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
  token CHAR(64) PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  expires_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cart_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  service_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_service (user_id, service_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE IF NOT EXISTS mail_scans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  photo VARCHAR(255) NOT NULL,
  status ENUM('pending','registered','skipped','archived') NOT NULL DEFAULT 'pending',
  contract_id INT UNSIGNED NULL,
  sender VARCHAR(120) NOT NULL DEFAULT '',
  mail_type ENUM('normal','registered','parcel') NOT NULL DEFAULT 'normal',
  ai_recipient VARCHAR(160) NOT NULL DEFAULT '',
  ai_confidence ENUM('high','medium','low','none') NOT NULL DEFAULT 'none',
  ai_note VARCHAR(255) NOT NULL DEFAULT '',
  mail_id INT UNSIGNED NULL,
  archive_state VARCHAR(20) NOT NULL DEFAULT '',
  handled_at DATETIME NULL,
  landlord_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 지사(가맹) : 가입 신청 → 승인 → 지사 계약 서명 → 지점 공개 → 월 정산
CREATE TABLE IF NOT EXISTS partner_applications (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_name VARCHAR(100) NOT NULL,
  ceo_name VARCHAR(60) NOT NULL,
  biz_no VARCHAR(20) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NOT NULL,
  region VARCHAR(10) NOT NULL,
  space_address VARCHAR(200) NOT NULL,
  space_detail VARCHAR(100) NOT NULL DEFAULT '',
  space_type ENUM('owned','lease','sublease') NOT NULL DEFAULT 'lease',
  room_count INT UNSIGNED NOT NULL DEFAULT 0,
  has_meeting_room TINYINT(1) NOT NULL DEFAULT 0,
  biz_file VARCHAR(255) NULL,
  lease_file VARCHAR(255) NULL,
  message TEXT NULL,
  status ENUM('new','reviewing','approved','rejected') NOT NULL DEFAULT 'new',
  admin_memo VARCHAR(500) NOT NULL DEFAULT '',
  reject_reason VARCHAR(255) NOT NULL DEFAULT '',
  partner_id INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partners (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(10) NOT NULL UNIQUE,
  company_name VARCHAR(100) NOT NULL,
  ceo_name VARCHAR(60) NOT NULL,
  biz_no VARCHAR(20) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  fee_rate DECIMAL(5,2) NOT NULL DEFAULT 30.00,
  start_date DATE NULL,
  end_date DATE NULL,
  status ENUM('pending_sign','active','suspended','ended') NOT NULL DEFAULT 'pending_sign',
  signed_at DATETIME NULL,
  sign_name VARCHAR(60) NULL,
  sign_ip VARCHAR(45) NULL,
  sign_hash CHAR(64) NULL,
  bank VARCHAR(40) NOT NULL DEFAULT '',
  holder VARCHAR(60) NOT NULL DEFAULT '',
  account_masked VARCHAR(40) NOT NULL DEFAULT '',
  account_enc VARCHAR(255) NULL,
  memo VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partner_settlements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  partner_id INT UNSIGNED NOT NULL,
  month CHAR(7) NOT NULL,
  pay_count INT UNSIGNED NOT NULL DEFAULT 0,
  gross INT NOT NULL DEFAULT 0,
  pg_fee INT NOT NULL DEFAULT 0,
  hq_fee INT NOT NULL DEFAULT 0,
  adjust INT NOT NULL DEFAULT 0,
  adjust_note VARCHAR(255) NOT NULL DEFAULT '',
  payout INT NOT NULL DEFAULT 0,
  fee_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  pg_rate DECIMAL(5,2) NOT NULL DEFAULT 0,
  status ENUM('draft','confirmed','transferred') NOT NULL DEFAULT 'draft',
  invoice_received TINYINT(1) NOT NULL DEFAULT 0,
  confirmed_at DATETIME NULL,
  transferred_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_partner_month (partner_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS partner_settlement_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  settlement_id INT UNSIGNED NOT NULL,
  payment_id INT UNSIGNED NOT NULL UNIQUE,
  contract_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  amount INT NOT NULL,
  pg_fee INT NOT NULL,
  hq_fee INT NOT NULL,
  payout INT NOT NULL,
  KEY idx_settlement (settlement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 건물주 : 주소지 사용 승낙서 전자서명(지점별) · 건물주 화면 · 월 정산
CREATE TABLE IF NOT EXISTS landlords (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(60) NOT NULL,
  company_name VARCHAR(100) NOT NULL DEFAULT '',
  biz_no VARCHAR(20) NOT NULL DEFAULT '',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL DEFAULT '',
  share_type ENUM('none','percent','fixed') NOT NULL DEFAULT 'percent',
  share_value INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','active','ended') NOT NULL DEFAULT 'active',
  referrer_partner_id INT UNSIGNED NULL,
  terms_version VARCHAR(12) NULL,
  terms_agreed_at DATETIME NULL,
  terms_ip VARCHAR(45) NULL,
  bank VARCHAR(40) NOT NULL DEFAULT '',
  holder VARCHAR(60) NOT NULL DEFAULT '',
  account_masked VARCHAR(40) NOT NULL DEFAULT '',
  account_enc VARCHAR(255) NULL,
  memo VARCHAR(500) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 고객 계약마다 건물주 주소지 사용 승낙 서명 (서명 링크는 토큰, 로그인 없이 열림)
CREATE TABLE IF NOT EXISTS landlord_tenant_signs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  contract_id INT UNSIGNED NOT NULL UNIQUE,
  landlord_id INT UNSIGNED NOT NULL,
  branch_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  status ENUM('pending','signed') NOT NULL DEFAULT 'pending',
  signed_at DATETIME NULL,
  sign_name VARCHAR(60) NULL,
  sign_image MEDIUMTEXT NULL,
  sign_ip VARCHAR(45) NULL,
  sign_hash CHAR(64) NULL,
  notified_at DATETIME NULL,
  reminded_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_landlord (landlord_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS landlord_settlements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  landlord_id INT UNSIGNED NOT NULL,
  month CHAR(7) NOT NULL,
  pay_count INT UNSIGNED NOT NULL DEFAULT 0,
  gross INT NOT NULL DEFAULT 0,
  refund INT NOT NULL DEFAULT 0,
  pg_fee INT NOT NULL DEFAULT 0,
  net INT NOT NULL DEFAULT 0,
  adjust INT NOT NULL DEFAULT 0,
  adjust_note VARCHAR(200) NOT NULL DEFAULT '',
  share INT NOT NULL DEFAULT 0,
  pay_date DATE NULL,
  basis VARCHAR(60) NOT NULL DEFAULT '',
  status ENUM('draft','confirmed','transferred') NOT NULL DEFAULT 'draft',
  confirmed_at DATETIME NULL,
  transferred_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_landlord_month (landlord_id, month)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 로그인 실패 기록 (주소·계정별 시도 제한)
CREATE TABLE IF NOT EXISTS login_fails (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_ip (ip, created_at),
  KEY idx_email (email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 챗봇이 답을 못 찾은 질문 (관리자 › 챗봇 질문)
CREATE TABLE IF NOT EXISTS chat_misses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  q VARCHAR(255) NOT NULL,
  qkey VARCHAR(190) NOT NULL,
  hits INT UNSIGNED NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_qkey (qkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
