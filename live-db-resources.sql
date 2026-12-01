-- Resources — shared document library (admin uploads, everyone downloads)
-- Safe to run on live / UAT. Does not touch inquiries or users.
-- Prefer update-live-db.php (Master Admin) which also creates this table.
--
-- Also create the storage folder on the server: uploads/resources/ (writable by PHP).
-- api/resources.php creates the table itself on first use, so this file is only
-- needed if you want the schema in place before anyone opens the tab.

CREATE TABLE IF NOT EXISTS resources (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  title       VARCHAR(200) NOT NULL,
  filename    VARCHAR(255) NOT NULL,
  uploaded_by VARCHAR(100) NOT NULL,
  created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
