
-- Messages — groups, multi-file attachments, reply / edit / soft-delete
-- Safe to run on live / UAT. Does not wipe inquiries, users, or existing messages.
-- Prefer update-live-db.php (Master Admin) which applies this plus the full schema.
--
-- Also ensure writable folders on the server:
--   uploads/msg/
--   uploads/group-msg/
--
-- Soft-deleted rows keep files until bin/purge-deleted.php runs.

-- Widen attachment so multi-file JSON fits (no-op if already TEXT).
ALTER TABLE messages MODIFY COLUMN attachment TEXT NULL;

-- DM reply / edit / soft-delete (each statement is safe if the column already exists —
-- skip the error in phpMyAdmin if you see "Duplicate column name").
ALTER TABLE messages ADD COLUMN reply_to_id INT NULL AFTER attachment;
ALTER TABLE messages ADD COLUMN edited_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE messages ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;

CREATE TABLE IF NOT EXISTS chat_groups (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(120) NOT NULL,
  created_by INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS chat_group_members (
  group_id              INT NOT NULL,
  account_id            INT NOT NULL,
  joined_at             TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  last_read_message_id  INT NOT NULL DEFAULT 0,
  PRIMARY KEY (group_id, account_id),
  INDEX idx_member_account (account_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS group_messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  group_id   INT NOT NULL,
  sender_id  INT NOT NULL,
  body       TEXT NOT NULL,
  attachment TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_group_thread (group_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE group_messages ADD COLUMN reply_to_id INT NULL AFTER attachment;
ALTER TABLE group_messages ADD COLUMN edited_at TIMESTAMP NULL DEFAULT NULL;
ALTER TABLE group_messages ADD COLUMN deleted_at TIMESTAMP NULL DEFAULT NULL;
