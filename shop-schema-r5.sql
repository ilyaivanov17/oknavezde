-- ============================================================
-- ОкнаВезде — аддитивная миграция R5: фиксация согласия (152-ФЗ)
-- Безопасно запускать повторно: каждая операция проверяет
-- наличие колонок через information_schema и пропускается,
-- если они уже добавлены.
-- Не изменяет существующие данные и не удаляет ничего.
-- Перед запуском сделайте резервную копию БД.
-- ============================================================

-- 1. shop_orders: версия текста согласия и момент согласия.
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'shop_orders'
    AND COLUMN_NAME = 'consent_version'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE shop_orders
     ADD COLUMN consent_version VARCHAR(40) NULL AFTER customer_comment,
     ADD COLUMN consent_at TIMESTAMP NULL DEFAULT NULL AFTER consent_version',
  'SELECT ''R5: shop_orders consent columns already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;

-- 2. leads: те же колонки для заявок с главной страницы.
SET @r5_exists := (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'leads'
    AND COLUMN_NAME = 'consent_version'
);
SET @r5_ddl := IF(
  @r5_exists = 0,
  'ALTER TABLE leads
     ADD COLUMN consent_version VARCHAR(40) NULL AFTER estimate,
     ADD COLUMN consent_at TIMESTAMP NULL DEFAULT NULL AFTER consent_version',
  'SELECT ''R5: leads consent columns already present'' AS info'
);
PREPARE r5_stmt FROM @r5_ddl;
EXECUTE r5_stmt;
DEALLOCATE PREPARE r5_stmt;
