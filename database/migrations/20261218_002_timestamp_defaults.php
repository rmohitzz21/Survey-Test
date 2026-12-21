<?php
declare(strict_types=1);

// Servers with explicit_defaults_for_timestamp enabled can create these as nullable.
return static function (PDO $pdo): array {
    $meta = $pdo->prepare("SELECT COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT, EXTRA, COLUMN_COMMENT
        FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $changes = [];
    foreach (['deadline_repair_log'=>'repaired_at', 'drive_items'=>'created_at'] as $table => $column) {
        $meta->execute([$table, $column]);
        $row = $meta->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['COLUMN_TYPE'] !== 'timestamp' || $row['EXTRA'] !== ''
            || !in_array(strtolower((string)$row['COLUMN_DEFAULT']), ['current_timestamp()', 'current_timestamp'], true)) {
            throw new RuntimeException("Unexpected definition for $table.$column. Inspect SHOW CREATE TABLE $table before continuing.");
        }
        if ($row['IS_NULLABLE'] === 'NO') continue;
        if ($row['COLUMN_COMMENT'] !== '') {
            throw new RuntimeException("Custom comment on $table.$column. Review manually before altering.");
        }
        if ($pdo->query("SELECT 1 FROM `$table` WHERE `$column` IS NULL
            OR CAST(`$column` AS CHAR) LIKE '0000-00-00%' LIMIT 1")->fetchColumn()) {
            throw new RuntimeException("Missing or zero timestamps in $table.$column. Review these rows manually. No timestamps were replaced.");
        }
        $changes[$table] = $column;
    }

    // Validate both columns before either ALTER. DDL can commit separately.
    if (!$changes) return ['Drive and deadline timestamps already match.'];
    $mode = $pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
    $steps = [];
    try {
        $pdo->exec("SET SESSION sql_mode=CONCAT_WS(',',NULLIF(@@SESSION.sql_mode,''),'STRICT_ALL_TABLES')");
        foreach ($changes as $table => $column) {
            $pdo->exec("ALTER TABLE `$table` MODIFY COLUMN `$column` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP");
            $steps[] = "$table.$column now requires a timestamp and defaults to the current time.";
        }
    } finally {
        $pdo->exec('SET SESSION sql_mode=' . $pdo->quote($mode));
    }
    return $steps;
};
