<?php
declare(strict_types=1);

/**
 * Shared inquiry IDs remain the FK anchor for steps, files and history.
 * Legacy writers update that anchor; triggers persist the typed task atomically.
 */
return static function (PDO $pdo): array {
    $parent = $pdo->query("SELECT c.COLUMN_TYPE, c.CHARACTER_SET_NAME, c.COLLATION_NAME, t.ENGINE
        FROM information_schema.COLUMNS c
        JOIN information_schema.TABLES t ON t.TABLE_SCHEMA=c.TABLE_SCHEMA AND t.TABLE_NAME=c.TABLE_NAME
        WHERE c.TABLE_SCHEMA=DATABASE() AND c.TABLE_NAME='inquiries' AND c.COLUMN_NAME='id'")->fetch(PDO::FETCH_ASSOC);
    if (!$parent || strcasecmp($parent['ENGINE'] ?? '', 'InnoDB') !== 0
        || !preg_match('/^(?:var)?char\([1-9][0-9]*\)$/iD', $parent['COLUMN_TYPE'] ?? '')
        || !preg_match('/^\w+$/D', $parent['CHARACTER_SET_NAME'] ?? '')
        || !preg_match('/^\w+$/D', $parent['COLLATION_NAME'] ?? '')) {
        throw new RuntimeException('Expected an InnoDB inquiries table with a character id column. Check SHOW CREATE TABLE inquiries.');
    }
    $legacyIdType = $parent['COLUMN_TYPE'] . ' CHARACTER SET ' . $parent['CHARACTER_SET_NAME']
        . ' COLLATE ' . $parent['COLLATION_NAME'];

    $pdo->exec("CREATE TABLE IF NOT EXISTS internal_tasks (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        legacy_inquiry_id $legacyIdType NOT NULL UNIQUE,
        source_type VARCHAR(20) NOT NULL,
        subject VARCHAR(255) NULL,
        requirement TEXT NOT NULL,
        created_by VARCHAR(100) NOT NULL,
        current_owner VARCHAR(100) NOT NULL,
        due_date VARCHAR(20) NOT NULL,
        due_time VARCHAR(5) NULL,
        project_status VARCHAR(20) NULL,
        CONSTRAINT fk_internal_task_inquiry FOREIGN KEY (legacy_inquiry_id)
          REFERENCES inquiries(id) ON UPDATE CASCADE ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $fields = [
        'legacy_inquiry_id' => 'id', 'source_type' => 'inquiry_type',
        'subject' => 'email_subject', 'requirement' => 'requirement',
        'created_by' => 'created_by', 'current_owner' => 'current_owner',
        'due_date' => 'due_date', 'due_time' => 'due_time', 'project_status' => 'project_status',
    ];
    $columns = implode(', ', array_keys($fields));
    $values = implode(', ', array_map(static fn($f) => "NEW.$f", $fields));
    $assignments = [];
    foreach ($fields as $column => $source) {
        if ($column !== 'legacy_inquiry_id') $assignments[] = "$column = NEW.$source";
    }
    $update = implode(', ', $assignments);
    $internal = "IN ('Internal Usage','Internal')";
    $insert = "INSERT INTO internal_tasks ($columns) VALUES ($values)";
    $pdo->exec("CREATE TRIGGER IF NOT EXISTS sp_task_after_insert AFTER INSERT ON inquiries
        FOR EACH ROW BEGIN
          IF NEW.inquiry_type $internal THEN $insert; END IF;
        END");
    $pdo->exec("CREATE TRIGGER IF NOT EXISTS sp_task_after_update AFTER UPDATE ON inquiries
        FOR EACH ROW BEGIN
          IF NEW.inquiry_type $internal THEN
            IF EXISTS (SELECT 1 FROM internal_tasks WHERE legacy_inquiry_id=NEW.id) THEN
              UPDATE internal_tasks SET $update WHERE legacy_inquiry_id=NEW.id;
            ELSE $insert; END IF;
          ELSEIF OLD.inquiry_type $internal THEN
            DELETE FROM internal_tasks WHERE legacy_inquiry_id=NEW.id;
          END IF;
        END");
    $sourceColumns = implode(', ', array_map(static fn($f) => "i.$f", $fields));
    $pdo->exec("INSERT INTO internal_tasks ($columns)
        SELECT $sourceColumns FROM inquiries i
        LEFT JOIN internal_tasks t ON t.legacy_inquiry_id=i.id
        WHERE i.inquiry_type $internal AND t.id IS NULL ORDER BY BINARY i.id
        ON DUPLICATE KEY UPDATE legacy_inquiry_id=VALUES(legacy_inquiry_id)");

    $projection = [];
    $typedFields = array_flip($fields);
    foreach ($pdo->query('SHOW COLUMNS FROM inquiries')->fetchAll(PDO::FETCH_COLUMN) as $column) {
        $quoted = '`' . str_replace('`', '``', $column) . '`';
        if ($column === 'inquiry_type') {
            $projection[] = "IF(t.id IS NULL, i.inquiry_type, 'Internal Usage') AS inquiry_type";
        } elseif ($column !== 'id' && isset($typedFields[$column])) {
            $projection[] = "IF(t.id IS NULL, i.$quoted, t.{$typedFields[$column]}) AS $quoted";
        } else {
            $projection[] = "i.$quoted";
        }
    }
    $projection[] = "IF(t.id IS NULL,NULL,CONCAT('IT-',LPAD(t.id,GREATEST(6,CHAR_LENGTH(t.id)),'0'))) AS internal_task_code";
    $pdo->exec('CREATE OR REPLACE SQL SECURITY INVOKER VIEW workflow_inquiries AS SELECT '
        . implode(', ', $projection) . ' FROM inquiries i LEFT JOIN internal_tasks t ON t.legacy_inquiry_id=i.id');
    return ['Internal task records and stable ID crosswalk populated; workflow read view enabled.'];
};
