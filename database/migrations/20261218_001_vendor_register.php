<?php
declare(strict_types=1);

// Vendors and freelancers are company profiles. Never copy leads into a second register.
return static function (PDO $pdo): array {
    require_once dirname(__DIR__, 2) . '/includes/verify-portal-schema.php';
    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND TABLE_TYPE='BASE TABLE'")->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff(['accounts', 'companies', 'company_emails', 'sales_inquiries'], $tables);
    if ($missing) {
        throw new RuntimeException('Check the sales foundation or restore missing tables before updating: ' . implode(', ', $missing));
    }

    $columns = $pdo->query('SHOW COLUMNS FROM companies')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff(['id', 'company_name', 'created_by_account_id'], $columns);
    if ($missing) {
        throw new RuntimeException('Cannot infer missing company data: ' . implode(', ', $missing));
    }
    $indexes = static function (string $table) use ($pdo): array {
        return $pdo->query("SELECT CONCAT(NON_UNIQUE, ':', GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX))
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='$table'
            GROUP BY INDEX_NAME, NON_UNIQUE HAVING COUNT(SUB_PART)=0")->fetchAll(PDO::FETCH_COLUMN);
    };
    $needsEmailKey = !in_array('0:email', $indexes('company_emails'), true);
    if ($needsEmailKey && $pdo->query('SELECT 1 FROM company_emails GROUP BY email HAVING COUNT(*)>1 LIMIT 1')->fetchColumn()) {
        throw new RuntimeException('Resolve duplicate lead or vendor emails manually. No email records were removed.');
    }

    $steps = [];
    $add = [];
    foreach ([
        'contact_role' => "VARCHAR(40) NOT NULL DEFAULT 'Client'",
        'also_vendor' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'country' => "VARCHAR(100) NOT NULL DEFAULT 'India'",
        'website' => 'VARCHAR(255) NULL',
        'contact_person' => 'VARCHAR(150) NULL',
        'industry' => 'VARCHAR(120) NULL',
        'phone' => 'VARCHAR(40) NULL',
        'notes' => 'TEXT NULL',
        'outreach_result' => "VARCHAR(80) NOT NULL DEFAULT 'Not contacted'",
    ] as $name => $definition) {
        if (!in_array($name, $columns, true)) $add[] = "ADD COLUMN `$name` $definition";
    }
    $keys = $indexes('companies');
    foreach (['contact_role'=>'role', 'country'=>'country', 'outreach_result'=>'outreach'] as $field => $suffix) {
        if (!in_array("1:$field", $keys, true)) $add[] = "ADD INDEX idx_companies_$suffix ($field)";
    }
    if ($add) {
        $pdo->exec('ALTER TABLE companies ' . implode(', ', $add));
        $steps[] = 'Added missing company profile fields or indexes.';
    }
    if ($needsEmailKey) {
        $pdo->exec('ALTER TABLE company_emails ADD UNIQUE KEY uq_company_email_global (email)');
        $steps[] = 'Enforced unique email addresses across the shared register.';
    }
    if (array_diff(['company_services', 'sales_activities', 'sales_attachments'], $tables)) {
        // Use the original foreign keys and storage definitions for missing support tables.
        $foundation = require __DIR__ . '/20261205_001_sales_register_foundation.php';
        $foundation($pdo);
        $steps[] = 'Created missing sales support tables.';
    }
    $steps[] = sp_verify_portal_schema($pdo, true);
    return $steps;
};
