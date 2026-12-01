-- Survey Pacific — Calendar holidays (live / UAT)
-- Safe to re-run. Does not delete data.
--
-- Option A (preferred): log in as Master Admin → open update-live-db.php → type UPDATE
-- Option B: run this file in phpMyAdmin on the live database
--
-- Sundays stay automatic in the app (no rows required).
-- Festivals and yearly company leave are stored in this table.

CREATE TABLE IF NOT EXISTS calendar_holidays (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  holiday_date  DATE         NOT NULL,
  title         VARCHAR(150) NOT NULL,
  holiday_type  ENUM('festival','leave','other') NOT NULL DEFAULT 'leave',
  color         VARCHAR(7)   NULL,
  created_by    VARCHAR(100) NOT NULL,
  created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_holiday_date_title (holiday_date, title),
  INDEX idx_holiday_date (holiday_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
