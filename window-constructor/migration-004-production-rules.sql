-- Stage 4 / increment 03: registry of sourced production rules. No default numeric rules are inserted.
-- Run after migration-001-core.sql, migration-002-catalog-link.sql and migration-003-material-takeoffs.sql.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS wc_production_rule_sets (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  catalog_item_id VARCHAR(100) NOT NULL,
  version_no INT UNSIGNED NOT NULL,
  status ENUM('draft','active','archived') NOT NULL DEFAULT 'draft',
  source_reference VARCHAR(500) NOT NULL,
  source_revision VARCHAR(120) NULL,
  profile_rules_json LONGTEXT NOT NULL,
  glazing_rules_json LONGTEXT NOT NULL,
  hardware_rules_json LONGTEXT NOT NULL,
  notes TEXT NULL,
  created_by VARCHAR(190) NOT NULL,
  approved_by VARCHAR(190) NULL,
  approved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wc_rule_catalog_version (catalog_item_id, version_no),
  KEY idx_wc_rule_catalog_status (catalog_item_id, status, version_no),
  CONSTRAINT fk_wc_rule_catalog_item FOREIGN KEY (catalog_item_id) REFERENCES price_items(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wc_production_rule_audit (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  rule_set_id BIGINT UNSIGNED NOT NULL,
  action VARCHAR(40) NOT NULL,
  actor VARCHAR(190) NOT NULL,
  details_json LONGTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wc_rule_audit_set_created (rule_set_id, created_at),
  CONSTRAINT fk_wc_rule_audit_set FOREIGN KEY (rule_set_id) REFERENCES wc_production_rule_sets(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
