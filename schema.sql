CREATE TABLE IF NOT EXISTS price_items (
  id VARCHAR(100) PRIMARY KEY,
  category ENUM('single','double','blind','balcony') NOT NULL,
  name VARCHAR(190) NOT NULL,
  grade VARCHAR(40) NOT NULL,
  hardware_prices JSON NULL,
  price_per_sqm DECIMAL(12,2) NULL,
  hardware VARCHAR(120) NULL,
  price_per_unit DECIMAL(12,2) NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_price_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pricing_settings (
  category ENUM('single','double','blind','balcony') PRIMARY KEY,
  markup DECIMAL(6,2) NOT NULL DEFAULT 30.00,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO pricing_settings (category, markup) VALUES
('single',30),('double',30),('blind',30),('balcony',30)
ON DUPLICATE KEY UPDATE category=VALUES(category);

CREATE TABLE IF NOT EXISTS leads (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  phone VARCHAR(24) NOT NULL,
  city VARCHAR(100) NOT NULL,
  comment VARCHAR(1000) NULL,
  specification JSON NOT NULL,
  estimate JSON NOT NULL,
  status ENUM('new','contacted','closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_leads_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
