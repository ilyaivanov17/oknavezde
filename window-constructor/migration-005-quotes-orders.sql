-- Stage 5: immutable quote snapshots and client-safe access links.
-- Apply after migrations 001-004. Back up the database first.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS wc_quotes (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id BIGINT UNSIGNED NOT NULL,
  quote_no VARCHAR(60) NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  status ENUM('draft','published','accepted','rejected','expired','cancelled') NOT NULL DEFAULT 'draft',
  currency CHAR(3) NOT NULL DEFAULT 'RUB',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
  discount_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  valid_until DATE DEFAULT NULL,
  client_message TEXT DEFAULT NULL,
  snapshot_json LONGTEXT NOT NULL,
  created_by VARCHAR(190) NOT NULL,
  published_by VARCHAR(190) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  published_at DATETIME DEFAULT NULL,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wc_quote_no (quote_no),
  UNIQUE KEY uq_wc_quote_project_version (project_id, version_no),
  KEY idx_wc_quote_project_status (project_id, status, created_at),
  CONSTRAINT fk_wc_quote_project FOREIGN KEY (project_id) REFERENCES wc_projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_quote_lines (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id BIGINT UNSIGNED NOT NULL,
  item_id BIGINT UNSIGNED NOT NULL,
  revision_id BIGINT UNSIGNED NOT NULL,
  calculation_id BIGINT UNSIGNED NOT NULL,
  line_no INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  snapshot_json LONGTEXT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wc_quote_line_no (quote_id, line_no),
  KEY idx_wc_quote_line_item (item_id),
  CONSTRAINT fk_wc_quote_line_quote FOREIGN KEY (quote_id) REFERENCES wc_quotes(id) ON DELETE CASCADE,
  CONSTRAINT fk_wc_quote_line_item FOREIGN KEY (item_id) REFERENCES wc_project_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_wc_quote_line_revision FOREIGN KEY (revision_id) REFERENCES wc_item_revisions(id) ON DELETE RESTRICT,
  CONSTRAINT fk_wc_quote_line_calculation FOREIGN KEY (calculation_id) REFERENCES wc_calculations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_quote_access (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME DEFAULT NULL,
  revoked_at DATETIME DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wc_quote_access_token (token_hash),
  KEY idx_wc_quote_access_quote (quote_id, revoked_at),
  CONSTRAINT fk_wc_quote_access_quote FOREIGN KEY (quote_id) REFERENCES wc_quotes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
