-- Remita Direct Debit + purchase_type (run in phpMyAdmin after selecting your database)

ALTER TABLE ebooks
  ADD COLUMN purchase_type VARCHAR(32) NOT NULL DEFAULT 'one_time' AFTER active,
  ADD COLUMN subscription_interval_days INT UNSIGNED NULL DEFAULT NULL AFTER purchase_type,
  ADD COLUMN subscription_price_kobo INT UNSIGNED NULL DEFAULT NULL AFTER subscription_interval_days,
  ADD COLUMN mandate_duration_days INT UNSIGNED NOT NULL DEFAULT 365 AFTER subscription_price_kobo;

CREATE TABLE IF NOT EXISTS subscriptions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  access_token CHAR(64) NOT NULL,
  ebook_id BIGINT UNSIGNED NOT NULL,
  customer_name VARCHAR(255) NOT NULL,
  customer_email VARCHAR(255) NOT NULL,
  customer_phone VARCHAR(32) NOT NULL DEFAULT '',
  bank_code VARCHAR(16) NOT NULL DEFAULT '',
  bank_name VARCHAR(128) NOT NULL DEFAULT '',
  account_masked VARCHAR(64) NOT NULL DEFAULT '',
  account_encrypted TEXT NULL,
  status VARCHAR(32) NOT NULL DEFAULT 'pending_mandate',
  interval_days INT UNSIGNED NOT NULL DEFAULT 30,
  amount_kobo INT UNSIGNED NOT NULL DEFAULT 0,
  currency CHAR(3) NOT NULL DEFAULT 'NGN',
  remita_mandate_id VARCHAR(64) NULL,
  remita_request_id VARCHAR(64) NULL,
  remita_trans_ref VARCHAR(64) NULL,
  next_billing_at DATETIME NULL,
  current_period_end DATETIME NULL,
  grace_ends_at DATETIME NULL,
  retry_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  title_snapshot VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_sub_access_token (access_token),
  KEY idx_sub_status (status),
  KEY idx_sub_next_billing (next_billing_at),
  KEY idx_sub_email (customer_email),
  KEY idx_sub_ebook (ebook_id),
  CONSTRAINT fk_sub_ebook FOREIGN KEY (ebook_id) REFERENCES ebooks (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscription_debits (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  subscription_id BIGINT UNSIGNED NOT NULL,
  idempotency_key VARCHAR(128) NOT NULL,
  request_id VARCHAR(64) NOT NULL,
  remita_transaction_ref VARCHAR(64) NULL,
  amount_kobo INT UNSIGNED NOT NULL DEFAULT 0,
  attempt_no TINYINT UNSIGNED NOT NULL DEFAULT 1,
  status VARCHAR(32) NOT NULL DEFAULT 'pending',
  period_key VARCHAR(32) NOT NULL DEFAULT '',
  response_snippet TEXT NULL,
  sent_at DATETIME NULL,
  confirmed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uniq_debit_idempotency (idempotency_key),
  UNIQUE KEY uniq_debit_request_id (request_id),
  KEY idx_debit_sub (subscription_id),
  KEY idx_debit_status (status),
  CONSTRAINT fk_debit_sub FOREIGN KEY (subscription_id) REFERENCES subscriptions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE webhook_events
  ADD COLUMN provider VARCHAR(32) NOT NULL DEFAULT 'dodo' AFTER event_type;

INSERT INTO settings (`key`, `value`) VALUES
  ('payments_dodo_enabled', '1'),
  ('payments_remita_enabled', '0'),
  ('remita_env', 'demo'),
  ('remita_debit_include_account', '1'),
  ('remita_webhook_wait_minutes', '20')
ON DUPLICATE KEY UPDATE `key` = `key`;
