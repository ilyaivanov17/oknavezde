-- Stage 4 / increment 02: сохраняемые предварительные ведомости по геометрии.
-- Выполнять после migration-001-core.sql и migration-002-catalog-link.sql.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS wc_material_takeoffs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  revision_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 1,
  calculation_version VARCHAR(40) NOT NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'geometry_takeoff_unverified',
  input_snapshot_json LONGTEXT NOT NULL,
  result_snapshot_json LONGTEXT NOT NULL,
  created_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wc_takeoff_revision_created (revision_id, created_at, id),
  CONSTRAINT fk_wc_takeoff_revision FOREIGN KEY (revision_id) REFERENCES wc_item_revisions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
