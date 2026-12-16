<?php
declare(strict_types=1);
/**
 * Apply versioned SQL/PHP migrations under database/migrations/.
 *
 * Local portal mode always binds includes/db.php to sp_work. This tool opens a
 * separate PDO to an explicit database so staging work never silently hits the
 * live local portal schema.
 *
 * Usage:
 *   php bin/migrate-versioned.php --database=sp_work_phase2_<id>
 *   php bin/migrate-versioned.php --database=sp_work_phase2_<id> --status
 *   php bin/migrate-versioned.php --database=sp_work --confirm-app-db
 *
 * Staging names should start with sp_work_phase. Writing to sp_work requires
 * --confirm-app-db.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/env.php';
sp_load_env();

use App\Support\VersionedMigrator;

$opts = [
    'database' => null,
    'status' => false,
    'confirm-app-db' => false,
];
foreach (array_slice($argv, 1) as $arg) {
    if ($arg === '--status') {
        $opts['status'] = true;
        continue;
    }
    if ($arg === '--confirm-app-db') {
        $opts['confirm-app-db'] = true;
        continue;
    }
    if (str_starts_with($arg, '--database=')) {
        $opts['database'] = substr($arg, strlen('--database='));
        continue;
    }
    fwrite(STDERR, "Unknown argument: $arg\n");
    exit(1);
}

if ($opts['database'] === null || $opts['database'] === '') {
    fwrite(STDERR, "Required: --database=<name>\n");
    exit(1);
}

$dbName = $opts['database'];
if (!preg_match('/^[A-Za-z0-9_]+$/', $dbName)) {
    fwrite(STDERR, "Invalid database name.\n");
    exit(1);
}

$isAppDb = (strtolower($dbName) === 'sp_work');
$isStaging = str_starts_with(strtolower($dbName), 'sp_work_phase');
if ($isAppDb && !$opts['confirm-app-db']) {
    fwrite(STDERR, "Refusing to migrate sp_work without --confirm-app-db.\n");
    exit(1);
}
if (!$isAppDb && !$isStaging) {
    fwrite(STDERR, "Database must be sp_work (with --confirm-app-db) or sp_work_phase*.\n");
    exit(1);
}

// Local XAMPP credentials match includes/db.php local mode — never print them.
$host = 'localhost';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO(
        "mysql:host={$host};dbname={$dbName};charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+05:30'",
        ]
    );
} catch (Throwable $e) {
    fwrite(STDERR, "Could not open database (check name exists).\n");
    exit(1);
}

$selected = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
if ($selected !== $dbName) {
    fwrite(STDERR, "Safety abort: SELECT DATABASE() returned unexpected schema.\n");
    exit(1);
}

$migrator = new VersionedMigrator($pdo, SP_ROOT . '/database/migrations');
echo 'target: ' . $migrator->databaseName() . "\n";

if ($opts['status']) {
    $applied = $migrator->applied();
    $pending = $migrator->pending();
    echo 'applied: ' . (count($applied) ? implode(', ', $applied) : '(none)') . "\n";
    echo 'pending: ' . (count($pending) ? implode(', ', array_column($pending, 'version')) : '(none)') . "\n";
    exit(0);
}

$pending = $migrator->pending();
if ($pending === []) {
    echo "No pending migrations.\n";
    exit(0);
}

foreach ($pending as $item) {
    echo 'Applying ' . $item['version'] . "…\n";
    $result = $migrator->applyOne($item['version'], $item['file']);
    foreach ($result['steps'] as $step) {
        echo "  - $step\n";
    }
    echo "  recorded in schema_migrations\n";
}

echo "Done.\n";
exit(0);
