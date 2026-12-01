-- Конструктор заказов v1: базовые сущности. Не запускать на production без backup,
-- проверки версии MySQL/MariaDB и сверки существующей схемы.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS wc_projects (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_no VARCHAR(40) DEFAULT NULL,
  title VARCHAR(190) NOT NULL,
  client_name VARCHAR(190) DEFAULT NULL,
  client_phone VARCHAR(40) DEFAULT NULL,
  client_email VARCHAR(190) DEFAULT NULL,
  install_address TEXT DEFAULT NULL,
  status ENUM('draft','calculating','review','published','accepted','closed','archived') NOT NULL DEFAULT 'draft',
  currency CHAR(3) NOT NULL DEFAULT 'RUB',
  staff_notes TEXT DEFAULT NULL,
  created_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_wc_project_no (project_no), KEY idx_wc_projects_status_updated (status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_project_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id BIGINT UNSIGNED NOT NULL,
  item_no INT UNSIGNED NOT NULL,
  product_type ENUM('pvc_window','balcony_block','door','sliding','mosquito_net','sill_flashings') NOT NULL,
  title VARCHAR(190) NOT NULL,
  current_revision_id BIGINT UNSIGNED DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_wc_project_item_no (project_id,item_no), KEY idx_wc_items_project (project_id),
  CONSTRAINT fk_wc_items_project FOREIGN KEY (project_id) REFERENCES wc_projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_item_revisions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id BIGINT UNSIGNED NOT NULL,
  revision_no INT UNSIGNED NOT NULL,
  model_version SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  configuration_json LONGTEXT NOT NULL,
  geometry_json LONGTEXT DEFAULT NULL,
  validation_status ENUM('draft','valid_sketch','review_required','approved') NOT NULL DEFAULT 'draft',
  created_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_wc_item_revision (item_id,revision_no),
  CONSTRAINT fk_wc_revisions_item FOREIGN KEY (item_id) REFERENCES wc_project_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_catalog_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  category VARCHAR(60) NOT NULL,
  sku VARCHAR(100) DEFAULT NULL,
  name VARCHAR(190) NOT NULL,
  system_name VARCHAR(120) DEFAULT NULL,
  supplier_name VARCHAR(190) DEFAULT NULL,
  unit_code VARCHAR(24) NOT NULL,
  purchase_price DECIMAL(14,4) DEFAULT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'RUB',
  valid_from DATE DEFAULT NULL,
  valid_to DATE DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  attributes_json LONGTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_wc_catalog_category_active (category,is_active), KEY idx_wc_catalog_sku (sku)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_calculations (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  revision_id BIGINT UNSIGNED NOT NULL,
  calculation_version VARCHAR(40) NOT NULL,
  status ENUM('estimate_unverified','review_required','approved','published') NOT NULL DEFAULT 'estimate_unverified',
  materials_cost DECIMAL(14,2) DEFAULT NULL,
  operations_cost DECIMAL(14,2) DEFAULT NULL,
  overhead_cost DECIMAL(14,2) DEFAULT NULL,
  total_cost DECIMAL(14,2) DEFAULT NULL,
  markup_amount DECIMAL(14,2) DEFAULT NULL,
  quote_total DECIMAL(14,2) DEFAULT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'RUB',
  input_snapshot_json LONGTEXT NOT NULL,
  result_snapshot_json LONGTEXT NOT NULL,
  created_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_wc_calc_revision (revision_id,created_at),
  CONSTRAINT fk_wc_calc_revision FOREIGN KEY (revision_id) REFERENCES wc_item_revisions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_client_access (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME DEFAULT NULL,
  revoked_at DATETIME DEFAULT NULL,
  created_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_used_at DATETIME DEFAULT NULL,
  PRIMARY KEY (id), UNIQUE KEY uq_wc_client_token_hash (token_hash), KEY idx_wc_client_access_project (project_id),
  CONSTRAINT fk_wc_client_access_project FOREIGN KEY (project_id) REFERENCES wc_projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id BIGINT UNSIGNED DEFAULT NULL,
  actor VARCHAR(190) NOT NULL,
  action VARCHAR(80) NOT NULL,
  entity_type VARCHAR(60) NOT NULL,
  entity_id BIGINT UNSIGNED DEFAULT NULL,
  details_json LONGTEXT DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id), KEY idx_wc_audit_project_time (project_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
