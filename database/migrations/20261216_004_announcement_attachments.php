<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $pdo->exec("CREATE TABLE IF NOT EXISTS announcement_attachments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        announcement_id INT NOT NULL,
        filename VARCHAR(255) NOT NULL,
        storage_key CHAR(32) NOT NULL UNIQUE,
        bytes INT UNSIGNED NOT NULL,
        FOREIGN KEY (announcement_id) REFERENCES announcements(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    return ['Announcement attachment metadata created'];
};
