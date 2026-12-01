-- Project Category — run once on live (phpMyAdmin) if you prefer SQL over the migrate URL.
-- Prefer: migrate-project-category.php (Master Admin) — safer / re-runnable.
-- Safe to re-run for the table + seeds. If the ALTER fails with "Duplicate column", ignore it.

-- 1) Column on inquiries (ignore error if column already exists)
ALTER TABLE inquiries
  ADD COLUMN project_category VARCHAR(100) NULL AFTER inquiry_type;

-- 2) Shared category catalog
CREATE TABLE IF NOT EXISTS project_categories (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(100) NOT NULL,
  is_default TINYINT(1)   NOT NULL DEFAULT 0,
  created_by VARCHAR(100) NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_category_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Defaults (skip if already present)
INSERT INTO project_categories (name, is_default, created_by)
SELECT 'Online', 1, 'system' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM project_categories WHERE LOWER(TRIM(name))='online');

INSERT INTO project_categories (name, is_default, created_by)
SELECT 'Offline', 1, 'system' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM project_categories WHERE LOWER(TRIM(name))='offline');
