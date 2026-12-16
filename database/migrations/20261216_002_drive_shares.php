<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $pdo->exec("CREATE TABLE IF NOT EXISTS drive_shares (
        item_id BIGINT UNSIGNED NOT NULL,
        recipient_id BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY (item_id, recipient_id),
        KEY drive_recipient (recipient_id),
        FOREIGN KEY (item_id) REFERENCES drive_items(id) ON DELETE CASCADE
    ) ENGINE=InnoDB");
    return ['Drive sharing ready'];
};
