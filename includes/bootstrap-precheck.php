<?php
/**
 * Shared pre-checks for CLI first-admin bootstrap (scripts/bootstrap-first-admin.php).
 * No credentials are logged or returned.
 */

/** Application tables owned by includes/schema-update.php (keep in sync). */
function sp_bootstrap_app_tables(): array {
    return [
        'accounts',
        'inquiries',
        'stage_history',
        'inquiry_steps',
        'step_attachments',
        'inquiry_attachments',
        'notifications',
        'follow_ups',
        'messages',
        'announcements',
        'announcement_reads',
        'leave_requests',
        'warnings',
        'teams',
        'team_members',
        'team_tasks',
        'calendar_holidays',
        'call_notes',
        'resources',
        'project_categories',
    ];
}

/**
 * List every BASE TABLE in the PDO-selected database (DATABASE()).
 *
 * @return list<string> lowercase table names
 * @throws RuntimeException when inventory cannot be completed
 */
function sp_bootstrap_list_all_base_tables(PDO $pdo): array {
    try {
        $dbName = $pdo->query('SELECT DATABASE()')->fetchColumn();
        if ($dbName === false || $dbName === null || $dbName === '') {
            throw new RuntimeException('No database is selected on the current connection.');
        }

        $stmt = $pdo->prepare(
            "SELECT TABLE_NAME FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = ? AND TABLE_TYPE = 'BASE TABLE'
             ORDER BY TABLE_NAME"
        );
        if ($stmt === false || !$stmt->execute([(string) $dbName])) {
            throw new RuntimeException('Table inventory query failed.');
        }

        $names = [];
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $name) {
            $names[] = strtolower((string) $name);
        }
        return $names;
    } catch (RuntimeException $e) {
        throw $e;
    } catch (Throwable $e) {
        throw new RuntimeException('Cannot inventory base tables in the selected database.', 0, $e);
    }
}

/**
 * Known application tables that currently exist in DATABASE().
 *
 * @param list<string> $allBaseTables
 * @return list<string>
 */
function sp_bootstrap_present_app_tables_from_list(array $allBaseTables): array {
    $existing = array_fill_keys($allBaseTables, true);
    $present = [];
    foreach (sp_bootstrap_app_tables() as $t) {
        $key = strtolower($t);
        if (isset($existing[$key])) {
            $present[] = $key;
        }
    }
    return $present;
}

/**
 * Classify whether CLI bootstrap may run schema-update on this database.
 *
 * Rules:
 * - No base tables → fresh (allow)
 * - Only empty accounts → empty_accounts_only (allow)
 * - Any other known app table → refuse
 * - Any unknown/legacy/custom base table → refuse
 * - accounts has rows → refuse
 * - Metadata unreadable → refuse (fail closed)
 *
 * @return array{
 *   state: string,
 *   allow: bool,
 *   message: string,
 *   present: list<string>,
 *   unknown: list<string>,
 *   all_tables: list<string>,
 *   accounts: ?int
 * }
 */
function sp_bootstrap_classify(PDO $pdo): array {
    $empty = [
        'present' => [],
        'unknown' => [],
        'all_tables' => [],
        'accounts' => null,
    ];

    try {
        $allTables = sp_bootstrap_list_all_base_tables($pdo);
    } catch (Throwable $e) {
        return $empty + [
            'state' => 'metadata_unavailable',
            'allow' => false,
            'message' => 'Cannot inventory base tables in the selected database; bootstrap refused.',
        ];
    }

    $known = array_fill_keys(array_map('strtolower', sp_bootstrap_app_tables()), true);
    $unknown = [];
    foreach ($allTables as $name) {
        if (!isset($known[$name])) {
            $unknown[] = $name;
        }
    }

    $present = sp_bootstrap_present_app_tables_from_list($allTables);
    $base = [
        'present' => $present,
        'unknown' => $unknown,
        'all_tables' => $allTables,
        'accounts' => null,
    ];

    // Any unexpected table blocks fresh-install classification.
    if ($unknown !== []) {
        return $base + [
            'state' => 'has_unknown_tables',
            'allow' => false,
            'message' => 'Unknown or legacy base table(s) present; not treated as fresh.',
        ];
    }

    if ($allTables === []) {
        return $base + [
            'state' => 'fresh',
            'allow' => true,
            'message' => 'Genuinely fresh database (no base tables).',
        ];
    }

    $hasAccountsTable = in_array('accounts', $present, true);
    $otherKnown = array_values(array_filter($present, static fn($t) => $t !== 'accounts'));

    if ($hasAccountsTable) {
        try {
            $accountsCount = (int) $pdo->query('SELECT COUNT(*) FROM accounts')->fetchColumn();
        } catch (Throwable $e) {
            return $base + [
                'state' => 'metadata_unavailable',
                'allow' => false,
                'message' => 'Cannot read accounts table; bootstrap refused.',
            ];
        }

        $base['accounts'] = $accountsCount;

        if ($accountsCount > 0) {
            return $base + [
                'state' => 'has_accounts',
                'allow' => false,
                'message' => 'Account row(s) already exist; bootstrap refused.',
            ];
        }
        if ($otherKnown !== []) {
            return $base + [
                'state' => 'has_other_app_tables',
                'allow' => false,
                'message' => 'Other application table(s) present with an empty accounts table; not treated as fresh.',
            ];
        }
        // Only empty accounts, and no unknown tables (already checked).
        return $base + [
            'state' => 'empty_accounts_only',
            'allow' => true,
            'message' => 'Empty accounts table only (no other base tables).',
        ];
    }

    if ($otherKnown !== []) {
        return $base + [
            'state' => 'has_other_app_tables',
            'allow' => false,
            'message' => 'Other application table(s) present without accounts; not treated as fresh.',
        ];
    }

    return $base + [
        'state' => 'unexpected',
        'allow' => false,
        'message' => 'Unexpected table set; bootstrap refused.',
    ];
}
