<?php
declare(strict_types=1);

// Reconcile both the legacy SQL installer and the PHP installer. Never deduplicate records.
return static function (PDO $pdo): array {
    $columns = [
        'inquiries' => ['project_subcategory'=>'VARCHAR(100)', 'sector'=>'VARCHAR(50)', 'research_method'=>'VARCHAR(50)'],
        'project_categories' => ['parent_id'=>'INT'],
        'warnings' => ['inquiry_id'=>'VARCHAR(32)'],
    ];
    foreach ($columns as $table => $fields) {
        $existing = $pdo->query("SHOW COLUMNS FROM `$table`")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($fields as $name => $type) {
            if (!in_array($name, $existing, true)) {
                $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$name` $type NULL");
            }
        }
    }
    $pdo->exec("CREATE TABLE IF NOT EXISTS lead_email_archive (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id INT UNSIGNED NOT NULL,
        email VARCHAR(150) NOT NULL, sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_company_email (company_id,email), UNIQUE KEY uq_company_email_order (company_id,sort_order),
        KEY idx_company_emails_company (company_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $indexes = static function (string $table) use ($pdo): array {
        return $pdo->query("SELECT INDEX_NAME, CONCAT(NON_UNIQUE,':',GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX))
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table'
            GROUP BY INDEX_NAME,NON_UNIQUE")->fetchAll(PDO::FETCH_KEY_PAIR);
    };
    $cats = $indexes('project_categories');
    if (!in_array('1:parent_id', $cats, true)) {
        $pdo->exec('ALTER TABLE project_categories ADD INDEX idx_cat_parent (parent_id)');
    }
    // The portal permits the same subcategory name under different parents.
    if (($cats['uq_category_name'] ?? null) === '0:name') {
        $pdo->exec('ALTER TABLE project_categories DROP INDEX uq_category_name');
    }
    if (!in_array('0:account_id,inquiry_id', $indexes('warnings'), true)) {
        if ($pdo->query('SELECT 1 FROM warnings WHERE inquiry_id IS NOT NULL
            GROUP BY account_id,inquiry_id HAVING COUNT(*)>1 LIMIT 1')->fetchColumn()) {
            throw new RuntimeException('Duplicate warning account/inquiry pairs. Review before retrying.');
        }
        $pdo->exec('ALTER TABLE warnings ADD UNIQUE INDEX uniq_warn_inquiry (account_id,inquiry_id)');
    }
    foreach (['step_attachments'=>['step_id','inquiry_steps','idx_sa_step'],
              'inquiry_attachments'=>['inquiry_id','inquiries','idx_ia_inquiry']] as $table=>[$col,$parent,$old]) {
        $fk = $pdo->query("SELECT COUNT(*) FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table' AND COLUMN_NAME='$col'
            AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchColumn();
        if ($fk) continue;
        if ($pdo->query("SELECT 1 FROM $table a LEFT JOIN $parent p ON p.id=a.$col WHERE p.id IS NULL LIMIT 1")->fetchColumn()) {
            throw new RuntimeException("Unlinked rows in $table. Restore the parent links before retrying.");
        }
        if ($table === 'step_attachments') {
            $types = $pdo->query('SELECT COLUMN_NAME,COLUMN_TYPE FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=\'step_attachments\'')->fetchAll(PDO::FETCH_KEY_PAIR);
            if (preg_match('/^int(?:\(\d+\))? unsigned$/', $types['step_id']) &&
                preg_match('/^int(?:\(\d+\))? unsigned$/', $types['id'])) {
                $next = $pdo->query("SELECT AUTO_INCREMENT FROM information_schema.TABLES
                    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='step_attachments'")->fetchColumn();
                if ($next > 2147483647 || $pdo->query('SELECT 1 FROM step_attachments
                    WHERE id>2147483647 OR step_id>2147483647 LIMIT 1')->fetchColumn()) {
                    throw new RuntimeException('Attachment ID exceeds signed INT range. No IDs converted.');
                }
                $pdo->exec('ALTER TABLE step_attachments MODIFY id INT NOT NULL AUTO_INCREMENT, MODIFY step_id INT NOT NULL');
            }
        }
        $keys = $indexes($table);
        if (($keys[$old] ?? '') === "1:$col" && !isset($keys[$col])) {
            $pdo->exec("ALTER TABLE $table ADD INDEX $col ($col), DROP INDEX $old");
        }
        $pdo->exec("ALTER TABLE $table ADD FOREIGN KEY ($col) REFERENCES $parent(id) ON DELETE CASCADE");
    }
    // Only retire the two known legacy cascades. Deleting an account should not
    // automatically erase notes and leave history. Retain all rows and indexes.
    foreach (['call_notes', 'leave_requests'] as $table) {
        $name = $table . '_ibfk_1';
        $legacy = $pdo->query("SELECT GROUP_CONCAT(CONCAT(k.COLUMN_NAME,':',k.REFERENCED_COLUMN_NAME))
            FROM information_schema.KEY_COLUMN_USAGE k
            JOIN information_schema.REFERENTIAL_CONSTRAINTS r USING(CONSTRAINT_SCHEMA,TABLE_NAME,CONSTRAINT_NAME)
            WHERE k.CONSTRAINT_SCHEMA=DATABASE() AND k.TABLE_NAME='$table' AND k.CONSTRAINT_NAME='$name'
            AND k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME='accounts'
            AND r.DELETE_RULE='CASCADE' AND r.UPDATE_RULE='RESTRICT'")->fetchColumn();
        if ($legacy === 'account_id:id') {
            $pdo->exec("ALTER TABLE $table DROP FOREIGN KEY `$name`");
        }
    }
    // Rebuild the explicit view even where the project dates migration was recorded earlier.
    $refresh = require __DIR__ . '/20261215_001_project_dates.php';
    $refresh($pdo);
    return ['Category, warning, attachment, archive and workflow schema reconciled.'];
};
