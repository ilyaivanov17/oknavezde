-- ОкнаВезде R10 / этап 6: описания и визуальные материалы карточек товаров
-- Аддитивная миграция. Цены и расчётные таблицы не изменяются.
CREATE TABLE IF NOT EXISTS product_content (
  product_id VARCHAR(100) PRIMARY KEY,
  short_description VARCHAR(500) NOT NULL DEFAULT '',
  image_url VARCHAR(500) NOT NULL DEFAULT '',
  features TEXT NOT NULL,
  advantages TEXT NOT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_product_content_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
