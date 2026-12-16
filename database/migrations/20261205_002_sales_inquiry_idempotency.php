<?php
declare(strict_types=1);
/**
 * Phase 4 — optional client_request_id for create retries after lost responses.
 *
 * @return list<string>
 */
return static function (PDO $pdo): array {
    $done = [];
    $hasColumn = static function (string $table, string $column) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1"
        );
        $st->execute([$table, $column]);
        return (bool) $st->fetchColumn();
    };
    $hasIndex = static function (string $table, string $index) use ($pdo): bool {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1"
        );
        $st->execute([$table, $index]);
        return (bool) $st->fetchColumn();
    };

    if (!$hasColumn('sales_inquiries', 'client_request_id')) {
        $pdo->exec(
            'ALTER TABLE sales_inquiries
               ADD COLUMN client_request_id VARCHAR(64) NULL AFTER due_date'
        );
        $done[] = 'sales_inquiries.client_request_id added';
    } else {
        $done[] = 'sales_inquiries.client_request_id already present';
    }

    if ($hasColumn('sales_inquiries', 'client_request_id')
        && !$hasIndex('sales_inquiries', 'uq_sales_inq_client_request')) {
        $pdo->exec(
            'ALTER TABLE sales_inquiries
               ADD UNIQUE KEY uq_sales_inq_client_request (client_request_id)'
        );
        $done[] = 'uq_sales_inq_client_request added';
    } else {
        $done[] = 'uq_sales_inq_client_request already present or skipped';
    }

    return $done;
};
