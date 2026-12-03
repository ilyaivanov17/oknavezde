-- ============================================================
-- ОкнаВезде — аддитивная миграция R5: версия текста согласия и время фиксации
-- Каждая колонка проверяется отдельно: повторный запуск безопасен,
-- в том числе если предыдущий запуск остановился посередине.
-- Не изменяет и не удаляет существующие данные.
-- Требует предварительно созданные таблицы shop_orders и leads.
-- Перед запуском сделайте резервную копию БД.
-- ============================================================

-- 1. shop_orders.consent_version
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shop_orders'
    AND COLUMN_NAME = 'consent_version'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE shop_orders ADD COLUMN consent_version VARCHAR(40) NULL AFTER customer_comment',
  'SELECT ''R5: shop_orders.consent_version already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;

-- 2. shop_orders.consent_at
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shop_orders'
    AND COLUMN_NAME = 'consent_at'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE shop_orders ADD COLUMN consent_at TIMESTAMP NULL DEFAULT NULL AFTER consent_version',
  'SELECT ''R5: shop_orders.consent_at already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;

-- 3. leads.consent_version
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leads'
    AND COLUMN_NAME = 'consent_version'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE leads ADD COLUMN consent_version VARCHAR(40) NULL AFTER estimate',
  'SELECT ''R5: leads.consent_version already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;

-- 4. leads.consent_at
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leads'
    AND COLUMN_NAME = 'consent_at'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE leads ADD COLUMN consent_at TIMESTAMP NULL DEFAULT NULL AFTER consent_version',
  'SELECT ''R5: leads.consent_at already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;
