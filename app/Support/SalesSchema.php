<?php
declare(strict_types=1);

namespace App\Support;

use PDO;

/**
 * Readiness checks for Sales Team / New Inquiry tables (Phase 2+ migrations).
 */
final class SalesSchema
{
    /** Tables required for Company Register (companies API). */
    public const COMPANY_TABLES = [
        'companies',
        'company_emails',
        'company_services',
        'sales_activities',
        'sales_attachments',
    ];

    /** Extra tables required for Inquiry Register (sales-inquiries API). */
    public const INQUIRY_TABLES = [
        'sales_inquiries',
        'sales_inquiry_assignees',
    ];

    /**
     * @param list<string> $tables
     * @return list<string> missing table names
     */
    public static function missingTables(PDO $pdo, array $tables): array
    {
        $missing = [];
        foreach ($tables as $table) {
            if (!self::hasTable($pdo, $table)) {
                $missing[] = $table;
            }
        }
        return $missing;
    }

    public static function hasTable(PDO $pdo, string $table): bool
    {
        $st = $pdo->prepare(
            "SELECT 1 FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
        );
        $st->execute([$table]);
        return (bool)$st->fetchColumn();
    }

    /** User-facing message when Sales migrations have not been applied. */
    public static function migrateHint(array $missing = []): string
    {
        $extra = $missing !== [] ? (' Missing: ' . implode(', ', $missing) . '.') : '';
        return 'Sales database tables are not set up yet.' . $extra
            . ' Log in as Master Admin and open migrate-versioned.php, type MIGRATE, then run pending migrations.';
    }
}
