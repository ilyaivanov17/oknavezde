-- ============================================================
-- ОкнаВезде — аддитивная миграция R9: опции расчёта окна.
-- Идемпотентно: создаёт таблицу pricing_options и вставляет
-- стартовые значения наценок. Значения редактируются в админке
-- (/admin/prices) и являются настраиваемыми, а не финальными.
-- Не изменяет существующие таблицы и данные.
-- ============================================================

CREATE TABLE IF NOT EXISTS pricing_options (
  id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
  glass_double_surcharge DECIMAL(10,2) NOT NULL DEFAULT 800.00,
  lamination_one_surcharge DECIMAL(10,2) NOT NULL DEFAULT 2100.00,
  lamination_two_surcharge DECIMAL(10,2) NOT NULL DEFAULT 3900.00,
  sash_factor_one DECIMAL(5,3) NOT NULL DEFAULT 0.850,
  sash_factor_two DECIMAL(5,3) NOT NULL DEFAULT 1.000,
  sash_factor_three DECIMAL(5,3) NOT NULL DEFAULT 1.150,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO pricing_options (id, glass_double_surcharge, lamination_one_surcharge, lamination_two_surcharge, sash_factor_one, sash_factor_two, sash_factor_three)
VALUES (1, 800.00, 2100.00, 3900.00, 0.850, 1.000, 1.150)
ON DUPLICATE KEY UPDATE id = id;

-- ============================================================
-- Основа модуля РЕАЛЬНЫХ отзывов. Отзывы не генерируются —
-- публикуются только после модерации (status = published).
-- Интерфейс админки и публичный вывод — в следующем релизе.
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  author_name VARCHAR(80) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL DEFAULT 5,
  text TEXT NOT NULL,
  status ENUM('pending','published','hidden') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reviews_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
