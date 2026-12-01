-- ОкнаВезде R10 / этап 7: рабочие статусы и история обработки заявок
-- Сохраняем legacy-значения contacted/closed, чтобы не потерять текущие данные.
ALTER TABLE leads
  MODIFY status ENUM('new','contacted','closed','in_progress','waiting','completed','lost')
  NOT NULL DEFAULT 'new';

CREATE TABLE IF NOT EXISTS lead_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  note TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_lead_notes_lead_created (lead_id, created_at),
  CONSTRAINT fk_lead_notes_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lead_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  lead_id BIGINT UNSIGNED NOT NULL,
  old_status VARCHAR(24) NOT NULL,
  new_status VARCHAR(24) NOT NULL,
  changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_lead_status_history_lead_changed (lead_id, changed_at),
  CONSTRAINT fk_lead_status_history_lead FOREIGN KEY (lead_id) REFERENCES leads(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
