-- Timeweb Shared: additive security migration for existing installations.
-- Select the correct application database in phpMyAdmin before importing.
-- This migration does not rewrite existing lead rows or remove any data.

CREATE TABLE IF NOT EXISTS api_rate_limits (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fingerprint CHAR(64) NOT NULL,
  bucket VARCHAR(24) NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX idx_rate_fingerprint(fingerprint,bucket,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add consent version to leads if it is not present.
SET @has_column := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leads'
    AND COLUMN_NAME = 'consent_version'
);
SET @ddl := IF(
  @has_column = 0,
  'ALTER TABLE leads ADD COLUMN consent_version VARCHAR(40) NULL AFTER estimate_json',
  'SELECT ''consent_version already exists'' AS info'
);
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Add consent timestamp independently so partial previous runs are recoverable.
SET @has_column := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leads'
    AND COLUMN_NAME = 'consent_at'
);
SET @ddl := IF(
  @has_column = 0,
  'ALTER TABLE leads ADD COLUMN consent_at TIMESTAMP NULL DEFAULT NULL AFTER consent_version',
  'SELECT ''consent_at already exists'' AS info'
);
PREPARE migration_stmt FROM @ddl;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

-- Read-only verification after import.
SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE
FROM information_schema.COLUMNS
WHERE TABLE_SCHEMA = DATABASE()
  AND TABLE_NAME = 'leads'
  AND COLUMN_NAME IN ('consent_version', 'consent_at')
ORDER BY COLUMN_NAME;
