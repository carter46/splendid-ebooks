-- Dodo Payments integration (Phase 1)
-- Run in phpMyAdmin after selecting your database.

ALTER TABLE ebooks
  ADD COLUMN dodo_product_id VARCHAR(64) NULL AFTER active,
  ADD COLUMN dodo_entitlement_id VARCHAR(64) NULL AFTER dodo_product_id,
  ADD COLUMN dodo_sync_status VARCHAR(32) NOT NULL DEFAULT 'not_synced' AFTER dodo_entitlement_id,
  ADD COLUMN dodo_sync_error TEXT NULL AFTER dodo_sync_status,
  ADD COLUMN dodo_synced_at TIMESTAMP NULL DEFAULT NULL AFTER dodo_sync_error;

ALTER TABLE orders
  ADD COLUMN payment_provider VARCHAR(32) NOT NULL DEFAULT 'legacy' AFTER status,
  ADD COLUMN dodo_checkout_session_id VARCHAR(64) NULL AFTER payment_provider,
  ADD COLUMN dodo_checkout_url TEXT NULL AFTER dodo_checkout_session_id,
  ADD COLUMN dodo_payment_id VARCHAR(64) NULL AFTER dodo_checkout_url,
  ADD COLUMN dodo_customer_id VARCHAR(64) NULL AFTER dodo_payment_id;

ALTER TABLE order_items
  ADD COLUMN dodo_grant_id VARCHAR(64) NULL AFTER qty;

CREATE TABLE IF NOT EXISTS webhook_events (
  event_id VARCHAR(128) NOT NULL,
  event_type VARCHAR(64) NOT NULL,
  processed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (event_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
