<?php
declare(strict_types=1);
/**
 * Diagnose "the data is in the database but the screen is empty".
 *
 *     php bin/doctor.php
 *
 * Reads only — it never changes the database. Prints the schema state, what
 * each table holds, and whether anything the code selects is missing, so a
 * server problem can be identified without guessing from the UI.
 */
require_once dirname(__DIR__) . '/app/Bootstrap/autoload.php';
require_once SP_ROOT . '/includes/db.php';

use App\Support\SchemaGuard;

$problems = [];

echo "Survey Pacific — doctor\n";
echo str_repeat('=', 62) . "\n";
printf("db        %s @ %s\n", DB_NAME, DB_HOST);
printf("php       %s\n", PHP_VERSION);
printf("root      %s\n\n", SP_ROOT);

// ── 1. Schema lock ───────────────────────────────────────────────────────────
echo "1. Schema state\n";
printf("   version        %s\n", SchemaGuard::VERSION);
printf("   lock file      %s\n", SchemaGuard::isLocked() ? 'present' : 'absent (DDL runs per request)');
$ok = SchemaGuard::verify($pdo);
printf("   columns check  %s\n", $ok ? 'all present' : 'MISSING: ' . implode(', ', SchemaGuard::missing()));
if (!$ok) {
    $problems[] = "Schema is behind the code. Run: php bin/migrate.php";
    echo "   -> requests will self-heal, but run bin/migrate.php to fix it properly\n";
}

// Stale locks from older versions just clutter storage/; mention them.
$stale = array_filter(glob(SP_ROOT . '/storage/schema-*.lock') ?: [],
    static fn($f) => basename($f) !== 'schema-' . SchemaGuard::VERSION . '.lock');
if ($stale !== []) {
    printf("   stale locks    %d (safe to delete: %s)\n", count($stale),
        implode(', ', array_map('basename', $stale)));
}

// ── 2. Tables the UI reads ───────────────────────────────────────────────────
echo "\n2. Tables behind the screens that looked empty\n";
$tables = [
    'call_notes'      => 'Notes',
    'leave_requests'  => 'Leave',
    'announcements'   => 'Announcements',
    'warnings'        => 'Warnings',
    'resources'         => 'Company Document',
    'teams'             => 'Teams',
    'team_members'      => 'Team membership',
    'team_tasks'        => 'Team tasks',
    'calendar_holidays' => 'Calendar holidays',
    'messages'          => 'Messages',
    'chat_groups'       => 'Message groups',
    'inquiries'         => 'Inquiries',
    'inquiry_steps'     => 'Tasks',
    'follow_ups'        => 'Reminders',
    'notifications'     => 'Notifications',
];
foreach ($tables as $t => $label) {
    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
        printf("   %-16s %-20s %6d rows\n", $t, $label, $n);
    } catch (Throwable $e) {
        printf("   %-16s %-20s  MISSING TABLE\n", $t, $label);
        $problems[] = "Table `$t` does not exist (" . $label . ")";
    }
}

// ── 3. Does every column the code selects actually exist? ────────────────────
echo "\n3. Columns the queries depend on\n";
$expect = [
    'call_notes'     => ['id', 'account_id', 'title', 'body', 'created_at', 'updated_at'],
    'leave_requests' => ['id', 'account_id', 'leave_type', 'start_date', 'end_date', 'days', 'reason', 'status'],
    'announcements'  => ['id', 'created_by', 'body', 'created_at'],
    'warnings'       => ['id', 'account_id', 'reason', 'issued_by', 'created_at'],
    'messages'       => ['id', 'sender_id', 'receiver_id', 'body', 'attachment', 'reply_to_id', 'edited_at', 'deleted_at'],
    'group_messages' => ['id', 'group_id', 'sender_id', 'body', 'attachment', 'reply_to_id', 'edited_at', 'deleted_at'],
    'inquiries'      => ['id', 'client', 'company', 'created_by', 'current_owner', 'project_category'],
];
foreach ($expect as $table => $cols) {
    try {
        $have = [];
        foreach ($pdo->query("SHOW COLUMNS FROM `$table`") as $c) {
            $have[strtolower($c['Field'])] = true;
        }
        $gone = array_values(array_filter($cols, static fn($c) => !isset($have[strtolower($c)])));
        printf("   %-16s %s\n", $table, $gone === [] ? 'ok' : 'MISSING: ' . implode(', ', $gone));
        foreach ($gone as $g) {
            $problems[] = "`$table`.`$g` is missing — queries selecting it fail and the screen shows nothing";
        }
    } catch (Throwable $e) {
        printf("   %-16s table missing\n", $table);
    }
}

// ── 4. Per-account visibility ────────────────────────────────────────────────
// Notes, leave and warnings are scoped to the signed-in account, so "empty"
// is the correct answer when the rows belong to somebody else.
echo "\n4. Who owns the rows (these screens are per-account)\n";
$scoped = [
    'call_notes'     => 'account_id',
    'leave_requests' => 'account_id',
    'warnings'       => 'account_id',
];
foreach ($scoped as $table => $col) {
    try {
        $rows = $pdo->query(
            "SELECT a.name, a.id, COUNT(*) n FROM `$table` t
             LEFT JOIN accounts a ON a.id = t.`$col` GROUP BY t.`$col`, a.name, a.id ORDER BY n DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
        $parts = array_map(
            static fn($r) => ($r['name'] ?? 'account ' . $r['id']) . '=' . $r['n'],
            $rows
        );
        printf("   %-16s %s\n", $table, $parts === [] ? '(no rows)' : implode('  ', $parts));
    } catch (Throwable $e) {
        printf("   %-16s %s\n", $table, $e->getMessage());
    }
}
echo "   Signing in as someone with 0 here correctly shows an empty screen.\n";

// ── 5. Verdict ───────────────────────────────────────────────────────────────
echo "\n" . str_repeat('=', 62) . "\n";
if ($problems === []) {
    echo "No schema problems found.\n";
    echo "If a screen is still empty, sign in as the account that owns the rows\n";
    echo "(section 4), then check the browser console for a failed API call.\n";
    exit(0);
}
echo count($problems) . " problem(s):\n";
foreach ($problems as $i => $p) {
    printf("  %d. %s\n", $i + 1, $p);
}
echo "\nFix: php bin/migrate.php\n";
exit(1);
