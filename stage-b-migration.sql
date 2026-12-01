-- ОкнаВезде / Stage B / additive migration v1
-- MySQL 8.4. Создаёт ТОЛЬКО новые таблицы. Существующие таблицы не меняет.
-- Не содержит INSERT/UPDATE/DELETE/REPLACE/DROP/TRUNCATE.
-- Перед запуском обязательно выполнить STAGE-B-PRECHECK.sql и сверить результат.
-- Если хотя бы одна таблица с префиксом content_ или именем из списка уже есть,
-- не запускать вслепую: сначала проверить SHOW CREATE TABLE и состояние данных.

CREATE TABLE IF NOT EXISTS content_experts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  display_name VARCHAR(160) NOT NULL,
  role_title VARCHAR(160) DEFAULT NULL,
  biography TEXT DEFAULT NULL,
  credentials TEXT DEFAULT NULL,
  evidence_url VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_content_experts_active_name (is_active, display_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_post_editorial (
  post_id BIGINT UNSIGNED NOT NULL,
  author_name VARCHAR(160) DEFAULT NULL,
  reviewer_expert_id BIGINT UNSIGNED DEFAULT NULL,
  fact_checked_at DATE DEFAULT NULL,
  cover_alt VARCHAR(250) DEFAULT NULL,
  reading_time_minutes SMALLINT UNSIGNED DEFAULT NULL,
  editorial_status ENUM('draft','in_review','approved','published','rejected') NOT NULL DEFAULT 'draft',
  sources_json JSON DEFAULT NULL,
  faq_json JSON DEFAULT NULL,
  related_product_ids_json JSON DEFAULT NULL,
  related_services_json JSON DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (post_id),
  KEY idx_blog_editorial_status (editorial_status, updated_at),
  KEY idx_blog_editorial_reviewer (reviewer_expert_id),
  CONSTRAINT fk_okb_blog_editorial_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_okb_blog_editorial_expert FOREIGN KEY (reviewer_expert_id) REFERENCES content_experts(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_content_details (
  product_id VARCHAR(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  full_description MEDIUMTEXT DEFAULT NULL,
  applications TEXT DEFAULT NULL,
  limitations TEXT DEFAULT NULL,
  package_contents TEXT DEFAULT NULL,
  image_alt VARCHAR(250) DEFAULT NULL,
  seo_title VARCHAR(250) DEFAULT NULL,
  seo_description VARCHAR(320) DEFAULT NULL,
  author_name VARCHAR(160) DEFAULT NULL,
  reviewer_expert_id BIGINT UNSIGNED DEFAULT NULL,
  fact_checked_at DATE DEFAULT NULL,
  editorial_status ENUM('draft','in_review','approved','published','rejected') NOT NULL DEFAULT 'draft',
  sources_json JSON DEFAULT NULL,
  faq_json JSON DEFAULT NULL,
  documents_json JSON DEFAULT NULL,
  related_product_ids_json JSON DEFAULT NULL,
  related_services_json JSON DEFAULT NULL,
  reviewed_at DATETIME DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (product_id),
  KEY idx_product_details_status (editorial_status, updated_at),
  KEY idx_product_details_reviewer (reviewer_expert_id),
  CONSTRAINT fk_okb_product_details_item FOREIGN KEY (product_id) REFERENCES price_items(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_okb_product_details_expert FOREIGN KEY (reviewer_expert_id) REFERENCES content_experts(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS portfolio_item_editorial (
  item_id BIGINT UNSIGNED NOT NULL,
  image_alt VARCHAR(250) DEFAULT NULL,
  consent_status ENUM('not_provided','granted','withdrawn') NOT NULL DEFAULT 'not_provided',
  consent_reference VARCHAR(500) DEFAULT NULL,
  consent_recorded_at DATETIME DEFAULT NULL,
  editorial_status ENUM('draft','in_review','approved','published','rejected') NOT NULL DEFAULT 'draft',
  reviewed_at DATETIME DEFAULT NULL,
  published_at DATETIME DEFAULT NULL,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (item_id),
  KEY idx_portfolio_editorial_public (editorial_status, consent_status, updated_at),
  CONSTRAINT fk_okb_portfolio_editorial_item FOREIGN KEY (item_id) REFERENCES portfolio_items(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_review_publication_consents (
  review_id BIGINT UNSIGNED NOT NULL,
  consent_status ENUM('granted','withdrawn') NOT NULL,
  consent_version VARCHAR(40) NOT NULL,
  consent_at DATETIME NOT NULL,
  evidence_reference VARCHAR(500) DEFAULT NULL,
  consent_source ENUM('web_form','admin_recorded') NOT NULL DEFAULT 'web_form',
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (review_id),
  KEY idx_review_consent_status (consent_status, consent_at),
  CONSTRAINT fk_okb_review_consent_review FOREIGN KEY (review_id) REFERENCES customer_reviews(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS content_workflow_history (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  entity_type ENUM('blog_post','product','portfolio_item','customer_review') NOT NULL,
  entity_key VARCHAR(100) NOT NULL,
  from_status VARCHAR(30) DEFAULT NULL,
  to_status VARCHAR(30) NOT NULL,
  note VARCHAR(500) DEFAULT NULL,
  changed_by VARCHAR(160) NOT NULL DEFAULT 'admin',
  changed_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_content_workflow_entity (entity_type, entity_key, changed_at),
  KEY idx_content_workflow_date (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ВНИМАНИЕ: CREATE TABLE IF NOT EXISTS не исправляет уже существующую таблицу
-- с несовместимой структурой. После выполнения обязательно выполнить
-- STAGE-B-VERIFY.sql и сравнить SHOW CREATE TABLE с этим файлом.
