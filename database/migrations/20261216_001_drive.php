<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $pdo->exec("CREATE TABLE IF NOT EXISTS drive_items (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        owner_id BIGINT UNSIGNED NOT NULL,
        parent_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
        name VARCHAR(255) NOT NULL,
        kind ENUM('folder','file') NOT NULL,
        storage_key CHAR(64) CHARACTER SET ascii NULL UNIQUE,
        bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY drive_name (owner_id,parent_id,name),
        KEY drive_parent (parent_id,kind)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    return ['Data folders and file metadata ready'];
};
