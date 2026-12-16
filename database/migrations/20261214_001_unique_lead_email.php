<?php
declare(strict_types=1);

return static function (PDO $pdo): array {
    $index = $pdo->query("SHOW INDEX FROM company_emails WHERE Key_name = 'uq_company_email_global'");
    if ($index->fetchColumn() !== false) {
        return ['Global lead email index already exists'];
    }
    if ($pdo->query('SELECT 1 FROM company_emails GROUP BY email HAVING COUNT(*) > 1 LIMIT 1')->fetchColumn()) {
        throw new RuntimeException('Resolve shared email addresses in the company register before applying this migration.');
    }
    $pdo->exec('ALTER TABLE company_emails ADD UNIQUE KEY uq_company_email_global (email)');
    return ['Unique lead email index created'];
};
