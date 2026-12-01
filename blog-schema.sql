-- Additive blog migration for ОкнаВезде.
-- Does not alter price_items, pricing_settings, leads, or existing site settings.
-- Run once in the same MySQL database used by the site.

CREATE TABLE IF NOT EXISTS blog_categories (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  slug VARCHAR(160) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blog_categories_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Metadata is separated so an existing minimal blog_categories table (id/name/slug)
-- can be reused without adding columns to or rewriting category records.
CREATE TABLE IF NOT EXISTS blog_category_meta (
  category_id BIGINT UNSIGNED NOT NULL,
  description TEXT NULL,
  meta_title VARCHAR(255) NULL,
  meta_description VARCHAR(320) NULL,
  PRIMARY KEY (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_posts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(255) NOT NULL,
  slug VARCHAR(190) NOT NULL,
  excerpt VARCHAR(500) NOT NULL DEFAULT '',
  content MEDIUMTEXT NOT NULL,
  cover_image VARCHAR(255) NULL,
  category_id BIGINT UNSIGNED NULL,
  status ENUM('draft','published','scheduled') NOT NULL DEFAULT 'draft',
  publish_at DATETIME NULL,
  seo_title VARCHAR(255) NULL,
  seo_description VARCHAR(320) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blog_posts_slug (slug),
  KEY idx_blog_posts_public (status, publish_at),
  KEY idx_blog_posts_category (category_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_tags (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  slug VARCHAR(100) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_blog_tags_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blog_post_tags (
  post_id BIGINT UNSIGNED NOT NULL,
  tag_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (post_id, tag_id),
  KEY idx_blog_post_tags_tag (tag_id),
  CONSTRAINT fk_blog_post_tags_post FOREIGN KEY (post_id) REFERENCES blog_posts(id) ON DELETE CASCADE,
  CONSTRAINT fk_blog_post_tags_tag FOREIGN KEY (tag_id) REFERENCES blog_tags(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add a default category only when neither its exact name nor slug exists.
-- This also avoids duplicate names if a pre-existing blog_categories table has no unique slug index.
INSERT INTO blog_categories (name, slug)
SELECT 'Новинки окон', 'novinki-okon' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM blog_categories WHERE name='Новинки окон' OR slug='novinki-okon');
INSERT INTO blog_categories (name, slug)
SELECT 'Советы покупателям', 'sovety-pokupatelyam' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM blog_categories WHERE name='Советы покупателям' OR slug='sovety-pokupatelyam');
INSERT INTO blog_categories (name, slug)
SELECT 'Сравнение окон', 'sravnenie-okon' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM blog_categories WHERE name='Сравнение окон' OR slug='sravnenie-okon');
INSERT INTO blog_categories (name, slug)
SELECT 'Технологии и фурнитура', 'tehnologii-i-furnitura' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM blog_categories WHERE name='Технологии и фурнитура' OR slug='tehnologii-i-furnitura');
INSERT INTO blog_categories (name, slug)
SELECT 'Окна для разных помещений', 'okna-dlya-raznyh-pomeshcheniy' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM blog_categories WHERE name='Окна для разных помещений' OR slug='okna-dlya-raznyh-pomeshcheniy');
