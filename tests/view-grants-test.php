<?php
/**
 * HR-style view grants: viewer may see selected users' inquiry data.
 * Usage: C:\xampp\php\php.exe tests/view-grants-test.php
 */
require_once dirname(__DIR__).'/includes/functions.php';

$fail = 0;
function eq($a, $b, string $msg): void {
    global $fail;
    if ($a === $b) echo "  OK  $msg\n";
    else { echo " FAIL $msg (got ".var_export($a, true).", want ".var_export($b, true).")\n"; $fail++; }
}
function assert_true($cond, string $msg): void {
    global $fail;
    if ($cond) echo "  OK  $msg\n";
    else { echo " FAIL $msg\n"; $fail++; }
}

echo "view-grants-test\n";
$root = dirname(__DIR__);

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
// SQLite-friendly table (no ENGINE / KEY syntax from ensure_*)
$pdo->exec("CREATE TABLE user_view_grants (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  viewer_name TEXT NOT NULL,
  subject_name TEXT NOT NULL,
  granted_by TEXT NULL,
  created_at TEXT DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (viewer_name, subject_name)
)");
$pdo->exec("CREATE TABLE inquiries (
  id TEXT PRIMARY KEY, date TEXT, inquiry_type TEXT, client TEXT, company TEXT,
  country TEXT, is_new INT, client_type TEXT, requirement TEXT,
  created_by TEXT, current_owner TEXT, due_date TEXT, due_time TEXT,
  stage TEXT, outcome TEXT, created_at TEXT, closed_at TEXT, is_new_flag INT DEFAULT 0
)");
// Minimal columns load_inquiries expects
$pdo->exec("ALTER TABLE inquiries ADD COLUMN admin_remark TEXT");
try { /* noop */ } catch (Throwable $e) {}

// Bypass ensure_* MySQL DDL by pre-creating; force ready flag via first call that only SELECTs
// Direct inserts through save_view_grants need ensure_* — stub by calling save after patching:
// Re-implement using public API after creating MySQL-compatible ensure that no-ops if table exists.
// For SQLite, CREATE IF NOT EXISTS with MySQL syntax fails — so test helpers without ensure DDL.

save_view_grants($pdo, 'HR User', ['Asha', 'Ravi', 'HR User', 'Asha'], 'Admin');
$subs = view_grant_subjects($pdo, 'HR User');
sort($subs);
eq($subs, ['Asha', 'Ravi'], 'save_view_grants stores unique subjects and drops self');

$map = load_view_grants_map($pdo);
assert_true(isset($map['HR User']) && count($map['HR User']) === 2, 'map groups by viewer');

save_view_grants($pdo, 'HR User', ['Priya'], 'Admin');
eq(view_grant_subjects($pdo, 'HR User'), ['Priya'], 'save replaces previous subjects');

eq(can_view_user_data($pdo, ['name'=>'HR User','role'=>'Member'], 'Priya'), true, 'grant allows view');
eq(can_view_user_data($pdo, ['name'=>'HR User','role'=>'Member'], 'Asha'), false, 'removed grant denies view');
eq(can_view_user_data($pdo, ['name'=>'HR User','role'=>'Member'], 'HR User'), true, 'self always allowed');
eq(can_view_user_data($pdo, ['name'=>'X','role'=>'Admin'], 'Anyone'), true, 'Admin always allowed');

// Source wiring
$admin = file_get_contents($root.'/public/admin/index.php');
assert_true(str_contains($admin, 'save_view_grants'), 'admin UI saves view grants');
assert_true(str_contains($admin, 'Manage Role'), 'admin UI exposes Manage Role');
assert_true(str_contains(file_get_contents($root.'/includes/functions.php'), 'view_grant_subjects'), 'load path uses grants');
assert_true(
    str_contains(file_get_contents($root.'/app/Services/AccountService.php'), 'save_view_grants')
        || str_contains(file_get_contents($root.'/public/api/accounts.php'), 'save_view_grants'),
    'API exposes save_view_grants'
);

$cal = file_get_contents($root.'/views/calendar.php') . file_get_contents($root.'/includes/portal/app-script.php') . file_get_contents($root.'/includes/portal/boot.php');
assert_true(str_contains($cal, 'calUserOptions'), 'calendar exposes calUserOptions for grant holders');
assert_true(str_contains($cal, 'canFilterEmployees'), 'calendar picker gated by canFilterEmployees (admin + grants)');
assert_true(preg_match('/cal-month-bar-right[\s\S]*canFilterEmployees/', $cal) === 1, 'calendar user picker shown for grant holders');

echo $fail ? "\n$fail failure(s)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
