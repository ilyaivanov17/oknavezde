-- SEO-1: управляемые посадочные страницы. Аддитивная миграция; существующие таблицы не меняет.
CREATE TABLE IF NOT EXISTS seo_pages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(180) NOT NULL,
  page_name VARCHAR(200) NOT NULL,
  h1 VARCHAR(250) NOT NULL,
  seo_title VARCHAR(250) NOT NULL,
  seo_description VARCHAR(320) NOT NULL,
  content MEDIUMTEXT NOT NULL,
  status ENUM('draft','published') NOT NULL DEFAULT 'draft',
  robots ENUM('index, follow','noindex, follow') NOT NULL DEFAULT 'index, follow',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  published_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_seo_pages_slug (slug),
  KEY idx_seo_pages_status_updated (status, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
