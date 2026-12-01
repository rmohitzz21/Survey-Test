-- Call Notes — private per-user notepad
-- Safe to run on live / UAT. Does not touch inquiries or users.
-- Prefer update-live-db.php (Master Admin) which also creates this table.

CREATE TABLE IF NOT EXISTS call_notes (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  account_id INT          NOT NULL,
  title      VARCHAR(200) NOT NULL,
  body       TEXT         NOT NULL,
  created_at TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP    NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (account_id) REFERENCES accounts(id) ON DELETE CASCADE,
  INDEX idx_notes_account (account_id, updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
