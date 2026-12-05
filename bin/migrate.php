<?php
declare(strict_types=1);
/**
 * Apply schema migrations, then mark them current so ordinary requests stop
 * issuing DDL.  Run on every deploy, after pulling code and before serving:
 *
 *     php bin/migrate.php
 *
 * Idempotent — every statement is CREATE TABLE IF NOT EXISTS or a guarded
 * ALTER, so re-running is safe. Use --status to check without changing
 * anything, --unlock to force the next request to re-run the DDL.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';

use App\Support\SchemaGuard;

$arg = $argv[1] ?? '';

if ($arg === '--status') {
    echo SchemaGuard::isLocked()
        ? "schema: current (version " . SchemaGuard::VERSION . ")\n"
        : "schema: NOT marked current — requests are running DDL\n";
    exit(0);
}

if ($arg === '--unlock') {
    SchemaGuard::unlock();
    echo "schema lock removed; the next request will re-run migrations\n";
    exit(0);
}

// Repositories own their own DDL; discover them rather than keeping a list
// here that silently drifts when someone adds one.
$repos = [];
foreach (glob(SP_ROOT . '/app/Repositories/*Repository.php') ?: [] as $file) {
    $class = 'App\\Repositories\\' . basename($file, '.php');
    if (!class_exists($class) || !method_exists($class, 'ensureSchema')) {
        continue;
    }
    $repos[] = $class;
}

SchemaGuard::unlock(); // make sure this run actually executes the DDL

$ok = 0;
$failed = [];
foreach ($repos as $class) {
    $label = substr($class, strrpos($class, '\\') + 1);
    try {
        $ctor = (new ReflectionClass($class))->getConstructor();
        $args = [$pdo];
        // A couple of repositories also take the project root (upload paths).
        if ($ctor && $ctor->getNumberOfParameters() > 1) {
            $args[] = SP_ROOT;
        }
        $t0 = microtime(true);
        (new $class(...$args))->ensureSchema();
        printf("  ok   %-26s %6.1fms\n", $label, (microtime(true) - $t0) * 1000);
        $ok++;
    } catch (Throwable $e) {
        printf("  FAIL %-26s %s\n", $label, $e->getMessage());
        $failed[] = $label;
    }
}

if ($failed !== []) {
    echo "\n" . count($failed) . " migration(s) failed; schema NOT marked current.\n";
    exit(1);
}

SchemaGuard::lock();
echo "\n$ok migration(s) applied. Schema marked current (version " . SchemaGuard::VERSION . ").\n";
echo "Requests will no longer issue DDL.\n";
exit(0);
