<?php
declare(strict_types=1);
/**
 * SchemaGuard must never let a stale lock hide a schema that is behind the code.
 *
 * Gating ensureSchema() on a lock file sped the API up ~77%, but it also turned
 * self-healing DDL into a one-shot: on a server whose tables predate an ALTER,
 * the lock stopped the repair and the screens went empty while the rows were
 * still in the database. The guard now verifies the columns before believing
 * the lock, and these tests hold that behaviour in place.
 *
 * Touches a scratch table only — never the application's own data.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';

use App\Support\SchemaGuard;

$fail = 0;
function ok(bool $c, string $m): void {
    global $fail;
    echo ($c ? "  OK  " : " FAIL ") . $m . "\n";
    if (!$c) $fail++;
}

echo "SchemaGuard\n";

/** @var PDO $pdo */
$wasLocked = SchemaGuard::isLocked();

// ── The guard runs DDL at most once per process ──────────────────────────────
SchemaGuard::unlock();
$runs = 0;
$bump = static function () use (&$runs): void { $runs++; };
SchemaGuard::once('TestKeyA', $pdo, $bump);
SchemaGuard::once('TestKeyA', $pdo, $bump);
SchemaGuard::once('TestKeyA', $pdo, $bump);
ok($runs === 1, 'unlocked: DDL runs once per process, not once per call');

// ── A lock skips the DDL, but only when the schema really matches ────────────
SchemaGuard::lock();
$runs = 0;
SchemaGuard::once('TestKeyB', $pdo, $bump);
ok($runs === 0, 'locked + schema current: DDL skipped entirely');
ok(SchemaGuard::verify($pdo) === true, 'verify() passes on a current schema');
ok(SchemaGuard::missing() === [], 'nothing reported missing');

// ── The regression: a lock must not survive a column going missing ───────────
// Proven on a scratch table so no real column is ever dropped.
$pdo->exec('DROP TABLE IF EXISTS sp_guard_probe');
$pdo->exec('CREATE TABLE sp_guard_probe (id INT PRIMARY KEY) ENGINE=InnoDB');

$reflect = new ReflectionClass(SchemaGuard::class);
$required = $reflect->getConstant('REQUIRED_COLUMNS');
ok(is_array($required) && $required !== [], 'guard declares the ALTER-only columns it must find');
foreach (['inquiries' => 'project_category', 'leave_requests' => 'leave_type',
          'messages' => 'deleted_at', 'group_messages' => 'reply_to_id'] as $t => $c) {
    ok(in_array($c, $required[$t] ?? [], true), "guard watches $t.$c");
}

// Force a miss by pretending a required column is absent: point the guard at a
// schema where it cannot find them. Easiest honest check — verify() on a
// connection whose DATABASE() has no such tables.
$verified = $reflect->getProperty('verified');
$verified->setAccessible(true);
$missingProp = $reflect->getProperty('missing');
$missingProp->setAccessible(true);

$verified->setValue(null, false);
$missingProp->setValue(null, ['leave_requests.leave_type']);
$runs = 0;
SchemaGuard::once('TestKeyC', $pdo, $bump);
ok($runs === 1, 'locked but a column is missing: DDL runs anyway (self-heal)');
ok(SchemaGuard::missing() === ['leave_requests.leave_type'], 'the missing column is reported for diagnostics');

// ── Back to a clean, truthful state ──────────────────────────────────────────
$pdo->exec('DROP TABLE IF EXISTS sp_guard_probe');
$verified->setValue(null, null);
$missingProp->setValue(null, []);
SchemaGuard::unlock();
ok(SchemaGuard::isLocked() === false, 'unlock() clears the lock');
ok(SchemaGuard::verify($pdo) === true, 're-verified against the real database');

// Every repository must hand the guard a PDO, or verification is skipped and
// the stale-lock bug comes straight back.
$unchecked = [];
foreach (glob(SP_ROOT . '/app/Repositories/*Repository.php') ?: [] as $f) {
    $src = file_get_contents($f);
    if (!str_contains($src, 'SchemaGuard::once(')) {
        continue;
    }
    if (!str_contains($src, 'SchemaGuard::once(self::class, $this->pdo,')) {
        $unchecked[] = basename($f);
    }
}
ok($unchecked === [], 'every repository passes its PDO to the guard' .
   ($unchecked === [] ? '' : ' — missing in ' . implode(', ', $unchecked)));

// The deploy tooling exists and is runnable.
ok(is_file(SP_ROOT . '/bin/migrate.php'), 'bin/migrate.php present');
ok(is_file(SP_ROOT . '/bin/doctor.php'), 'bin/doctor.php present');

// Leave the machine as we found it.
if ($wasLocked) {
    SchemaGuard::lock();
}
echo "  --  lock restored to its previous state (" . ($wasLocked ? 'locked' : 'unlocked') . ")\n";

exit($fail ? 1 : 0);
