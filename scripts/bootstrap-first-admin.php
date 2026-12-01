<?php
/**
 * CLI-only: create schema (if needed) and the first Master Admin on a genuinely
 * fresh database.
 *
 * Web migrate / update-live-db remain Master-Admin-gated and are not used here.
 *
 * Usage (from project root, after configuring .env or process env):
 *   php scripts/bootstrap-first-admin.php --confirm=DATABASE_NAME
 *
 * Requires:
 *   SP_APP_ENV=local|uat|production
 *   SP_DB_* when not local (all four non-empty — see includes/db.php)
 *   SP_BOOTSTRAP_ADMIN_EMAIL
 *   SP_BOOTSTRAP_ADMIN_PASSWORD  (min 12 characters)
 *   optional SP_BOOTSTRAP_ADMIN_NAME
 *
 * Freshness (includes/bootstrap-precheck.php) is evaluated before any schema write.
 * After a successful login, remove SP_BOOTSTRAP_ADMIN_* from the environment.
 */

declare(strict_types=1);

// Reject HTTP before loading app config or connecting to a database.
if (PHP_SAPI !== 'cli' && PHP_SAPI !== 'phpdbg') {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Not Found';
    exit(1);
}

function sp_boot_fail(string $message): void {
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function sp_boot_usage(): void {
    fwrite(STDERR, "Usage: php scripts/bootstrap-first-admin.php --confirm=DATABASE_NAME\n");
    fwrite(STDERR, "  DATABASE_NAME must exactly match the configured DB_NAME (non-secret confirm).\n");
}

$confirmDb = null;
foreach (array_slice($argv, 1) as $arg) {
    if (str_starts_with($arg, '--confirm=')) {
        $confirmDb = substr($arg, strlen('--confirm='));
    } elseif ($arg === '--help' || $arg === '-h') {
        sp_boot_usage();
        exit(0);
    } else {
        sp_boot_fail('Unknown argument: ' . $arg);
    }
}

if ($confirmDb === null || $confirmDb === '') {
    sp_boot_usage();
    sp_boot_fail('Refusing to run without --confirm=DATABASE_NAME.');
}

$root = dirname(__DIR__);
require_once $root . '/includes/env.php';
sp_load_env();

$appEnv = strtolower(trim((string) (sp_env('SP_APP_ENV') ?? '')));
if ($appEnv === '') {
    sp_boot_fail('SP_APP_ENV is not set. Set it to local, uat, or production before bootstrap.');
}
if ($appEnv !== 'local' && $appEnv !== 'uat' && $appEnv !== 'production') {
    sp_boot_fail('SP_APP_ENV is invalid. Use local, uat, or production.');
}

$email = sp_env('SP_BOOTSTRAP_ADMIN_EMAIL');
$pass  = sp_env('SP_BOOTSTRAP_ADMIN_PASSWORD');
if ($email === null || $email === '' || $pass === null || $pass === '') {
    sp_boot_fail('Set SP_BOOTSTRAP_ADMIN_EMAIL and SP_BOOTSTRAP_ADMIN_PASSWORD before bootstrap (see .env.example).');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sp_boot_fail('SP_BOOTSTRAP_ADMIN_EMAIL is not a valid email address.');
}
if (strlen($pass) < 12) {
    sp_boot_fail('SP_BOOTSTRAP_ADMIN_PASSWORD must be at least 12 characters.');
}
// Do not keep bootstrap password in this scope after validation; schema-update re-reads env.
$pass = null;

fwrite(STDOUT, "SP_APP_ENV={$appEnv}\n");
fwrite(STDOUT, "Loading database configuration…\n");

require_once $root . '/includes/db.php';
require_once $root . '/includes/schema-update.php';
require_once $root . '/includes/bootstrap-precheck.php';

if (!defined('DB_NAME') || !defined('DB_HOST') || !defined('DB_USER')) {
    sp_boot_fail('Database configuration constants are missing after loading db.php.');
}

fwrite(STDOUT, 'Target host: ' . DB_HOST . PHP_EOL);
fwrite(STDOUT, 'Target database: ' . DB_NAME . PHP_EOL);
fwrite(STDOUT, 'Target user: ' . DB_USER . PHP_EOL);

if (!hash_equals(DB_NAME, $confirmDb)) {
    sp_boot_fail(
        'Confirmation does not match configured DB_NAME. '
        . 'Re-run with --confirm=' . DB_NAME . ' only after verifying this is the intended database. '
        . 'No changes were made.'
    );
}

// Bind precheck to the PDO-selected database, not a display-only label.
try {
    $selectedDb = $pdo->query('SELECT DATABASE()')->fetchColumn();
} catch (Throwable $e) {
    sp_boot_fail('Cannot read the selected database name from the connection; no changes were made.');
}
if ($selectedDb === false || $selectedDb === null || $selectedDb === '') {
    sp_boot_fail('No database is selected on the connection; no changes were made.');
}
if (!hash_equals(DB_NAME, (string) $selectedDb)) {
    sp_boot_fail(
        'Configured DB_NAME does not match the database selected by the connection. '
        . 'No changes were made.'
    );
}

$classify = sp_bootstrap_classify($pdo);
fwrite(STDOUT, 'Base tables present: ' . (($classify['all_tables'] ?? []) ? implode(', ', $classify['all_tables']) : '(none)') . PHP_EOL);
fwrite(STDOUT, 'State: ' . $classify['state'] . ' — ' . $classify['message'] . PHP_EOL);

if (!$classify['allow']) {
    if ($classify['state'] === 'has_accounts') {
        sp_boot_fail(
            'Database already has ' . (int) $classify['accounts'] . ' account(s). '
            . 'Bootstrap refused; existing accounts and passwords were not changed.'
        );
    }
    if ($classify['state'] === 'has_other_app_tables') {
        $others = array_values(array_filter($classify['present'], static fn($t) => $t !== 'accounts'));
        sp_boot_fail(
            'Database already has application table(s): ' . implode(', ', $others) . '. '
            . 'Bootstrap only runs on a brand-new database or one that has only an empty accounts table. '
            . 'No changes were made. Use Master Admin migrate/update tools for existing installs.'
        );
    }
    if ($classify['state'] === 'has_unknown_tables') {
        sp_boot_fail(
            'Database has unexpected base table(s): ' . implode(', ', $classify['unknown']) . '. '
            . 'Bootstrap refused; no changes were made.'
        );
    }
    if ($classify['state'] === 'metadata_unavailable') {
        sp_boot_fail($classify['message'] . ' No changes were made.');
    }
    sp_boot_fail($classify['message'] . ' Bootstrap refused; no changes were made.');
}

fwrite(STDOUT, "Pre-checks passed. Running schema update…\n");

$results = sp_run_schema_update($pdo);

$seedOk = false;
$seedErr = null;
foreach ($results as [$type, $msg]) {
    fwrite(STDOUT, '[' . $type . '] ' . $msg . PHP_EOL);
    if (is_string($msg) && str_contains($msg, 'initial Master Admin created')) {
        $seedOk = ($type === 'ok');
    }
    if ($type === 'err' && is_string($msg) && str_starts_with($msg, 'accounts')) {
        $seedErr = $msg;
    }
}

try {
    $finalCount = (int) $pdo->query('SELECT COUNT(*) FROM accounts')->fetchColumn();
} catch (Throwable $e) {
    sp_boot_fail('Schema update finished but accounts table is not readable.');
}

if (!$seedOk || $finalCount !== 1) {
    $detail = $seedErr ?? 'initial Master Admin was not created';
    sp_boot_fail('Bootstrap incomplete: ' . $detail . ' (accounts count=' . $finalCount . ').');
}

$row = $pdo->query("SELECT email, role, status FROM accounts LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if (!$row || ($row['role'] ?? '') !== 'Master Admin' || ($row['status'] ?? '') !== 'approved') {
    sp_boot_fail('Bootstrap incomplete: expected one approved Master Admin.');
}

fwrite(STDOUT, 'Bootstrap OK. Master Admin email: ' . $row['email'] . PHP_EOL);
fwrite(STDOUT, "Next: log in, then remove SP_BOOTSTRAP_ADMIN_* from the environment.\n");
exit(0);
