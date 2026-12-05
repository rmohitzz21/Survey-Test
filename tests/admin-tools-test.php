<?php
/**
 * Admin tooling helpers: short ids, resolve, clear-overdue / delete wiring.
 * Usage: C:\xampp\php\php.exe tests/admin-tools-test.php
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

echo "admin-tools-test\n";
$root = dirname(__DIR__);

// ── short_inquiry_id ─────────────────────────────────────────────────────────
eq(short_inquiry_id('SP-2026-041'), '0041', 'pads 3-digit sequence to 4');
eq(short_inquiry_id('SP-2026-1'),   '0001', 'pads single digit');
eq(short_inquiry_id('SP-2026-1234'),'1234', 'keeps 4-digit sequence');
eq(short_inquiry_id(''),            '',     'empty stays empty');

// ── resolve_inquiry_id against an in-memory PDO SQLite stub ──────────────────
$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("CREATE TABLE inquiries (
  id TEXT PRIMARY KEY,
  stage TEXT, outcome TEXT, due_date TEXT, due_time TEXT, closed_at TEXT
)");
$pdo->exec("INSERT INTO inquiries (id,stage,outcome,due_date,due_time) VALUES
  ('SP-2026-001','Quotation','','01 Jan 2026','10:00'),
  ('SP-2026-041','Inquiry','','10 Jan 2026','17:00'),
  ('SP-2025-041','Closure','Inquiry Closed','01 Dec 2025','09:00')
");

eq(resolve_inquiry_id($pdo, 'SP-2026-041'), 'SP-2026-041', 'exact full id');
eq(resolve_inquiry_id($pdo, 'sp-2026-041'), 'SP-2026-041', 'case-insensitive exact');
eq(resolve_inquiry_id($pdo, '001'),         'SP-2026-001', 'short digits resolve uniquely');
eq(resolve_inquiry_id($pdo, '1'),           'SP-2026-001', 'unpadded short digits');
eq(resolve_inquiry_id($pdo, '041'),         'ambiguous',   'shared sequence across years is ambiguous');
eq(resolve_inquiry_id($pdo, '2026-041'),    'SP-2026-041', 'year-seq trailing segment');
eq(resolve_inquiry_id($pdo, 'SP-9999-999'), null,          'missing id');
eq(resolve_inquiry_id($pdo, ''),            null,          'blank');

// ── clear_inquiry_overdue uses the shared closed signal ──────────────────────
$pdo->exec("CREATE TABLE stage_history (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  inquiry_id TEXT, stage TEXT, outcome TEXT, by_user TEXT, date TEXT, remark TEXT
)");
clear_inquiry_overdue($pdo, 'SP-2026-041', 'Tester');
$row = $pdo->query("SELECT stage, outcome, closed_at FROM inquiries WHERE id='SP-2026-041'")->fetch(PDO::FETCH_ASSOC);
assert_true(is_closed_inquiry($row['stage'], $row['outcome']), 'clear_overdue closes the inquiry');
assert_true(!empty($row['closed_at']), 'clear_overdue stamps closed_at');
$hist = (int)$pdo->query("SELECT COUNT(*) FROM stage_history WHERE inquiry_id='SP-2026-041'")->fetchColumn();
assert_true($hist === 1, 'clear_overdue writes stage history');

// ── Source wiring: tools call shared helpers (no drift) ──────────────────────
$admin = file_get_contents($root.'/public/admin/index.php');
assert_true(str_contains($admin, 'resolve_inquiry_id('), 'admin resolves short/full ids');
assert_true(str_contains($admin, 'clear_inquiry_overdue('), 'admin uses shared clear_overdue');
assert_true(str_contains($admin, 'delete_inquiry_cascade('), 'admin uses shared delete cascade');
assert_true(str_contains($admin, 'is_closed_inquiry('), 'admin still uses shared closed definition');

foreach (['public/clear-overdue.php', 'public/delete-inquiry.php', 'public/update-due-date.php'] as $f) {
    $src = file_get_contents($root.'/'.$f);
    assert_true(str_contains($src, 'resolve_inquiry_id('), "$f resolves short/full ids");
}
assert_true(str_contains(file_get_contents($root.'/public/clear-overdue.php'), 'clear_inquiry_overdue('),
    'clear-overdue.php uses shared closer');
assert_true(str_contains(file_get_contents($root.'/public/delete-inquiry.php'), 'delete_inquiry_cascade('),
    'delete-inquiry.php uses shared cascade');
assert_true(
    str_contains(file_get_contents($root.'/app/Repositories/InquiryRepository.php'), 'delete_inquiry_cascade(')
        || str_contains(file_get_contents($root.'/public/api/inquiry.php'), 'delete_inquiry_cascade('),
    'api delete_inquiry uses shared cascade'
);

echo $fail ? "\n$fail failure(s)\n" : "\nall passed\n";
exit($fail ? 1 : 0);
