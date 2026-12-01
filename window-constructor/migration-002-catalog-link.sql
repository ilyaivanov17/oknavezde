-- Этап 3, инкремент 01: связь изделия с существующей позицией price_items.
-- Не копирует каталог и цены; источником остаётся таблица price_items сайта.
-- Применять после migration-001-core.sql на тестовой БД.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS wc_item_catalog_selections (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id BIGINT UNSIGNED NOT NULL,
  source_catalog_id VARCHAR(100) NOT NULL,
  source_category VARCHAR(24) NOT NULL,
  snapshot_json LONGTEXT NOT NULL,
  selected_by VARCHAR(190) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_wc_catalog_selection_item (item_id),
  KEY idx_wc_catalog_selection_source (source_catalog_id),
  CONSTRAINT fk_wc_catalog_selection_item FOREIGN KEY (item_id)
    REFERENCES wc_project_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
