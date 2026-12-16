<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $pdo->exec("CREATE TABLE IF NOT EXISTS attendance_sessions (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        account_id BIGINT UNSIGNED NOT NULL,
        session_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL UNIQUE,
        punched_in DATETIME NOT NULL,
        last_seen DATETIME NOT NULL,
        punched_out DATETIME NULL,
        INDEX attendance_user_time (account_id, punched_in)
    ) ENGINE=InnoDB");
    return ['Attendance session ledger created'];
};
